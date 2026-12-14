<?php
trait EgresosOrdenTrait
{
    /**
     * Lista paginada de obligaciones activas disponibles para generar egreso (sin egreso activo asociado).
     */
    public function selectOrdenesDisponibles(int $intPaginas, int $intPaginaNow, string $strBuscar, array $filtros = []): array
    {
        $where = [
            "op.estado = 'S'",
            "op.tipo_mov = '201'",
            "op.vigencia <> '2017'",
            "NOT EXISTS (SELECT 1 FROM tesoegresos eg WHERE eg.id_orden = op.id_orden AND eg.estado = 'S' AND eg.tipo_mov = '201')",
        ];
        $params = [];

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
            op.valorpagar,
            COALESCE(
                (SELECT SUM(d.valor) FROM tesoordenpago_det d WHERE d.id_orden = op.id_orden AND d.tipo_mov = '201' AND d.estado = 'S'),
                op.valorpagar
            ) AS valor_bruto,
            CASE
                WHEN tr.razonsocial IS NULL OR TRIM(tr.razonsocial) = ''
                    THEN TRIM(CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2))
                ELSE TRIM(tr.razonsocial)
            END AS nombre
        FROM tesoordenpago op
        INNER JOIN terceros tr ON op.tercero = tr.cedulanit
        WHERE $whereSql
        ORDER BY op.id_orden DESC $limit";

        $rows = $this->select_all($sql, $params);
        foreach ($rows as &$r) {
            $bruto = round(floatval($r["valor_bruto"] ?? 0), 2);
            $retenciones = round(floatval($r["valorretenciones"] ?? 0), 2);
            $r["valor_neto"] = round(max(0, $bruto - $retenciones), 2);
        }
        unset($r);

        $sqlTotal = "SELECT COUNT(*) AS total
        FROM tesoordenpago op
        INNER JOIN terceros tr ON op.tercero = tr.cedulanit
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

    /**
     * Carga y valida una obligación para crear un egreso, devolviendo exactamente
     * toda la estructura de ObligacionesModel::selectObligacionCompleta() más totales y cuenta bancaria.
     */
    public function selectOrdenParaEgreso(int $idOrden, int $excluirIdEgreso = 0): array
    {
        $obligacion = $this->obligacionesModel->selectObligacionCompleta($idOrden);
        if (empty($obligacion)) {
            return ["error" => "No existe la obligación #{$idOrden}."];
        }

        if ($excluirIdEgreso === 0) {
            if (($obligacion["estado"] ?? "") !== "S") {
                return ["error" => "La obligación #{$idOrden} no está en estado activo."];
            }
            if ($this->tieneEgresoActivoParaOrden($idOrden)) {
                return ["error" => "La obligación #{$idOrden} ya tiene un egreso activo asociado."];
            }
        }

        $vigenciaOp = (string) ($obligacion["vigencia"] ?? date("Y"));
        $saldoCxp = $this->calcularSaldoCxp($idOrden, $vigenciaOp);
        if ($excluirIdEgreso === 0 && $saldoCxp <= 0) {
            return ["error" => "La obligación #{$idOrden} no tiene saldo CxP disponible."];
        }

        $totales = $this->calcularTotalesObligacion($obligacion);
        $terceroDoc = (string) ($obligacion["tercero"]["cedulanit"] ?? "");
        $rp = (string) ($obligacion["rp"] ?? "");
        $cuentaTercero = $this->resolverCuentaTercero($terceroDoc, $vigenciaOp, $rp);
        $cuentasTercero = $terceroDoc !== "" ? HelperVarios::getCuentasBancoTercero($terceroDoc) : [];

        return [
            "id_orden" => $idOrden,
            "concepto" => (string) ($obligacion["objeto_orden"] ?? ""),
            "valor_orden" => $totales["valor_orden"],
            "valor_retenciones" => $totales["valor_retenciones"],
            "valor_pagar" => $totales["valor_pagar"],
            "saldo_cxp" => $saldoCxp,
            "cuenta_tercero" => $cuentaTercero,
            "cuentas_tercero" => is_array($cuentasTercero) ? $cuentasTercero : [],
            "obligacion" => $obligacion,
        ];
    }

