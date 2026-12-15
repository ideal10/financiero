<?php
trait EgresosOrdenTrait
{
    /**
     * Solo se permiten pagos parciales cuando las retenciones se contabilizan
     * en la obligación (tesoparametros.conta_pago = '1').
     */
    public function permitePagoParcial(): bool
    {
        return (string) (getTesoParametros()["conta_pago"] ?? "1") === "1";
    }

    /**
     * Lista paginada de obligaciones con saldo pendiente por pagar (> 0).
     * Si conta_pago != '1', solo muestra obligaciones sin egresos activos.
     */
    public function selectOrdenesDisponibles(int $intPaginas, int $intPaginaNow, string $strBuscar, array $filtros = []): array
    {
        $permiteParcial = $this->permitePagoParcial();

        $where = [
            "op.estado = 'S'",
            "op.tipo_mov = '201'",
            "op.vigencia <> '2017'",
        ];
        $params = [];

        if (!$permiteParcial) {
            $where[] = "NOT EXISTS (SELECT 1 FROM tesoegresos eg WHERE eg.id_orden = op.id_orden AND eg.estado = 'S' AND eg.tipo_mov = '201')";
        }

        $strOrden = trim((string) ($filtros["orden"] ?? ""));
        if ($strOrden !== "") {
            $where[] = "CAST(op.id_orden AS CHAR) LIKE ?";
            $params[] = "%$strOrden%";
        }

        if ($strBuscar !== "") {
            $where[] = "(op.conceptorden LIKE ? OR op.tercero LIKE ? OR CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2, tr.razonsocial) LIKE ?)";
            $like = "%$strBuscar%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(" AND ", $where);

        $subBruto = "(SELECT COALESCE(SUM(d.valor), 0) FROM tesoordenpago_det d WHERE d.id_orden = op.id_orden AND d.tipo_mov = '201' AND d.estado = 'S')";
        $subPagadoBruto = "(SELECT COALESCE(SUM(ed.valor_bruto), 0) FROM tesoegresos_det ed INNER JOIN tesoegresos eg ON eg.id_egreso = ed.id_egreso AND eg.tipo_mov = '201' WHERE ed.id_orden = op.id_orden AND ed.estado = 'S' AND ed.tipo_mov = '201' AND eg.estado = 'S')";
        $subPagadoNeto = "(SELECT COALESCE(SUM(ed.valor_neto), 0) FROM tesoegresos_det ed INNER JOIN tesoegresos eg ON eg.id_egreso = ed.id_egreso AND eg.tipo_mov = '201' WHERE ed.id_orden = op.id_orden AND ed.estado = 'S' AND ed.tipo_mov = '201' AND eg.estado = 'S')";

        $havingSaldo = "($subBruto - $subPagadoBruto) > 0.009";

        $limit = "";
        if ($intPaginas > 0) {
            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = " LIMIT $intInicio, $intPaginas";
        } else {
            $intPaginaNow = 1;
        }

        $sql = "SELECT
            op.id_orden,
            op.vigencia,
            op.id_rp,
            DATE_FORMAT(op.fecha, '%d/%m/%Y') AS fecha,
            op.tercero,
            op.conceptorden,
            op.valorretenciones,
            $subBruto AS valor_bruto,
            $subPagadoBruto AS pagado_bruto,
            $subPagadoNeto AS pagado_neto,
            ($subBruto - $subPagadoBruto) AS saldo_bruto,
            CASE
                WHEN tr.razonsocial IS NULL OR TRIM(tr.razonsocial) = ''
                    THEN TRIM(CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2))
                ELSE TRIM(tr.razonsocial)
            END AS nombre
        FROM tesoordenpago op
        INNER JOIN terceros tr ON op.tercero = tr.cedulanit
        WHERE $whereSql
          AND $havingSaldo
        ORDER BY op.id_orden DESC $limit";

        $rows = $this->select_all($sql, $params);
        foreach ($rows as &$r) {
            $bruto = round(floatval($r["valor_bruto"] ?? 0), 2);
            $retenciones = round(floatval($r["valorretenciones"] ?? 0), 2);
            $pagadoBruto = round(floatval($r["pagado_bruto"] ?? 0), 2);
            $pagadoNeto = round(floatval($r["pagado_neto"] ?? 0), 2);
            $saldoBruto = round(max(0, $bruto - $pagadoBruto), 2);
            $valorNetoTotal = round(max(0, $bruto - $retenciones), 2);
            $saldoNeto = round(max(0, $valorNetoTotal - $pagadoNeto), 2);

            $r["valor_bruto"] = $bruto;
            $r["pagado_bruto"] = $pagadoBruto;
            $r["saldo_bruto"] = $saldoBruto;
            $r["valor_neto"] = $valorNetoTotal;
            $r["saldo_neto"] = $saldoNeto;
        }
        unset($r);

        $sqlTotal = "SELECT COUNT(*) AS total
        FROM tesoordenpago op
        INNER JOIN terceros tr ON op.tercero = tr.cedulanit
        WHERE $whereSql
          AND $havingSaldo";

        $totalRecords = intval($this->select($sqlTotal, $params)["total"] ?? 0);

        if ($intPaginas > 0) {
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords / $intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
        } else {
            $totalPages = 1;
        }

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

        return [
            "data" => $rows,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords,
        ];
    }

