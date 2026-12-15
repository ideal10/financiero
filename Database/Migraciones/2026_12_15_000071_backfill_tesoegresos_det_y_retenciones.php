<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up()
    {
        // Backfill idempotente de tesoegresos_det para egresos históricos (1:1 con tesoordenpago)
        $egresos = $this->con->select_all(
            "SELECT e.id_egreso, e.id_orden, e.vigencia, e.retenciones, e.estado, e.tipo_mov
             FROM tesoegresos e
             WHERE e.tipo_mov = '201'
               AND e.id_orden > 0
               AND NOT EXISTS (
                   SELECT 1 FROM tesoegresos_det d WHERE d.id_egreso = e.id_egreso
               )
             ORDER BY e.id_egreso ASC"
        );

        foreach ($egresos as $eg) {
            $idEgreso = intval($eg["id_egreso"]);
            $idOrden = intval($eg["id_orden"]);
            $estadoEg = (string) ($eg["estado"] ?? "S");
            $vigenciaEg = (string) ($eg["vigencia"] ?? "");
            $retTotalEg = round(floatval($eg["retenciones"] ?? 0), 2);

            $detallesOrden = $this->con->select_all(
                "SELECT * FROM tesoordenpago_det WHERE id_orden = ? AND tipo_mov = '201' ORDER BY id_det ASC",
                [$idOrden]
            );
            if (empty($detallesOrden)) {
                continue;
            }

            // Mapa de cuenta_cred (CxP) desde tesoordenpago_cuenta
            $cuentasOrden = $this->con->select_all(
                "SELECT cuenta_cred, rubro, fuente, productoservicio, indicador_producto,
                        codigo_vigenciag, medio_pago, seccion_presupuestal, bpim
                 FROM tesoordenpago_cuenta
                 WHERE id_orden = ? AND tipo_mov = '201'",
                [$idOrden]
            );
            $mapaCuentas = [];
            $mapaCuentasPorRubro = [];
            foreach ($cuentasOrden as $c) {
                $llave = ($c["rubro"] ?? "") .
                    ($c["fuente"] ?? "") .
                    ($c["productoservicio"] ?? "") .
                    ($c["indicador_producto"] ?? "") .
                    ($c["codigo_vigenciag"] ?? "") .
                    ($c["medio_pago"] ?? "") .
                    ($c["seccion_presupuestal"] ?? "") .
                    ($c["bpim"] ?? "");
                $mapaCuentas[$llave] = $c["cuenta_cred"] ?? "";
                if (!isset($mapaCuentasPorRubro[$c["rubro"]])) {
                    $mapaCuentasPorRubro[$c["rubro"]] = $c["cuenta_cred"] ?? "";
                }
            }

            $detallesPositivos = array_values(array_filter($detallesOrden, function ($d) {
                return round(floatval($d["valor"] ?? 0), 2) > 0;
            }));
            if (!empty($detallesPositivos)) {
                $detallesOrden = $detallesPositivos;
            }

            $totalBruto = 0.0;
            foreach ($detallesOrden as $d) {
                $totalBruto += round(floatval($d["valor"] ?? 0), 2);
            }

            // Prorrateo exacto de retenciones con ajuste de residuo en el último rubro positivo
            $retAcum = 0.0;
            $totalItems = count($detallesOrden);
            foreach ($detallesOrden as $idx => $d) {
                $valorBruto = round(floatval($d["valor"] ?? 0), 2);
                if ($valorBruto <= 0) {
                    $valorRet = 0.0;
                } elseif ($idx === $totalItems - 1) {
                    $valorRet = round($retTotalEg - $retAcum, 2);
                } else {
                    $valorRet = $totalBruto > 0
                        ? round(($valorBruto / $totalBruto) * $retTotalEg, 2)
                        : 0.0;
                    $retAcum += $valorRet;
                }
                if ($valorRet < 0) {
                    $valorRet = 0.0;
                }
                $valorNeto = round($valorBruto - $valorRet, 2);

                $llave = ($d["cuentap"] ?? "") .
                    ($d["fuente"] ?? "") .
                    ($d["productoservicio"] ?? "") .
                    ($d["indicador_producto"] ?? "") .
                    ($d["codigo_vigenciag"] ?? "") .
                    ($d["medio_pago"] ?? "") .
                    ($d["seccion_presupuestal"] ?? "") .
                    ($d["bpim"] ?? "");
                $cuentaDeb = $mapaCuentas[$llave] ?? ($mapaCuentasPorRubro[$d["cuentap"]] ?? "");

                $this->con->insert(
                    "INSERT INTO tesoegresos_det (
                        id_egreso, id_orden, id_orden_det, cuentap, cc, vigencia,
                        fuente, productoservicio, indicador_producto, medio_pago,
                        codigo_vigenciag, codigo_politicap, bpim, seccion_presupuestal,
                        tipo_gasto, divipola, chip, area, detalle_sectorial, meta,
                        cuenta_deb, valor_bruto, valor_retencion, valor_neto, estado, tipo_mov
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                    [
                        $idEgreso,
                        $idOrden,
                        intval($d["id_det"]),
                        (string) ($d["cuentap"] ?? ""),
                        (string) ($d["cc"] ?? ""),
                        $vigenciaEg !== "" ? $vigenciaEg : (string) ($d["vigencia"] ?? ""),
                        (string) ($d["fuente"] ?? ""),
                        (string) ($d["productoservicio"] ?? ""),
                        (string) ($d["indicador_producto"] ?? ""),
                        (string) ($d["medio_pago"] ?? "CSF"),
                        (string) ($d["codigo_vigenciag"] ?? ""),
                        (string) ($d["codigo_politicap"] ?? ""),
                        (string) ($d["bpim"] ?? ""),
                        (string) ($d["seccion_presupuestal"] ?? ""),
                        (string) ($d["tipo_gasto"] ?? ""),
                        (string) ($d["divipola"] ?? ""),
                        (string) ($d["chip"] ?? ""),
                        $d["area"] ?? null,
                        (string) ($d["detalle_sectorial"] ?? ""),
                        (string) ($d["meta"] ?? ""),
                        (string) $cuentaDeb,
                        $valorBruto,
                        $valorRet,
                        $valorNeto,
                        $estadoEg,
                        "201",
                    ]
                );
            }
        }

        // Backfill idempotente de tesoegresos_retenciones para egresos históricos
        $this->con->update(
            "INSERT IGNORE INTO tesoegresos_retenciones (
                id_egreso, id_orden, id_retencion, porcentaje, base, valor, estado
            )
            SELECT
                e.id_egreso,
                e.id_orden,
                r.id_retencion,
                r.porcentaje,
                COALESCE(r.base, 0),
                r.valor,
                e.estado
            FROM tesoegresos e
            INNER JOIN tesoordenpago_retenciones r ON r.id_orden = e.id_orden
            WHERE e.tipo_mov = '201'
              AND r.estado <> 'N'",
            []
        );
    }

    public function down()
    {
        // No se eliminan datos productivos en down para evitar pérdida accidental
    }
};
?>