    /**
     * Calcula los totales reales (bruto, retenciones, neto a pagar) evitando la doble
     * sustracción que ocurría en el legacy cuando tesoordenpago.valorpagar ya era neto.
     */
    protected function calcularTotalesObligacion(array $obligacion, array $egreso = []): array
    {
        $detalle = $obligacion["detalle"] ?? [];
        $descuentos = $obligacion["descuentos"] ?? [];

        $sumaRubros = 0.0;
        foreach ($detalle as $r) {
            $sumaRubros += floatval($r["saldo"] ?? 0);
        }

        $sumaRetenciones = 0.0;
        foreach ($descuentos as $d) {
            $sumaRetenciones += floatval($d["valor"] ?? 0);
        }

        $valorOrden = $sumaRubros > 0
            ? round($sumaRubros, 2)
            : round(floatval($egreso["valortotal"] ?? ($obligacion["valor"] ?? 0)), 2);

        $valorRetenciones = $sumaRetenciones > 0
            ? round($sumaRetenciones, 2)
            : round(floatval($obligacion["valorretenciones"] ?? ($egreso["retenciones"] ?? 0)), 2);

        $valorPagar = round($valorOrden - $valorRetenciones, 2);

        return [
            "valor_orden" => $valorOrden,
            "valor_retenciones" => $valorRetenciones,
            "valor_pagar" => $valorPagar,
        ];
    }

    /**
     * Port preparado y seguro de generaSaldoCXP() para validar saldo disponible de la obligación.
     */
    public function calcularSaldoCxp(int $idOrden, string $vigencia): float
    {
        if ($idOrden <= 0 || $vigencia === "") {
            return 0.0;
        }

        $fechaInicio = $vigencia . "-01-01";
        $fechaFin = $vigencia . "-12-31";

        $rowOrden = $this->select(
            "SELECT T.id_orden, COALESCE(SUM(TD.valor), 0) AS total, T.estado
             FROM tesoordenpago T
             INNER JOIN tesoordenpago_det TD ON T.id_orden = TD.id_orden AND TD.tipo_mov = '201'
             WHERE T.id_orden = ?
               AND T.vigencia = ?
               AND T.tipo_mov = '201'
               AND T.estado <> 'N'
               AND TD.valor > 0
               AND T.fecha BETWEEN ? AND ?
             GROUP BY T.id_orden, T.estado",
            [$idOrden, $vigencia, $fechaInicio, $fechaFin]
        );

        $entact = floatval($rowOrden["total"] ?? 0);
        $entsig = (($rowOrden["estado"] ?? "") === "P") ? $entact : 0.0;

        $rowRevEgreso = $this->select(
            "SELECT COUNT(*) AS total
             FROM tesoegresos TE
             INNER JOIN tesoordenpago_det TD ON TE.id_orden = TD.id_orden
             WHERE TE.id_orden = ?
               AND TE.vigencia = ?
               AND TE.tipo_mov IN ('401', '402')
               AND TE.fecha BETWEEN ? AND ?",
            [$idOrden, $vigencia, $fechaInicio, $fechaFin]
        );
        $tieneRevEgreso = intval($rowRevEgreso["total"] ?? 0) > 0;

        $rowRevOrden = $this->select(
            "SELECT COALESCE(SUM(TD.valor), 0) AS total
             FROM tesoordenpago T
             INNER JOIN tesoordenpago_det TD ON TD.id_orden = T.id_orden AND TD.tipo_mov = '401'
             WHERE T.id_orden = ?
               AND T.vigencia = ?
               AND T.tipo_mov = '401'
               AND T.estado <> 'N'
               AND TD.valor > 0
               AND T.fecha BETWEEN ? AND ?",
            [$idOrden, $vigencia, $fechaInicio, $fechaFin]
        );
        $valorReversado = floatval($rowRevOrden["total"] ?? 0);

        $saldo = $tieneRevEgreso
            ? ($entact - $valorReversado)
            : ($entact - $entsig - $valorReversado);

        return round($saldo, 2);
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
     * - Transferencia: filtra por teso_banco_fuente si alguna fuente de la OP está parametrizada.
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

        // Enriquecer saldos y chequeras en lote (evita N+1)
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

            $mapaChequeras = [];
            if ($formaPago === "cheque") {
                $cuentasBanco = array_values(array_unique(array_column($rows, "cuenta_banco")));
                $phBan = implode(",", array_fill(0, count($cuentasBanco), "?"));
                $cheqRows = $this->select_all(
                    "SELECT cuentabancaria, COUNT(*) AS total
                     FROM tesochequeras
                     WHERE cuentabancaria IN ($phBan) AND estado = 'S'
                     GROUP BY cuentabancaria",
                    $cuentasBanco
                );
                foreach ($cheqRows as $c) {
                    $mapaChequeras[$c["cuentabancaria"]] = intval($c["total"] ?? 0) > 0;
                }
            }

            foreach ($rows as &$r) {
                $r["saldo"] = $mapaSaldos[$r["cuenta"]] ?? 0.0;
                $r["tiene_chequera"] = $mapaChequeras[$r["cuenta_banco"]] ?? false;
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
}