    /**
     * Carga y valida una obligación para crear (o editar) un egreso, devolviendo los
     * rubros enriquecidos con su saldo disponible derivado desde tesoegresos_det.
     */
    public function selectOrdenParaEgreso(int $idOrden, int $excluirIdEgreso = 0): array
    {
        $obligacion = $this->obligacionesModel->selectObligacionCompleta($idOrden);
        if (empty($obligacion)) {
            return ["error" => "No existe la obligación #{$idOrden}."];
        }

        $permiteParcial = $this->permitePagoParcial();

        if ($excluirIdEgreso === 0) {
            if (($obligacion["estado"] ?? "") !== "S") {
                return ["error" => "La obligación #{$idOrden} no está en estado activo."];
            }
            if (!$permiteParcial && $this->tieneEgresoActivoParaOrden($idOrden)) {
                return ["error" => "La obligación #{$idOrden} ya tiene un egreso activo asociado (los pagos parciales solo están habilitados cuando las retenciones se contabilizan en la obligación)."];
            }
        }

        $estadoSaldos = $this->construirDetalleConSaldos($obligacion, $excluirIdEgreso);

        if ($excluirIdEgreso === 0 && $estadoSaldos["saldo_bruto_disponible"] <= 0) {
            return ["error" => "La obligación #{$idOrden} ya está saldada por completo."];
        }

        $vigenciaOp = (string) ($obligacion["vigencia"] ?? date("Y"));
        $terceroDoc = (string) ($obligacion["tercero"]["cedulanit"] ?? "");
        $rp = (string) ($obligacion["rp"] ?? "");
        $cuentaTercero = $this->resolverCuentaTercero($terceroDoc, $vigenciaOp, $rp);
        $cuentasTercero = $terceroDoc !== "" ? HelperVarios::getCuentasBancoTercero($terceroDoc) : [];
        $egresosPrevios = $this->selectEgresosPorOrden($idOrden, $excluirIdEgreso);

        $obligacion["detalle"] = $estadoSaldos["detalle"];

        return [
            "id_orden" => $idOrden,
            "concepto" => (string) ($obligacion["objeto_orden"] ?? ""),
            "permite_parcial" => $permiteParcial,
            "valor_obligacion_bruto" => $estadoSaldos["valor_obligacion_bruto"],
            "valor_obligacion_retenciones" => $estadoSaldos["valor_obligacion_retenciones"],
            "valor_obligacion_neto" => $estadoSaldos["valor_obligacion_neto"],
            "pagado_previo_bruto" => $estadoSaldos["pagado_previo_bruto"],
            "pagado_previo_retenciones" => $estadoSaldos["pagado_previo_retenciones"],
            "pagado_previo_neto" => $estadoSaldos["pagado_previo_neto"],
            "saldo_bruto_disponible" => $estadoSaldos["saldo_bruto_disponible"],
            "saldo_retenciones_disponible" => $estadoSaldos["saldo_retenciones_disponible"],
            "saldo_neto_disponible" => $estadoSaldos["saldo_neto_disponible"],
            "valor_orden" => $estadoSaldos["valor_egreso_bruto"],
            "valor_retenciones" => $estadoSaldos["valor_egreso_retenciones"],
            "valor_pagar" => $estadoSaldos["valor_egreso_neto"],
            "saldo_cxp" => $estadoSaldos["saldo_bruto_disponible"],
            "cuenta_tercero" => $cuentaTercero,
            "cuentas_tercero" => is_array($cuentasTercero) ? $cuentasTercero : [],
            "egresos_previos" => $egresosPrevios,
            "obligacion" => $obligacion,
        ];
    }

