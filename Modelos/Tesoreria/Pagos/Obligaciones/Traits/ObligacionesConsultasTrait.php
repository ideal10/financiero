<?php
trait ObligacionesConsultasTrait
{
    /**
     * Consulta paginada (o completa si paginas = 0) de obligaciones para la vista buscar y exportaciones.
     * - buscar: coincidencia parcial en conceptorden, cedulanit o nombre del tercero.
     * - rp y tercero (cedulanit): coincidencia exacta.
     */
    public function selectDatos(array $filtros){
        $intPaginas = isset($filtros["paginas"]) ? intval($filtros["paginas"]) : 25;
        $intPaginaNow = isset($filtros["pagina"]) ? max(1, intval($filtros["pagina"])) : 1;
        $strFechaInicial = trim($filtros["fecha_inicial"] ?? "");
        $strFechaFinal = trim($filtros["fecha_final"] ?? "");
        $strRp = trim($filtros["rp"] ?? "");
        $strTercero = trim($filtros["tercero"] ?? "");
        $strBuscar = trim($filtros["buscar"] ?? "");
        $strEstado = trim($filtros["estado"] ?? "");

        $where = ["ts.tipo_mov = '201'"];
        $params = [];

        if($strFechaInicial !== "" && $strFechaFinal !== ""){
            $where[] = "ts.fecha BETWEEN ? AND ?";
            $params[] = $strFechaInicial;
            $params[] = $strFechaFinal;
        }else if($strFechaInicial !== ""){
            $where[] = "ts.fecha >= ?";
            $params[] = $strFechaInicial;
        }else if($strFechaFinal !== ""){
            $where[] = "ts.fecha <= ?";
            $params[] = $strFechaFinal;
        }

        if($strBuscar !== ""){
            $where[] = "(ts.conceptorden LIKE ? OR tr.cedulanit LIKE ? OR CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2, tr.razonsocial) LIKE ?)";
            $like = "%$strBuscar%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if($strRp !== ""){
            $where[] = "ts.id_rp = ?";
            $params[] = $strRp;
        }

        if($strTercero !== ""){
            $where[] = "tr.cedulanit = ?";
            $params[] = $strTercero;
        }

        if($strEstado !== ""){
            $where[] = "ts.estado = ?";
            $params[] = $strEstado;
        }

        $whereSql = implode(" AND ", $where);

        $limit = "";
        if($intPaginas > 0){
            $intInicio = ($intPaginaNow - 1) * $intPaginas;
            $limit = " LIMIT $intInicio, $intPaginas";
        }else{
            $intPaginaNow = 1;
        }

        $sql = "SELECT
            ts.id_orden,
            ts.vigencia,
            ts.id_rp,
            ts.id_comp,
            DATE_FORMAT(ts.fecha,'%d/%m/%Y') AS fecha,
            ts.tercero,
            ts.conceptorden,
            ts.valorrp,
            ts.saldo,
            ts.valorpagar,
            ts.cuentapagar,
            ts.estado,
            ts.base,
            ts.iva,
            ts.anticipo,
            ts.tipo_mov,
            ts.user,
            ts.medio_pago,
            CASE
                WHEN tr.razonsocial IS NULL OR TRIM(tr.razonsocial) = ''
                    THEN TRIM(CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2))
                ELSE TRIM(tr.razonsocial)
            END AS nombre
        FROM tesoordenpago ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE $whereSql
        ORDER BY ts.id_orden DESC $limit";

        $request = $this->select_all($sql, $params);

        $sqlTotal = "SELECT COUNT(*) AS total
        FROM tesoordenpago ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        WHERE $whereSql";

        $totalRecords = intval($this->select($sqlTotal, $params)["total"] ?? 0);

        if($intPaginas > 0){
            $totalPages = intval($totalRecords > 0 ? ceil($totalRecords / $intPaginas) : 0);
            $totalPages = $totalPages == 0 ? 1 : $totalPages;
        }else{
            $totalPages = 1;
        }

