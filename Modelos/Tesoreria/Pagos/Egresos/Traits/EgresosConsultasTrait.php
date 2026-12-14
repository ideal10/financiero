<?php
trait EgresosConsultasTrait
{
    /**
     * Consulta paginada (o completa si paginas = 0) de egresos (tipo_mov = '201')
     * para egresos-buscar y exportación a Excel.
     */
    public function selectDatos(array $filtros): array
    {
        $intPaginas = isset($filtros["paginas"]) ? intval($filtros["paginas"]) : 25;
        $intPaginaNow = isset($filtros["pagina"]) ? max(1, intval($filtros["pagina"])) : 1;
        $strFechaInicial = trim((string) ($filtros["fecha_inicial"] ?? ""));
        $strFechaFinal = trim((string) ($filtros["fecha_final"] ?? ""));
        $strBuscar = trim((string) ($filtros["buscar"] ?? ""));
        $strOrden = trim((string) ($filtros["orden"] ?? ""));
        $strTercero = trim((string) ($filtros["tercero"] ?? ""));
        $strEstado = strtoupper(trim((string) ($filtros["estado"] ?? "")));

        $where = ["ts.tipo_mov = '201'"];
        $params = [];

        if ($strFechaInicial !== "" && $strFechaFinal !== "") {
            $where[] = "ts.fecha BETWEEN ? AND ?";
            $params[] = $strFechaInicial;
            $params[] = $strFechaFinal;
        } elseif ($strFechaInicial !== "") {
            $where[] = "ts.fecha >= ?";
            $params[] = $strFechaInicial;
        } elseif ($strFechaFinal !== "") {
            $where[] = "ts.fecha <= ?";
            $params[] = $strFechaFinal;
        }

        if ($strBuscar !== "") {
            $where[] = "(CAST(ts.id_egreso AS CHAR) LIKE ? OR ts.concepto LIKE ?)";
            $like = "%$strBuscar%";
            $params[] = $like;
            $params[] = $like;
        }

        if ($strOrden !== "") {
            $where[] = "ts.id_orden = ?";
            $params[] = intval($strOrden);
        }

        if ($strTercero !== "") {
            $where[] = "(ts.tercero LIKE ? OR CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2, tr.razonsocial) LIKE ?)";
            $likeTer = "%$strTercero%";
            $params[] = $likeTer;
            $params[] = $likeTer;
        }

        if ($strEstado !== "") {
            $where[] = "ts.estado = ?";
            $params[] = $strEstado;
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
            ts.id_egreso,
            ts.id_comp,
            ts.id_orden,
            DATE_FORMAT(ts.fecha, '%d/%m/%Y') AS fecha,
            ts.vigencia,
            ts.valortotal,
            ts.retenciones,
            ts.valorpago,
            ts.concepto,
            ts.banco,
            ts.cheque,
            ts.tercero,
            ts.cuentabanco,
            ts.estado,
            ts.pago,
            ts.tipo_propa,
            ts.tipo_mov,
            ts.user,
            COALESCE(mp.nombre, '') AS medio_pago_ssf,
            CASE
                WHEN tr.razonsocial IS NULL OR TRIM(tr.razonsocial) = ''
                    THEN TRIM(CONCAT_WS(' ', tr.nombre1, tr.nombre2, tr.apellido1, tr.apellido2))
                ELSE TRIM(tr.razonsocial)
            END AS nombre
        FROM tesoegresos ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
        LEFT JOIN tesomediodepago mp ON mp.id = ts.tipo_propa AND ts.tipo_propa <> ''
        WHERE $whereSql
        ORDER BY ts.id_egreso DESC $limit";

        $request = $this->select_all($sql, $params);

        $sqlTotal = "SELECT COUNT(*) AS total
        FROM tesoegresos ts
        INNER JOIN terceros tr ON ts.tercero = tr.cedulanit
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
            "data" => $request,
            "start_page" => $startPage,
            "limit_page" => $limitPages,
            "total_pages" => $totalPages,
            "total_records" => $totalRecords,
        ];
    }

    public function selectEgreso(int $id): array
    {
        $row = $this->select(
            "SELECT * FROM tesoegresos WHERE id_egreso = ? AND tipo_mov = '201' LIMIT 1",
            [$id]
        );
        return is_array($row) ? $row : [];
    }

    public function selectConsecutivos(): array
    {
        return $this->select_all(
            "SELECT id_egreso AS id FROM tesoegresos WHERE tipo_mov = '201' ORDER BY id_egreso ASC"
        );
    }

    public function selectUltimoConsecutivo(): int
    {
        $row = $this->select(
            "SELECT COALESCE(MAX(id_egreso), 0) AS ultimo FROM tesoegresos WHERE tipo_mov = '201'"
        );
        return intval($row["ultimo"] ?? 0);
    }