    /**
     * Construye el detalle de rubros con saldos derivados desde tesoegresos_det (SSOT).
     * Si $idEgresoActual > 0, adjunta los montos propios de ese egreso y calcula el
     * saldo disponible excluyendo únicamente al propio egreso.
     */
    public function construirDetalleConSaldos(array $obligacion, int $idEgresoActual = 0): array
    {
        $idOrden = intval($obligacion["consecutivo"] ?? 0);
        $detalle = $obligacion["detalle"] ?? [];
        $descuentos = $obligacion["descuentos"] ?? [];

        $valorObligacionBruto = 0.0;
        foreach ($detalle as $r) {
            $valorObligacionBruto += round(floatval($r["saldo"] ?? 0), 2);
        }
        $valorObligacionBruto = round($valorObligacionBruto, 2);

        $retencionesSuma = 0.0;
        foreach ($descuentos as $d) {
            $retencionesSuma += round(floatval($d["valor"] ?? 0), 2);
        }
        $valorObligacionRet = $retencionesSuma > 0
            ? round($retencionesSuma, 2)
            : round(floatval($obligacion["valorretenciones"] ?? 0), 2);
        $valorObligacionNeto = round($valorObligacionBruto - $valorObligacionRet, 2);

        // Pagos previos activos en tesoegresos_det (excluyendo el egreso editado)
        $prevRows = $idOrden > 0 ? $this->select_all(
            "SELECT
                ed.id_orden_det,
                COALESCE(SUM(ed.valor_bruto), 0) AS pagado_bruto,
                COALESCE(SUM(ed.valor_retencion), 0) AS pagado_retencion,
                COALESCE(SUM(ed.valor_neto), 0) AS pagado_neto
             FROM tesoegresos_det ed
             INNER JOIN tesoegresos eg ON eg.id_egreso = ed.id_egreso AND eg.tipo_mov = '201'
             WHERE ed.id_orden = ?
               AND ed.estado = 'S'
               AND ed.tipo_mov = '201'
               AND eg.estado = 'S'
               AND (? = 0 OR ed.id_egreso <> ?)
             GROUP BY ed.id_orden_det",
            [$idOrden, $idEgresoActual, $idEgresoActual]
        ) : [];

        $mapaPrevios = [];
        foreach ($prevRows as $p) {
            $mapaPrevios[intval($p["id_orden_det"] ?? 0)] = $p;
        }

        // Si estamos cargando un egreso existente, leer sus valores propios en tesoegresos_det
        $mapaPropios = [];
        if ($idEgresoActual > 0) {
            $propiosRows = $this->select_all(
                "SELECT id_orden_det, valor_bruto, valor_retencion, valor_neto, cuenta_deb
                 FROM tesoegresos_det
                 WHERE id_egreso = ? AND tipo_mov = '201'",
                [$idEgresoActual]
            );
            foreach ($propiosRows as $pr) {
                $mapaPropios[intval($pr["id_orden_det"] ?? 0)] = $pr;
            }
        }

        // Distribuir retención total de la obligación proporcionalmente por rubro
        // (ajuste exacto de residuo en el último rubro con valor positivo)
        $lastPositiveIdx = -1;
        foreach ($detalle as $i => $item) {
            if (round(floatval($item["saldo"] ?? 0), 2) > 0) {
                $lastPositiveIdx = $i;
            }
        }
        $retDistAcum = 0.0;

        $pagadoPrevioBrutoTotal = 0.0;
        $pagadoPrevioRetTotal = 0.0;
        $pagadoPrevioNetoTotal = 0.0;
        $saldoBrutoTotal = 0.0;
        $saldoRetTotal = 0.0;
        $saldoNetoTotal = 0.0;
        $egresoBrutoTotal = 0.0;
        $egresoRetTotal = 0.0;
        $egresoNetoTotal = 0.0;

        foreach ($detalle as $idx => &$r) {
            $idOrdenDet = intval($r["id_orden_det"] ?? 0);
            $valorObligado = round(floatval($r["saldo"] ?? 0), 2);

            if ($valorObligado <= 0) {
                $retTotalRubro = 0.0;
            } elseif ($idx === $lastPositiveIdx) {
                $retTotalRubro = round($valorObligacionRet - $retDistAcum, 2);
            } else {
                $retTotalRubro = $valorObligacionBruto > 0
                    ? round(($valorObligado / $valorObligacionBruto) * $valorObligacionRet, 2)
                    : 0.0;
                $retDistAcum += $retTotalRubro;
            }
            if ($retTotalRubro < 0) {
                $retTotalRubro = 0.0;
            }

            $prev = $mapaPrevios[$idOrdenDet] ?? [];
            $pagadoBruto = round(floatval($prev["pagado_bruto"] ?? 0), 2);
            $pagadoRet = round(floatval($prev["pagado_retencion"] ?? 0), 2);
            $pagadoNeto = round(floatval($prev["pagado_neto"] ?? 0), 2);

            $saldoBruto = round(max(0, $valorObligado - $pagadoBruto), 2);
            $saldoRet = round(max(0, $retTotalRubro - $pagadoRet), 2);
            $saldoNeto = round(max(0, $saldoBruto - $saldoRet), 2);

            if ($idEgresoActual > 0) {
                $propio = $mapaPropios[$idOrdenDet] ?? null;
                $valorAplicar = $propio !== null ? round(floatval($propio["valor_bruto"]), 2) : 0.0;
                $valorRetEgreso = $propio !== null ? round(floatval($propio["valor_retencion"]), 2) : 0.0;
                $valorNetoEgreso = $propio !== null ? round(floatval($propio["valor_neto"]), 2) : 0.0;
                if ($propio !== null && !empty($propio["cuenta_deb"]) && isset($r["cuenta_destino"])) {
                    $r["cuenta_destino"]["credito_seleccionada"] = $propio["cuenta_deb"];
                }
            } else {
                // Por defecto al crear, se prellena con el saldo bruto disponible (saldar total en 1 clic)
                $valorAplicar = $saldoBruto;
                $valorRetEgreso = $saldoRet;
                $valorNetoEgreso = $saldoNeto;
            }

            $r["valor_obligado"] = $valorObligado;
            $r["retencion_total_rubro"] = $retTotalRubro;
            $r["pagado_previo_bruto"] = $pagadoBruto;
            $r["pagado_previo_retencion"] = $pagadoRet;
            $r["pagado_previo_neto"] = $pagadoNeto;
            $r["saldo_disponible"] = $saldoBruto;
            $r["saldo_retencion_disponible"] = $saldoRet;
            $r["saldo_neto_disponible"] = $saldoNeto;
            $r["valor_aplicar"] = $valorAplicar;
            $r["valor_aplicar_formato"] = formatNum($valorAplicar, 2);
            $r["valor_retencion_egreso"] = $valorRetEgreso;
            $r["valor_neto_egreso"] = $valorNetoEgreso;
            $r["errores_egreso"] = [];

            $pagadoPrevioBrutoTotal += $pagadoBruto;
            $pagadoPrevioRetTotal += $pagadoRet;
            $pagadoPrevioNetoTotal += $pagadoNeto;
            $saldoBrutoTotal += $saldoBruto;
            $saldoRetTotal += $saldoRet;
            $saldoNetoTotal += $saldoNeto;
            $egresoBrutoTotal += $valorAplicar;
            $egresoRetTotal += $valorRetEgreso;
            $egresoNetoTotal += $valorNetoEgreso;
        }
        unset($r);

        return [
            "detalle" => $detalle,
            "valor_obligacion_bruto" => $valorObligacionBruto,
            "valor_obligacion_retenciones" => $valorObligacionRet,
            "valor_obligacion_neto" => $valorObligacionNeto,
            "pagado_previo_bruto" => round($pagadoPrevioBrutoTotal, 2),
            "pagado_previo_retenciones" => round($pagadoPrevioRetTotal, 2),
            "pagado_previo_neto" => round($pagadoPrevioNetoTotal, 2),
            "saldo_bruto_disponible" => round($saldoBrutoTotal, 2),
            "saldo_retenciones_disponible" => round($saldoRetTotal, 2),
            "saldo_neto_disponible" => round($saldoNetoTotal, 2),
            "valor_egreso_bruto" => round($egresoBrutoTotal, 2),
            "valor_egreso_retenciones" => round($egresoRetTotal, 2),
            "valor_egreso_neto" => round($egresoNetoTotal, 2),
        ];
    }