        $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
        if ($startPage + CANT_BTNS - 1 > $totalPages) {
            $startPage = max(1, $totalPages - CANT_BTNS + 1);
        }
        $limitPages = min($startPage + CANT_BTNS, $totalPages + 1);

        return [
            "data" => $request,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords
        ];
    }

    public function selectOrden(int $id){
        $sql = "SELECT * FROM tesoordenpago WHERE id_orden = ? AND tipo_mov = '201'";
        return $this->select($sql, [$id]);
    }

    public function selectConsecutivos(): array{
        $sql = "SELECT id_orden AS id FROM tesoordenpago WHERE tipo_mov = '201' ORDER BY id_orden ASC";
        return $this->select_all($sql);
    }

    public function selectUltimoConsecutivo(): int{
        $sql = "SELECT COALESCE(MAX(id_orden), 0) AS ultimo FROM tesoordenpago WHERE tipo_mov = '201'";
        return intval($this->select($sql)["ultimo"] ?? 0);
    }

    public function tieneEgresos(int $id): bool{
        $row = $this->select(
            "SELECT COUNT(*) AS total FROM tesoegresos WHERE id_orden = ? AND estado = 'S'",
            [$id]
        );
        return intval($row["total"] ?? 0) > 0;
    }

    public function selectFechasAdyacentes(int $id = 0): array{
        if($id > 0){
            $anterior = $this->select(
                "SELECT id_orden, fecha
                 FROM tesoordenpago
                 WHERE tipo_mov = '201' AND id_orden < ? AND estado = 'S'
                 ORDER BY id_orden DESC
                 LIMIT 1",
                [$id]
            );
            $siguiente = $this->select(
                "SELECT id_orden, fecha
                 FROM tesoordenpago
                 WHERE tipo_mov = '201' AND id_orden > ? AND estado = 'S'
                 ORDER BY id_orden ASC
                 LIMIT 1",
                [$id]
            );
        }else{
            $anterior = $this->select(
                "SELECT id_orden, fecha
                 FROM tesoordenpago
                 WHERE tipo_mov = '201' AND estado = 'S'
                 ORDER BY id_orden DESC
                 LIMIT 1"
            );
            $siguiente = [];
        }

        return [
            "anterior" => !empty($anterior) ? $anterior : null,
            "siguiente" => !empty($siguiente) ? $siguiente : null,
        ];
    }

    /**
     * Recupera toda la información de una obligación con la misma estructura de objForm usada en crear.
     */
    public function selectObligacionCompleta(int $id): array{
        $orden = $this->selectOrden($id);
        if(empty($orden)){
            return [];
        }

        $rpInfo = $this->select(
            "SELECT detalle AS objeto, idcdp AS cdp, contrato
             FROM ccpetrp
             WHERE consvigencia = ? AND vigencia = ? AND tipo_mov = '201'
             LIMIT 1",
            [$orden["id_rp"], $orden["vigencia"]]
        );

        $comisionRow = $this->select(
            "SELECT COALESCE(comision, 'N') AS comision
             FROM tesoordenpago_comision
             WHERE orden_id = ?
             LIMIT 1",
            [$id]
        );

        $ivaDescRow = $this->select(
            "SELECT valor FROM tesoordenpagoivadescontable WHERE id_orden = ? LIMIT 1",
            [$id]
        );
        $ivaDescontable = !empty($ivaDescRow) ? "2" : "1";
        $ivaCuentaDescontable = "";
        if($ivaDescontable === "2"){
            $ivaCuentaRow = $this->select(
                "SELECT cuenta
                 FROM comprobante_det
                 WHERE numerotipo = ? AND tipo_comp = ? AND detalle LIKE 'Iva descontable%' AND valdebito > 0
                 LIMIT 1",
                [$id, $this->tipoComprobante]
            );
            $ivaCuentaDescontable = $ivaCuentaRow["cuenta"] ?? "";
        }

        $arrTercero = getTercero($orden["tercero"]);

        $destinoCompra = $this->selectDestinoCompraPorRp($orden["id_rp"], $orden["vigencia"]);
        $cuentasDestino = !empty($destinoCompra)
            ? HelperContabilidad::getCuentasDestino([
                "vigencia" => $orden["vigencia"],
                "destino" => $destinoCompra,
                "con" => $this
            ])
            : [];

        $this->setRp($orden["id_rp"]);
        $pagosDisponiblesRp = $this->selectPagosAnteriores($id, $orden["vigencia"]);

        // Detalle presupuestal (Tab 1) y cuentas contables (Tab 4)
        $cuentasRows = $this->select_all(
            "SELECT cuenta_deb, cuenta_cred, rubro, fuente, productoservicio, indicador_producto, codigo_vigenciag, medio_pago, seccion_presupuestal, bpim
             FROM tesoordenpago_cuenta
             WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );
        $mapaCuentas = [];
        $mapaCuentasPorRubro = [];
        foreach($cuentasRows as $c){
            $llave = ($c["rubro"] ?? "").
                ($c["fuente"] ?? "").
                ($c["productoservicio"] ?? "").
                ($c["indicador_producto"] ?? "").
                ($c["codigo_vigenciag"] ?? "").
                ($c["medio_pago"] ?? "").
                ($c["seccion_presupuestal"] ?? "").
                ($c["bpim"] ?? "");
            $mapaCuentas[$llave] = $c;
            $mapaCuentasPorRubro[$c["rubro"]] ??= $c;
        }

        $detalleRows = $this->select_all(
            "SELECT * FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );
        $detalle = [];
        $totalSaldoActual = 0.0;
        foreach($detalleRows as $r){
            $detSec = ($r["detalle_sectorial"] ?? "") == "" ? 0 : $r["detalle_sectorial"];
            $r["cuenta"] = $r["cuentap"];
            $r["codigo_vigencia"] = $r["codigo_vigenciag"];
            $r["vigencia_gasto"] = $r["codigo_vigenciag"];
            $r["dependencia"] = $r["seccion_presupuestal"];
            $r["indicador"] = $r["indicador_producto"];
            $r["detalle_sectorial"] = $detSec;

            $rubro = $this->rubro->getRubro($r);

            $llave = ($r["cuentap"] ?? "").
                ($r["fuente"] ?? "").
                ($r["productoservicio"] ?? "").
                ($r["indicador_producto"] ?? "").
                ($r["codigo_vigenciag"] ?? "").
                ($r["medio_pago"] ?? "").
                ($r["seccion_presupuestal"] ?? "").
                ($r["bpim"] ?? "");

            $cuentaRow = $mapaCuentas[$llave] ?? ($mapaCuentasPorRubro[$r["cuentap"]] ?? []);
            $cuentaDeb = $cuentaRow["cuenta_deb"] ?? "";
            $cuentaCred = $cuentaRow["cuenta_cred"] ?? "";

            $cuentasOpciones = HelperContabilidad::resolverCuentasDestino($cuentasDestino, $r);
            if($cuentaDeb !== ""){
                $existeDeb = false;
                foreach($cuentasOpciones as $opt){
                    if(($opt["cuenta_debito"] ?? "") === $cuentaDeb){
                        $existeDeb = true;
                        break;
                    }
                }
                if(!$existeDeb){
                    array_unshift($cuentasOpciones, [
                        "cuenta_debito" => $cuentaDeb,
                        "cuenta_credito" => $cuentaCred,
                    ]);
                }
            }
            if(empty($cuentasOpciones)){
                $cuentasOpciones = [[
                    "cuenta_debito" => $cuentaDeb,
                    "cuenta_credito" => $cuentaCred,
                ]];
            }

            $saldoRpRubro = HelperPresupuesto::getSaldoRp([
                "rp" => $orden["id_rp"],
                "vigencia" => $orden["vigencia"],
                "cuenta" => $r["cuentap"],
                "fuente" => $r["fuente"],
                "indicador" => $r["indicador_producto"],
                "bpim" => $r["bpim"],
                "vigencia_gasto" => $r["codigo_vigenciag"],
                "dependencia" => $r["seccion_presupuestal"],
                "detalle_sectorial" => $detSec,
                "meta" => $r["meta"],
                "medio_pago" => $r["medio_pago"],
                "producto_servicio" => $r["productoservicio"],
                "excluir_orden" => $id,
                "con" => $this
            ]);
            $saldoActual = max(0, round(floatval($saldoRpRubro), 2));
            if($saldoActual < floatval($r["valor"])){
                $saldoActual = round(floatval($r["valor"]), 2);
            }
            $totalSaldoActual += $saldoActual;

            $rubro["cuenta_destino"] = [
                "cuentas" => $cuentasOpciones,
                "debito_seleccionada" => $cuentaDeb,
                "credito_seleccionada" => $cuentaCred,
            ];
            $rubro["saldo"] = floatval($r["valor"]);
            $rubro["saldo_formato"] = formatNum($r["valor"], 2);
            $rubro["saldo_actual"] = $saldoActual;
            $rubro["saldo_actual_formato"] = formatNum($saldoActual, 2);
            $rubro["errores"] = ["debito" => [], "credito" => [], "saldo" => []];

            $detalle[] = $rubro;
        }

        // Retenciones / descuentos (Tab 3)
        $retRows = $this->select_all(
            "SELECT
                r.id_retencion AS id,
                ret.codigo,
                ret.nombre,
                COALESCE(ret.iva, '0') AS iva,
                r.porcentaje,
                r.base,
                r.valor,
                COALESCE(ma.automatico, 0) AS automatico
             FROM tesoordenpago_retenciones r
             LEFT JOIN tesoretenciones ret ON ret.id = r.id_retencion
             LEFT JOIN tesoordenpago_retenciones_manual_automatico ma
                ON ma.id_orden = r.id_orden AND ma.id_retencion = r.id_retencion
             WHERE r.id_orden = ?",
            [$id]
        );
        $descuentos = [];
        foreach($retRows as $ret){
            $valorRet = floatval($ret["valor"]);
            $baseRet = floatval($ret["base"]);
            $descuentos[] = [
                "id" => $ret["id"],
                "codigo" => $ret["codigo"] ?? "",
                "nombre" => trim(($ret["codigo"] ?? "")." - ".($ret["nombre"] ?? "")),
                "porcentaje" => floatval($ret["porcentaje"]),
                "iva" => (string) ($ret["iva"] ?? "0"),
                "valor" => $valorRet,
                "valor_formato" => formatNum($valorRet, 2),
                "base" => $baseRet,
                "base_formato" => formatNum($baseRet, 2),
                "auto" => intval($ret["automatico"]) === 1,
                "errores" => [],
            ];
        }

        // Pagos anteriores amortizados y disponibles para edición (Tab 2)
        $pagosGuardadosRows = $this->select_all(
            "SELECT
                b.id_ordenbase AS id,
                b.valor,
                DATE_FORMAT(t.fecha,'%d/%m/%Y') AS fecha,
                t.id_rp AS rp,
                t.tercero,
                t.anticipo
             FROM tesoordenpago_bases b
             INNER JOIN tesoordenpago t ON t.id_orden = b.id_ordenbase AND t.tipo_mov = '201'
             WHERE b.id_orden = ?",
            [$id]
        );
        $mapaGuardados = [];
        foreach($pagosGuardadosRows as $pg){
            $mapaGuardados[$pg["id"]] = $pg;
        }

        $pagosAnteriores = [];
        $idsAgregados = [];
        foreach($pagosDisponiblesRp as $pagoDisp){
            $idPago = $pagoDisp["id"];
            $idsAgregados[$idPago] = true;
            if(isset($mapaGuardados[$idPago])){
                $valorAmortizado = floatval($mapaGuardados[$idPago]["valor"]);
                $pagoDisp["valor"] = $valorAmortizado;
                $pagoDisp["valor_formato"] = formatNum($valorAmortizado, 2);
                $pagoDisp["pagos"] = true;
            }
            $pagosAnteriores[] = $pagoDisp;
        }

        foreach($pagosGuardadosRows as $p){
            if(isset($idsAgregados[$p["id"]])){
                continue;
            }
            $terceroPago = getTercero($p["tercero"]);
            $valorPago = floatval($p["valor"]);
            $pagosAnteriores[] = [
                "id" => $p["id"],
                "fecha" => $p["fecha"],
                "rp" => $p["rp"],
                "tercero" => $p["tercero"],
                "tercero_nombre" => $terceroPago["nombre"] ?? "",
                "anticipo" => ($p["anticipo"] ?? "") == "S",
                "valor" => $valorPago,
                "valor_formato" => formatNum($valorPago, 2),
                "valor_maximo" => $valorPago,
                "errores" => [],
                "pagos" => true,
            ];
        }

        $iva = floatval($orden["iva"]);

        return [
            "consecutivo" => $orden["id_orden"],
            "fecha" => $orden["fecha"],
            "vigencia" => $orden["vigencia"],
            "medio_pago" => (string) ($orden["medio_pago"] ?? ""),
            "anticipo" => ($orden["anticipo"] ?? "") == "S",
            "comision" => ($comisionRow["comision"] ?? "N") == "S",
            "estado" => $orden["estado"],
            "rp" => $orden["id_rp"],
            "cdp" => $rpInfo["cdp"] ?? "",
            "contrato" => $rpInfo["contrato"] ?? "",
            "user" => $orden["user"] ?? "",
            "valorretenciones" => floatval($orden["valorretenciones"] ?? 0),
            "objeto" => $rpInfo["objeto"] ?? "",
            "objeto_orden" => $orden["conceptorden"] ?? "",
            "valor_rp" => floatval($orden["valorrp"]),
            "saldo_rp" => $orden["estado"] === "S" ? round($totalSaldoActual, 2) : floatval($orden["saldo"]),
            "pagos_vigencia" => 0,
            "pagos_vigencia_formato" => "$0",
            "iva" => $iva,
            "iva_formato" => formatNum($iva, 2),
            "iva_descontable" => $ivaDescontable,
            "iva_cuenta_descontable" => $ivaCuentaDescontable,
            "base" => floatval($orden["base"]),
            "valor" => floatval($orden["valorpagar"]),
            "tercero" => [
                "cedulanit" => $orden["tercero"],
                "nombre" => $arrTercero["nombre"] ?? "",
                "regimen" => $arrTercero["regimen"] ?? "",
            ],
            "detalle" => $detalle,
            "descuentos" => $descuentos,
            "pagos_anteriores" => $pagosAnteriores,
        ];
    }

    /**
     * Restaura el saldo en ccpetrp_detalle y ccpetrp correspondiente a una obligación.
     */
    protected function restaurarSaldoRpOrden(array $orden, array $detalles): void{
        $totalRestaurar = 0.0;
        foreach($detalles as $det){
            $valorDet = floatval($det["valor"]);
            if($valorDet <= 0){
                continue;
            }
            $totalRestaurar += $valorDet;

            $detSec = trim((string) ($det["detalle_sectorial"] ?? ""));
            $meta = trim((string) ($det["meta"] ?? ""));
            $esDetSecVacio = ($detSec === "" || $detSec === "0");
            $esMetaVacia = ($meta === "" || $meta === "0");

            $condDetSec = $esDetSecVacio
                ? "COALESCE(NULLIF(TRIM(detalle_sectorial), ''), '0') = '0'"
                : "TRIM(detalle_sectorial) = ?";
            $condMeta = $esMetaVacia
                ? "COALESCE(NULLIF(TRIM(meta), ''), '0') = '0'"
                : "TRIM(meta) = ?";

            $paramsBase = [
                $det["cuentap"],
                $det["fuente"],
                $det["productoservicio"],
                $det["indicador_producto"],
                $det["codigo_vigenciag"],
                $det["seccion_presupuestal"],
                $det["bpim"],
                $det["medio_pago"],
                $orden["id_rp"],
                $orden["vigencia"]
            ];

            $paramsExactos = $paramsBase;
            if(!$esDetSecVacio){
                $paramsExactos[] = $detSec;
            }
            if(!$esMetaVacia){
                $paramsExactos[] = $meta;
            }

            $whereBase = "cuenta = ?
                   AND fuente = ?
                   AND productoservicio = ?
                   AND indicador_producto = ?
                   AND codigo_vigenciag = ?
                   AND seccion_presupuestal = ?
                   AND bpim = ?
                   AND medio_pago = ?
                   AND consvigencia = ?
                   AND vigencia = ?
                   AND tipo_mov = '201'";

            $existeExacto = $this->select(
                "SELECT COUNT(*) AS total
                 FROM ccpetrp_detalle
                 WHERE $whereBase
                   AND $condDetSec
                   AND $condMeta",
                $paramsExactos
            );

            if(intval($existeExacto["total"] ?? 0) > 0){
                $this->update(
                    "UPDATE ccpetrp_detalle
                     SET saldo = LEAST(valor, saldo + ?)
                     WHERE $whereBase
                       AND $condDetSec
                       AND $condMeta",
                    array_merge([$valorDet], $paramsExactos)
                );
            }else{
                $existeBase = $this->select(
                    "SELECT COUNT(*) AS total
                     FROM ccpetrp_detalle
                     WHERE $whereBase",
                    $paramsBase
                );

                if(intval($existeBase["total"] ?? 0) > 0){
                    $this->update(
                        "UPDATE ccpetrp_detalle
                         SET saldo = LEAST(valor, saldo + ?)
                         WHERE $whereBase",
                        array_merge([$valorDet], $paramsBase)
                    );
                }else{
                    $this->update(
                        "UPDATE ccpetrp_detalle
                         SET saldo = LEAST(valor, saldo + ?)
                         WHERE cuenta = ?
                           AND consvigencia = ?
                           AND vigencia = ?
                           AND tipo_mov = '201'",
                        [$valorDet, $det["cuentap"], $orden["id_rp"], $orden["vigencia"]]
                    );
                }
            }
        }

        if($totalRestaurar <= 0){
            $totalRestaurar = floatval($orden["valorpagar"] ?? 0);
        }

        if($totalRestaurar > 0){
            $this->update(
                "UPDATE ccpetrp
                 SET saldo = LEAST(valor, saldo + ?)
                 WHERE consvigencia = ?
                   AND vigencia = ?
                   AND tipo_mov = '201'",
                [$totalRestaurar, $orden["id_rp"], $orden["vigencia"]]
            );
        }
    }

    /**
     * Annuls the obligation, restores the RP balance and annuls its type 11
     * voucher (header and lines, through VoucherStore, for $strUsuario).
     *
     * @throws \Modules\Contabilidad\Comprobante\InvalidComprobanteWrite
     */
    public function anularOrden(int $id, string $strUsuario = ""){
        $orden = $this->selectOrden($id);
        if(empty($orden)){
            return false;
        }

        $detalles = $this->select_all(
            "SELECT cuentap, fuente, productoservicio, indicador_producto, medio_pago, codigo_vigenciag, bpim, seccion_presupuestal, detalle_sectorial, meta, valor
             FROM tesoordenpago_det
             WHERE id_orden = ? AND tipo_mov = '201'",
            [$id]
        );

        $updated = $this->update(
            "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'",
            ["N", $id]
        );
        if(!$updated){
            return false;
        }

        $this->update("UPDATE tesoordenpago_det SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'", ["N", $id]);
        $this->update("UPDATE tesoordenpago_cuenta SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'", ["N", $id]);
        $this->update("UPDATE tesoordenpago_retenciones SET estado = ? WHERE id_orden = ?", ["N", $id]);
        $this->delete("DELETE FROM tesoordenpago_bases WHERE id_orden = ?", [$id]);

        $this->restaurarSaldoRpOrden($orden, $detalles);

        $con = \App\Database::mysqli();
        $key = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $this->tipoComprobante, $id);
        if(new \Modules\Contabilidad\Comprobante\ComprobanteReader($con)->activeHeaderExists($key)){
            new \Modules\Contabilidad\Comprobante\ComprobanteStore($con)->annul(
                $key,
                \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($con), $strUsuario)
            );
        }

        return true;
    }
}