    public function tieneEgresoActivoParaOrden(int $idOrden, int $excluirIdEgreso = 0): bool
    {
        $sql = "SELECT COUNT(*) AS total
                FROM tesoegresos
                WHERE id_orden = ? AND estado = 'S' AND tipo_mov = '201'";
        $params = [$idOrden];

        if ($excluirIdEgreso > 0) {
            $sql .= " AND id_egreso <> ?";
            $params[] = $excluirIdEgreso;
        }

        $row = $this->select($sql, $params);
        return intval($row["total"] ?? 0) > 0;
    }

    public function selectFechasAdyacentes(int $id = 0): array
    {
        if ($id > 0) {
            $anterior = $this->select(
                "SELECT id_egreso, fecha
                 FROM tesoegresos
                 WHERE tipo_mov = '201' AND id_egreso < ? AND estado = 'S'
                 ORDER BY id_egreso DESC
                 LIMIT 1",
                [$id]
            );
            $siguiente = $this->select(
                "SELECT id_egreso, fecha
                 FROM tesoegresos
                 WHERE tipo_mov = '201' AND id_egreso > ? AND estado = 'S'
                 ORDER BY id_egreso ASC
                 LIMIT 1",
                [$id]
            );
        } else {
            $anterior = $this->select(
                "SELECT id_egreso, fecha
                 FROM tesoegresos
                 WHERE tipo_mov = '201' AND estado = 'S'
                 ORDER BY id_egreso DESC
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
     * Recupera el egreso completo junto con toda la información visual de su obligación
     * reutilizando ObligacionesModel::selectObligacionCompleta().
     */
    public function selectEgresoCompleto(int $id): array
    {
        $egreso = $this->selectEgreso($id);
        if (empty($egreso)) {
            return [];
        }

        $idOrden = intval($egreso["id_orden"] ?? 0);
        $obligacion = $idOrden > 0 ? $this->obligacionesModel->selectObligacionCompleta($idOrden) : [];

        $totales = $this->calcularTotalesObligacion($obligacion, $egreso);
        $terceroDoc = $obligacion["tercero"]["cedulanit"] ?? ($egreso["tercero"] ?? "");
        $vigenciaOp = (string) ($obligacion["vigencia"] ?? ($egreso["vigencia"] ?? ""));
        $rp = (string) ($obligacion["rp"] ?? "");

        $cuentaTercero = $this->resolverCuentaTercero($terceroDoc, $vigenciaOp, $rp);
        $cuentasTercero = $terceroDoc !== "" ? HelperVarios::getCuentasBancoTercero($terceroDoc) : [];

        $bancoInfo = $this->resolverInfoBancoEgreso($egreso);
        $medioPagoSsf = $this->resolverInfoMedioPagoSsf((string) ($egreso["tipo_propa"] ?? ""));
        $formaPago = strtolower(trim((string) ($egreso["pago"] ?? "")));

        return [
            "consecutivo" => intval($egreso["id_egreso"]),
            "id_comp" => intval($egreso["id_comp"] ?? 0),
            "id_orden" => $idOrden,
            "fecha" => (string) ($egreso["fecha"] ?? ""),
            "vigencia" => (string) ($egreso["vigencia"] ?? ""),
            "estado" => (string) ($egreso["estado"] ?? ""),
            "concepto" => (string) ($egreso["concepto"] ?? ""),
            "user" => (string) ($egreso["user"] ?? ""),
            "forma_pago" => $formaPago,
            "numero_cheque" => $formaPago === "cheque" ? (string) ($egreso["cheque"] ?? "") : "",
            "numero_transferencia" => $formaPago === "transferencia" ? (string) ($egreso["cheque"] ?? "") : "",
            "banco" => $bancoInfo,
            "medio_pago_ssf" => $medioPagoSsf,
            "cuenta_tercero" => $cuentaTercero,
            "numero_cuenta_tercero" => "",
            "cuentas_tercero" => is_array($cuentasTercero) ? $cuentasTercero : [],
            "valor_orden" => $totales["valor_orden"],
            "valor_retenciones" => $totales["valor_retenciones"],
            "valor_pagar" => $totales["valor_pagar"],
            "saldo_cxp" => $idOrden > 0 ? $this->calcularSaldoCxp($idOrden, $vigenciaOp) : 0.0,
            "obligacion" => $obligacion,
        ];
    }

    /**
     * Anula integralmente un egreso activo liberando la obligación, chequera/cheque,
     * afectación presupuestal, retenciones presupuestales y comprobante contable.
     */
    public function anularEgreso(int $id): bool
    {
        $egreso = $this->selectEgreso($id);
        if (empty($egreso) || ($egreso["estado"] ?? "") !== "S") {
            return false;
        }

        $updated = $this->update(
            "UPDATE tesoegresos SET estado = ? WHERE id_egreso = ? AND tipo_mov = '201'",
            ["N", $id]
        );
        if (!$updated) {
            return false;
        }

        $idOrden = intval($egreso["id_orden"] ?? 0);
        if ($idOrden > 0) {
            $this->update(
                "UPDATE tesoordenpago SET estado = ? WHERE id_orden = ? AND tipo_mov = '201'",
                ["S", $idOrden]
            );

            // Solo revertimos pasa_ppto si las retenciones pasan a presupuesto en el egreso (conta_pago == 2)
            $contaPago = (string) (getTesoParametros()["conta_pago"] ?? "");
            if ($contaPago === "2") {
                $this->update(
                    "UPDATE tesoordenpago_retenciones SET pasa_ppto = ? WHERE id_orden = ?",
                    ["N", $idOrden]
                );
            }
        }

        // Liberar cheque, chequera y relación tesoegresos_cheque
        $this->liberarChequeYChequera($egreso, true);

        // Limpiar afectación presupuestal de pago y retenciones
        $this->delete(
            "DELETE FROM pptorecibopagoppto WHERE idrecibo = ? AND vigencia = ?",
            [$id, (string) ($egreso["vigencia"] ?? "")]
        );
        $this->delete(
            "DELETE FROM pptoretencionpago WHERE idrecibo = ? AND tipo = 'egreso'",
            [$id]
        );

        // Anular comprobante contable (cabecera y detalle)
        $this->update(
            "UPDATE comprobante_cab SET estado = ? WHERE numerotipo = ? AND tipo_comp = ?",
            [0, $id, $this->tipoComprobante]
        );
        $this->update(
            "UPDATE comprobante_det SET estado = ? WHERE numerotipo = ? AND tipo_comp = ?",
            [0, $id, $this->tipoComprobante]
        );

        return true;
    }

    protected function resolverInfoBancoEgreso(array $egreso): array
    {
        $formaPago = strtolower(trim((string) ($egreso["pago"] ?? "")));
        $cuentaContable = trim((string) ($egreso["banco"] ?? ""));
        $cuentaBanco = trim((string) ($egreso["cuentabanco"] ?? ""));

        if ($formaPago === "caja") {
            $caja = HelperTesoreria::getCuentaCaja();
            $cuentaCaja = $cuentaContable !== "" ? $cuentaContable : ($caja["cuenta"] ?? "");
            $nombreCaja = $caja["nombre"] ?? "";
            if ($cuentaContable !== "" && $cuentaContable !== ($caja["cuenta"] ?? "")) {
                $ctaRow = $this->select(
                    "SELECT nombre FROM cuentasnicsp WHERE cuenta = ? LIMIT 1",
                    [$cuentaContable]
                );
                $nombreCaja = $ctaRow["nombre"] ?? $nombreCaja;
            }
            return [
                "cuenta" => $cuentaCaja,
                "cuenta_banco" => "",
                "nombre" => $nombreCaja,
                "nombre_cuenta" => $nombreCaja,
                "tipo" => "Caja",
                "tercero" => "",
            ];
        }

        if ($cuentaContable === "" && $cuentaBanco === "") {
            return [
                "cuenta" => "",
                "cuenta_banco" => "",
                "nombre" => "",
                "nombre_cuenta" => "",
                "tipo" => "",
                "tercero" => "",
            ];
        }

        $row = $this->select(
            "SELECT
                TB2.razonsocial AS nombre,
                TB3.nombre AS nombre_cuenta,
                TB1.cuenta,
                TB1.ncuentaban AS cuenta_banco,
                TB1.tipo,
                TB1.tercero
             FROM tesobancosctas TB1
             INNER JOIN terceros TB2 ON TB1.tercero = TB2.cedulanit
             INNER JOIN cuentasnicsp TB3 ON TB1.cuenta = TB3.cuenta
             WHERE TB1.cuenta = ? AND (? = '' OR TB1.ncuentaban = ?)
             LIMIT 1",
            [$cuentaContable, $cuentaBanco, $cuentaBanco]
        );

        if (!empty($row)) {
            return $row;
        }

        return [
            "cuenta" => $cuentaContable,
            "cuenta_banco" => $cuentaBanco,
            "nombre" => "",
            "nombre_cuenta" => "",
            "tipo" => "",
            "tercero" => "",
        ];
    }

    protected function resolverInfoMedioPagoSsf(string $idMedioPago): array
    {
        if ($idMedioPago === "") {
            return [
                "id" => "",
                "nombre" => "",
                "cuenta" => "",
                "tercero" => "",
            ];
        }

        $row = $this->select(
            "SELECT id, nombre, cuentacontable AS cuenta, tercero
             FROM tesomediodepago
             WHERE id = ?
             LIMIT 1",
            [$idMedioPago]
        );

        return [
            "id" => (string) ($row["id"] ?? $idMedioPago),
            "nombre" => (string) ($row["nombre"] ?? ""),
            "cuenta" => (string) ($row["cuenta"] ?? ""),
            "tercero" => (string) ($row["tercero"] ?? ""),
        ];
    }
}