    /**
     * Valida los montos brutos enviados por rubro y calcula exactamente
     * valor_bruto, valor_retencion y valor_neto por rubro + tesoegresos_retenciones.
     */
    public function validarYCalcularDistribucion(
        array $obligacion,
        array $detalleSolicitado,
        int $excluirIdEgreso = 0
    ): array {
        $permiteParcial = $this->permitePagoParcial();
        $saldos = $this->construirDetalleConSaldos($obligacion, $excluirIdEgreso);
        $rubrosDb = $saldos["detalle"];

        $mapaSolicitado = [];
        foreach ($detalleSolicitado as $item) {
            $idDet = intval($item["id_orden_det"] ?? 0);
            if ($idDet > 0) {
                $mapaSolicitado[$idDet] = round(floatval($item["valor_aplicar"] ?? 0), 2);
            }
        }

        $erroresGenerales = [];
        $lineas = [];
        $totalBruto = 0.0;
        $totalRetencion = 0.0;
        $totalNeto = 0.0;
        $saldoRestanteTrasPago = 0.0;

        foreach ($rubrosDb as &$r) {
            $idOrdenDet = intval($r["id_orden_det"] ?? 0);
            $saldoBruto = round(floatval($r["saldo_disponible"] ?? 0), 2);
            $saldoRet = round(floatval($r["saldo_retencion_disponible"] ?? 0), 2);
            $r["errores_egreso"] = [];

            // Si no se enviaron rubros explícitos o no permite parcial, aplica el saldo completo
            if (!$permiteParcial) {
                $valorBruto = $saldoBruto;
            } elseif (array_key_exists($idOrdenDet, $mapaSolicitado)) {
                $valorBruto = $mapaSolicitado[$idOrdenDet];
            } else {
                $valorBruto = 0.0;
            }

            if ($valorBruto < 0) {
                $r["errores_egreso"][] = "El valor a pagar no puede ser menor a cero.";
                $erroresGenerales["detalle"] = ["Algunos valores de los rubros no son válidos."];
            } elseif ($valorBruto > $saldoBruto + 0.001) {
                $r["errores_egreso"][] = "El valor no puede superar el saldo disponible (" . formatNum($saldoBruto, 2) . ").";
                $erroresGenerales["detalle"] = ["Algunos valores superan el saldo disponible de la obligación."];
            }

            // Validar que si intenta pagar parcialmente con conta_pago != 1 se bloquee
            if (!$permiteParcial && array_key_exists($idOrdenDet, $mapaSolicitado)) {
                if (abs($mapaSolicitado[$idOrdenDet] - $saldoBruto) > 0.01) {
                    $r["errores_egreso"][] = "Con retenciones contabilizadas en el egreso solo se permite pago total.";
                    $erroresGenerales["detalle"] = ["No se permiten pagos parciales cuando las retenciones se contabilizan en el egreso (conta_pago = 2)."];
                }
            }

            // Calcular retención proporcional del rubro (cierre exacto al saldar el rubro)
            if ($valorBruto <= 0) {
                $valorRet = 0.0;
                $valorNeto = 0.0;
            } elseif (abs($valorBruto - $saldoBruto) < 0.005) {
                $valorRet = $saldoRet;
                $valorNeto = round($valorBruto - $valorRet, 2);
            } else {
                $valorRet = $saldoBruto > 0 ? round(($valorBruto / $saldoBruto) * $saldoRet, 2) : 0.0;
                $valorRet = min($valorRet, $saldoRet, $valorBruto);
                $valorNeto = round($valorBruto - $valorRet, 2);
            }

            $r["valor_aplicar"] = $valorBruto;
            $r["valor_aplicar_formato"] = formatNum($valorBruto, 2);
            $r["valor_retencion_egreso"] = $valorRet;
            $r["valor_neto_egreso"] = $valorNeto;

            $totalBruto += $valorBruto;
            $totalRetencion += $valorRet;
            $totalNeto += $valorNeto;
            $saldoRestanteTrasPago += max(0, round($saldoBruto - $valorBruto, 2));

            if ($valorBruto > 0) {
                $cuentaCxP = trim((string) ($r["cuenta_destino"]["credito_seleccionada"] ?? ""));
                if ($cuentaCxP === "") {
                    $erroresGenerales["id_orden"] = ["Algunos rubros seleccionados no tienen cuenta contable crédito (CxP) parametrizada."];
                }
                $lineas[] = [
                    "rubro" => $r,
                    "id_orden_det" => $idOrdenDet,
                    "cuenta_deb" => $cuentaCxP,
                    "valor_bruto" => $valorBruto,
                    "valor_retencion" => $valorRet,
                    "valor_neto" => $valorNeto,
                ];
            }
        }
        unset($r);

        $totalBruto = round($totalBruto, 2);
        $totalRetencion = round($totalRetencion, 2);
        $totalNeto = round($totalNeto, 2);
        $saldoRestanteTrasPago = round($saldoRestanteTrasPago, 2);

        if ($totalBruto <= 0) {
            $erroresGenerales["detalle"][] = "El valor total a pagar del egreso debe ser mayor a cero.";
        }

        // Calcular distribución proporcional de tesoegresos_retenciones
        $retencionesEgreso = $this->calcularRetencionesEgreso(
            $obligacion,
            $totalBruto,
            $totalRetencion,
            $saldos["saldo_bruto_disponible"],
            $saldos["valor_obligacion_bruto"],
            $saldoRestanteTrasPago <= 0.005,
            $excluirIdEgreso
        );

        return [
            "valido" => empty($erroresGenerales),
            "errores" => $erroresGenerales,
            "detalle_ui" => $rubrosDb,
            "lineas" => $lineas,
            "retenciones" => $retencionesEgreso,
            "total_bruto" => $totalBruto,
            "total_retencion" => $totalRetencion,
            "total_neto" => $totalNeto,
            "saldo_restante" => $saldoRestanteTrasPago,
            "salda_obligacion" => $saldoRestanteTrasPago <= 0.005,
        ];
    }

    private function calcularRetencionesEgreso(
        array $obligacion,
        float $totalBrutoEgreso,
        float $totalRetencionEgreso,
        float $saldoBrutoDisponible,
        float $valorObligacionBruto,
        bool $saldaObligacion,
        int $excluirIdEgreso = 0
    ): array {
        $descuentos = $obligacion["descuentos"] ?? [];
        if (empty($descuentos) || $totalBrutoEgreso <= 0) {
            return [];
        }

        $idOrden = intval($obligacion["consecutivo"] ?? 0);
        $prevRows = $this->select_all(
            "SELECT er.id_retencion, COALESCE(SUM(er.valor), 0) AS total_prev
             FROM tesoegresos_retenciones er
             INNER JOIN tesoegresos eg ON eg.id_egreso = er.id_egreso AND eg.tipo_mov = '201'
             WHERE er.id_orden = ?
               AND er.estado = 'S'
               AND eg.estado = 'S'
               AND (? = 0 OR er.id_egreso <> ?)
             GROUP BY er.id_retencion",
            [$idOrden, $excluirIdEgreso, $excluirIdEgreso]
        );
        $mapaPrev = [];
        foreach ($prevRows as $p) {
            $mapaPrev[(string) $p["id_retencion"]] = round(floatval($p["total_prev"] ?? 0), 2);
        }

        $resultado = [];
        $sumaRet = 0.0;
        $idxMayor = 0;
        $maxVal = -1.0;

        foreach ($descuentos as $i => $d) {
            $idRet = (string) ($d["id"] ?? "");
            $valOriginal = round(floatval($d["valor"] ?? 0), 2);
            $prev = $mapaPrev[$idRet] ?? 0.0;
            $restante = round(max(0, $valOriginal - $prev), 2);

            if ($saldaObligacion) {
                $valorAplicado = $restante;
            } else {
                $valorAplicado = $saldoBrutoDisponible > 0
                    ? round(($totalBrutoEgreso / $saldoBrutoDisponible) * $restante, 2)
                    : 0.0;
                $valorAplicado = min($valorAplicado, $restante);
            }

            $baseAplicada = $valorObligacionBruto > 0
                ? round(($totalBrutoEgreso / $valorObligacionBruto) * floatval($d["base"] ?? 0), 2)
                : 0.0;

            $resultado[] = [
                "id" => $idRet,
                "codigo" => (string) ($d["codigo"] ?? ""),
                "nombre" => (string) ($d["nombre"] ?? ""),
                "porcentaje" => floatval($d["porcentaje"] ?? 0),
                "iva" => (string) ($d["iva"] ?? "0"),
                "base" => $baseAplicada,
                "valor" => $valorAplicado,
                "auto" => !empty($d["auto"]),
            ];

            $sumaRet += $valorAplicado;
            if ($valorAplicado > $maxVal) {
                $maxVal = $valorAplicado;
                $idxMayor = $i;
            }
        }

        // Conciliación de centavos de redondeo para cuadrar exacto con $totalRetencionEgreso
        $diferencia = round($totalRetencionEgreso - round($sumaRet, 2), 2);
        if (abs($diferencia) > 0 && abs($diferencia) <= 1.0 && isset($resultado[$idxMayor])) {
            $ajustado = round($resultado[$idxMayor]["valor"] + $diferencia, 2);
            if ($ajustado >= 0) {
                $resultado[$idxMayor]["valor"] = $ajustado;
            }
        }

        return $resultado;
    }

    /**
     * Calcula el saldo bruto disponible de una obligación derivado desde tesoegresos_det.
     */
    public function calcularSaldoCxp(int $idOrden, string $vigencia = "", int $excluirIdEgreso = 0): float
    {
        if ($idOrden <= 0) {
            return 0.0;
        }

        $rowOrden = $this->select(
            "SELECT COALESCE(SUM(TD.valor), 0) AS total
             FROM tesoordenpago T
             INNER JOIN tesoordenpago_det TD ON T.id_orden = TD.id_orden AND TD.tipo_mov = '201'
             WHERE T.id_orden = ?
               AND T.tipo_mov = '201'
               AND T.estado <> 'N'
               AND TD.valor > 0",
            [$idOrden]
        );
        $totalObligado = round(floatval($rowOrden["total"] ?? 0), 2);

        $rowPagado = $this->select(
            "SELECT COALESCE(SUM(ed.valor_bruto), 0) AS pagado
             FROM tesoegresos_det ed
             INNER JOIN tesoegresos eg ON eg.id_egreso = ed.id_egreso AND eg.tipo_mov = '201'
             WHERE ed.id_orden = ?
               AND ed.estado = 'S'
               AND ed.tipo_mov = '201'
               AND eg.estado = 'S'
               AND (? = 0 OR ed.id_egreso <> ?)",
            [$idOrden, $excluirIdEgreso, $excluirIdEgreso]
        );
        $totalPagado = round(floatval($rowPagado["pagado"] ?? 0), 2);

        return round(max(0, $totalObligado - $totalPagado), 2);
    }

    /**
     * Resuelve la cuenta bancaria del tercero:
     * 1) terceros_cuentasban
     * 2) Fallback: ccpetrp_banco -> teso_cuentas_terceros -> hum_bancosfun
     */
    public function resolverCuentaTercero(string $cedulanit, string $vigencia, string $rp): string
    {
        if ($cedulanit === "") {
            return "";
        }

        $rows = $this->select_all(
            "SELECT cuentaban FROM terceros_cuentasban WHERE cedulanit = ?",
            [$cedulanit]
        );
        if (!empty($rows)) {
            $ultima = end($rows);
            $cuentaDirecta = trim((string) ($ultima["cuentaban"] ?? ""));
            if ($cuentaDirecta !== "") {
                return $cuentaDirecta;
            }
        }

        if ($vigencia !== "" && $rp !== "") {
            $rowRp = $this->select(
                "SELECT
                    b.banco AS numero_cuenta,
                    ct.tipo_cuenta,
                    hb.nombre AS nombre_banco
                 FROM ccpetrp_banco b
                 LEFT JOIN teso_cuentas_terceros ct ON ct.numero_cuenta = b.banco
                 LEFT JOIN hum_bancosfun hb ON hb.codigo = ct.codigo_banco
                 WHERE b.vigencia = ? AND b.consvigencia = ?
                 LIMIT 1",
                [$vigencia, $rp]
            );

            if (!empty($rowRp["numero_cuenta"])) {
                return trim(
                    ($rowRp["nombre_banco"] ?? "") .
                    " CTA DE " .
                    ($rowRp["tipo_cuenta"] ?? "") .
                    " " .
                    $rowRp["numero_cuenta"]
                );
            }
        }

        return "";
    }

    /**
     * Consulta paginada de cuentas bancarias respetando reglas del egreso:
     * - Cheque: solo tipo = 'Corriente' + indicador de chequera activa.
     * - Transferencia: filtra por teso_banco_fuente si alguna fuente de los rubros con monto > 0 está parametrizada.
     * - Incluye saldo contable calculado en lote (sin N+1).
     */
    public function selectCuentasBancariasEgreso(
        int $intPaginas,
        int $intPaginaNow,
        string $strBuscar,
        string $formaPago,
        array $fuentes = []
    ): array {
        $where = ["TB1.estado = 'S'"];
        $params = [];
        $joinFuente = "";

        if ($strBuscar !== "") {
            $where[] = "(TB2.razonsocial LIKE ? OR TB1.cuenta LIKE ? OR TB1.ncuentaban LIKE ? OR TB1.tercero LIKE ? OR TB3.nombre LIKE ?)";
            $like = "%$strBuscar%";
            $params = array_merge($params, [$like, $like, $like, $like, $like]);
        }

        $formaPago = strtolower(trim($formaPago));
        if ($formaPago === "cheque") {
            $where[] = "TB1.tipo = 'Corriente'";
        } elseif ($formaPago === "transferencia") {
            $fuentesLimpias = array_values(array_unique(array_filter(array_map("trim", $fuentes), fn($f) => $f !== "")));
            if (!empty($fuentesLimpias)) {
                $placeholders = implode(",", array_fill(0, count($fuentesLimpias), "?"));
                $rowCnt = $this->select(
                    "SELECT COUNT(*) AS total FROM teso_banco_fuente WHERE fuente IN ($placeholders)",
                    $fuentesLimpias
                );
                if (intval($rowCnt["total"] ?? 0) > 0) {
                    $joinFuente = "INNER JOIN teso_banco_fuente TB4 ON TB4.banco = TB1.cuenta";
                    $where[] = "TB4.fuente IN ($placeholders)";
                    $params = array_merge($params, $fuentesLimpias);
                }
            }
        }

        $whereSql = implode(" AND ", $where);

        $limit = "";
        if ($intPaginas > 0) {
            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = " LIMIT $intInicio, $intPaginas";
        } else {
            $intPaginaNow = 1;
        }

        $sql = "SELECT DISTINCT
            TB2.razonsocial AS nombre,
            TB3.nombre AS nombre_cuenta,
            TB1.cuenta,
            TB1.ncuentaban AS cuenta_banco,
            TB1.tipo,
            TB1.tercero
        FROM tesobancosctas TB1
        INNER JOIN terceros TB2 ON TB1.tercero = TB2.cedulanit
        INNER JOIN cuentasnicsp TB3 ON TB1.cuenta = TB3.cuenta
        $joinFuente
        WHERE $whereSql
        ORDER BY TB3.cuenta ASC, TB2.cedulanit ASC $limit";

        $rows = $this->select_all($sql, $params);

        if (!empty($rows)) {
            $cuentasContables = array_values(array_unique(array_column($rows, "cuenta")));
            $phCtas = implode(",", array_fill(0, count($cuentasContables), "?"));
            $saldosRows = $this->select_all(
                "SELECT det.cuenta, COALESCE(SUM(det.valdebito) - SUM(det.valcredito), 0) AS saldo
                 FROM comprobante_det det
                 INNER JOIN comprobante_cab cab ON cab.numerotipo = det.numerotipo AND cab.tipo_comp = det.tipo_comp
                 WHERE det.cuenta IN ($phCtas)
                   AND cab.estado = 1
                   AND cab.fecha > '2017-01-01'
                 GROUP BY det.cuenta",
                $cuentasContables
            );
            $mapaSaldos = [];
            foreach ($saldosRows as $s) {
                $mapaSaldos[$s["cuenta"]] = round(floatval($s["saldo"] ?? 0), 2);
            }

            foreach ($rows as &$r) {
                $r["saldo"] = $mapaSaldos[$r["cuenta"]] ?? 0.0;
            }
            unset($r);
        }

        $sqlTotal = "SELECT COUNT(DISTINCT TB1.cuenta, TB1.ncuentaban) AS total
        FROM tesobancosctas TB1
        INNER JOIN terceros TB2 ON TB1.tercero = TB2.cedulanit
        INNER JOIN cuentasnicsp TB3 ON TB1.cuenta = TB3.cuenta
        $joinFuente
        WHERE $whereSql";

        $totalRecords = intval($this->select($sqlTotal, $params)["total"] ?? 0);

        if ($intPaginas > 0) {
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords / $intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
        } else {
            $totalPages = 1;
        }

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

        return [
            "data" => $rows,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords,
        ];
    }

    public function selectSiguienteCheque(string $cuentaBancaria): string
    {
        if ($cuentaBancaria === "") {
            return "";
        }

        $row = $this->select(
            "SELECT cheque
             FROM tesocheques
             WHERE cuentabancaria = ? AND estado = 'S'
             ORDER BY CAST(cheque AS UNSIGNED) ASC, cheque ASC
             LIMIT 1",
            [$cuentaBancaria]
        );

        return (string) ($row["cheque"] ?? "");
    }

    /**
     * Obtiene cuentas parametrizadas como caja en tesoparametros y cuentacaja.
     */
    private function getCuentasCajaParametrizadas(): array
    {
        $cuentas = [];
        $param = getTesoParametros();
        foreach (["cuentacaja", "cuentacajamenor"] as $campo) {
            $cta = trim((string) ($param[$campo] ?? ""));
            if ($cta !== "") {
                $cuentas[] = $cta;
            }
        }

        $rowsCaja = $this->select_all(
            "SELECT DISTINCT cuenta FROM cuentacaja WHERE estado = 'S' AND cuenta IS NOT NULL AND TRIM(cuenta) <> ''"
        );
        foreach ($rowsCaja as $rc) {
            $cta = trim((string) ($rc["cuenta"] ?? ""));
            if ($cta !== "") {
                $cuentas[] = $cta;
            }
        }

        return array_values(array_unique($cuentas));
    }

    /**
     * Consulta paginada de todas las cuentas de caja configuradas:
     * - Cuentas auxiliares activas bajo grupo 1105 (Caja) en cuentasnicsp
     * - Cuentas auxiliares activas parametrizadas en tesoparametros (cuentacaja, cuentacajamenor) o cuentacaja
     * Incluye saldo contable calculado en lote.
     */
    public function selectCuentasCaja(int $intPaginas, int $intPaginaNow, string $strBuscar): array
    {
        $cuentasParam = $this->getCuentasCajaParametrizadas();
        $where = ["cn.estado = 'S'", "cn.tipo = 'Auxiliar'"];
        $params = [];

        if (!empty($cuentasParam)) {
            $phParam = implode(",", array_fill(0, count($cuentasParam), "?"));
            $where[] = "(cn.cuenta LIKE '1105%' OR cn.cuenta IN ($phParam))";
            $params = array_merge($params, $cuentasParam);
        } else {
            $where[] = "cn.cuenta LIKE '1105%'";
        }

        if ($strBuscar !== "") {
            $where[] = "(cn.cuenta LIKE ? OR cn.nombre LIKE ?)";
            $like = "%$strBuscar%";
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(" AND ", $where);

        $limit = "";
        if ($intPaginas > 0) {
            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = " LIMIT $intInicio, $intPaginas";
        } else {
            $intPaginaNow = 1;
        }

        $rows = $this->select_all(
            "SELECT
                cn.cuenta,
                cn.nombre,
                cn.naturaleza
             FROM cuentasnicsp cn
             WHERE $whereSql
             ORDER BY cn.cuenta ASC $limit",
            $params
        );

        if (!empty($rows)) {
            $cuentasContables = array_values(array_unique(array_column($rows, "cuenta")));
            $phCtas = implode(",", array_fill(0, count($cuentasContables), "?"));
            $saldosRows = $this->select_all(
                "SELECT det.cuenta, COALESCE(SUM(det.valdebito) - SUM(det.valcredito), 0) AS saldo
                 FROM comprobante_det det
                 INNER JOIN comprobante_cab cab ON cab.numerotipo = det.numerotipo AND cab.tipo_comp = det.tipo_comp
                 WHERE det.cuenta IN ($phCtas)
                   AND cab.estado = 1
                   AND cab.fecha > '2017-01-01'
                 GROUP BY det.cuenta",
                $cuentasContables
            );
            $mapaSaldos = [];
            foreach ($saldosRows as $s) {
                $mapaSaldos[$s["cuenta"]] = round(floatval($s["saldo"] ?? 0), 2);
            }

            foreach ($rows as &$r) {
                $r["saldo"] = $mapaSaldos[$r["cuenta"]] ?? 0.0;
            }
            unset($r);
        }

        $totalRecords = intval($this->select(
            "SELECT COUNT(*) AS total FROM cuentasnicsp cn WHERE $whereSql",
            $params
        )["total"] ?? 0);

        if ($intPaginas > 0) {
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords / $intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
        } else {
            $totalPages = 1;
        }

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

        return [
            "data" => $rows,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords,
        ];
    }

    /**
     * Valida que una cuenta seleccionada como caja corresponda a una cuenta de caja activa y auxiliar.
     */
    public function esCuentaCajaValida(string $cuenta): bool
    {
        $cuenta = trim($cuenta);
        if ($cuenta === "") {
            return false;
        }

        $cuentasParam = $this->getCuentasCajaParametrizadas();
        $params = [$cuenta];
        if (!empty($cuentasParam)) {
            $phParam = implode(",", array_fill(0, count($cuentasParam), "?"));
            $condCaja = "(cn.cuenta LIKE '1105%' OR cn.cuenta IN ($phParam))";
            $params = array_merge($params, $cuentasParam);
        } else {
            $condCaja = "cn.cuenta LIKE '1105%'";
        }

        $row = $this->select(
            "SELECT cn.cuenta
             FROM cuentasnicsp cn
             WHERE cn.cuenta = ?
               AND cn.estado = 'S'
               AND cn.tipo = 'Auxiliar'
               AND $condCaja
             LIMIT 1",
            $params
        );

        return !empty($row["cuenta"]);
    }
}
