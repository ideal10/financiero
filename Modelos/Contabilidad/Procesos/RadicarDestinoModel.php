<?php

/**
 * RETIRED: Radicar destino de compra (Buscar, Crear and Ver) reads and writes
 * through App\Accounting\PurchaseDestination (PurchaseDestinationRepository,
 * BudgetCommitmentRepository, PurchaseDestinationCatalog and
 * PurchaseDestinationEditor) instead. The MVC core still loads this model
 * for the RadicarDestino controller, so the file stays.
 */
class RadicarDestinoModel extends Mysql
{
    function __construct()
    {
        parent::__construct();
    }

    public function getAllDestinosCompra()
    {
        $sql = "SELECT codigo, nombre 
            FROM almdestinocompra 
            WHERE estado = 'S' 
            ORDER BY codigo ASC";
        return $this->select_all($sql);
    }

    public function getAllRetenciones()
    {
        $sql = "SELECT 
                id,
                codigo,
                nombre,
                CONCAT(codigo, ' - ', nombre) AS nombre_completo,
                tipo,
                estado,
                retencion,
                terceros,
                iva,
                destino,
                nomina,
                participacion
            FROM tesoretenciones 
            WHERE estado = 'S' 
            ORDER BY id ASC";
        return $this->select_all($sql);
    }

    public function getAllRps($vigencia, $txt_search, $pagina_actual, $limite_pagina)
    {
        $limit = $search = "";
        $inicio = ($pagina_actual - 1) * intval($limite_pagina);

        if ($limite_pagina !== "" && intval($limite_pagina) > 0) {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        if ($txt_search !== "") {
            $search = "AND (
                CONCAT_WS(' ', rp.consvigencia, rp.detalle) LIKE '%$txt_search%'
                OR rp.tercero LIKE '%$txt_search%'
                OR t.cedulanit LIKE '%$txt_search%'
                OR t.razonsocial LIKE '%$txt_search%'
                OR CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2) LIKE '%$txt_search%'
            )";
        }

        $sql_rps = "SELECT 
                rp.consvigencia,
                rp.detalle,
                rp.vigencia,
                rp.fecha,
                rp.valor,
                rp.tercero,
                CASE 
                    WHEN t.razonsocial IS NULL OR TRIM(t.razonsocial) = '' 
                    THEN TRIM(CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), '')))
                    ELSE TRIM(t.razonsocial) 
                END AS nombre_tercero
            FROM ccpetrp AS rp
            LEFT JOIN ccpetdc AS dc
                ON rp.consvigencia = dc.consvigencia AND rp.vigenciacdp = dc.vigencia AND dc.estado <> 'N'
            LEFT JOIN hum_nom_cdp_rp AS hnr
                ON rp.consvigencia = hnr.rp AND rp.vigencia = hnr.vigencia
            LEFT JOIN terceros AS t
                ON rp.tercero = t.cedulanit
            WHERE rp.vigenciacdp = '$vigencia'
                AND rp.estado = 'S'
                AND rp.tipo_mov = '201'
                AND ROUND(rp.saldo, 2) > 0
                AND dc.consvigencia IS NULL
                AND dc.vigencia IS NULL
                AND hnr.rp IS NULL
                $search
            ORDER BY rp.consvigencia ASC
            $limit";
        $row_rps = $this->select_all($sql_rps);

        $sql_total = "SELECT COUNT(*) AS total_row
            FROM ccpetrp AS rp
            LEFT JOIN ccpetdc AS dc
                ON rp.consvigencia = dc.consvigencia AND rp.vigenciacdp = dc.vigencia AND dc.estado <> 'N'
            LEFT JOIN hum_nom_cdp_rp AS hnr
                ON rp.consvigencia = hnr.rp AND rp.vigencia = hnr.vigencia
            LEFT JOIN terceros AS t
                ON rp.tercero = t.cedulanit
            WHERE rp.vigenciacdp = '$vigencia'
                AND rp.estado = 'S'
                AND rp.tipo_mov = '201'
                AND ROUND(rp.saldo, 2) > 0
                AND dc.consvigencia IS NULL
                AND dc.vigencia IS NULL
                AND hnr.rp IS NULL
                $search";
        $total_registros = $this->select($sql_total)["total_row"];

        $totalPages = intval($total_registros > 0 && $limite_pagina !== "" ? ceil($total_registros / $limite_pagina) : 1);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return array(
            "data" => $row_rps,
            "total" => $totalPages
        );
    }

    public function getRpByConsecutivo($rp, $vigencia)
    {
        $sql = "SELECT 
                rp.consvigencia,
                rp.vigencia,
                rp.fecha,
                rp.vigenciacdp,
                rp.contrato,
                rp.idcdp,
                rp.tercero,
                CASE 
                    WHEN t.razonsocial IS NULL OR TRIM(t.razonsocial) = '' 
                    THEN TRIM(CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), '')))
                    ELSE TRIM(t.razonsocial) 
                END AS nombre_tercero,
                COALESCE(NULLIF(TRIM(cdp.objeto), ''), rp.detalle) AS objeto,
                rp.valor,
                rp.saldo,
                rp.estado,
                rp.tipo_mov,
                COALESCE(rc.id, '') AS id_registro_contrato,
                COALESCE(rc.secop_url, '') AS secop_url
            FROM ccpetrp AS rp
            LEFT JOIN terceros AS t 
                ON rp.tercero = t.cedulanit
            LEFT JOIN ccpetcdp AS cdp 
                ON rp.idcdp = cdp.consvigencia AND rp.vigenciacdp = cdp.vigencia AND cdp.tipo_mov = '201'
            LEFT JOIN ccp_registro_contrato AS rc
                ON rp.idcdp = rc.cdp AND rp.vigenciacdp = rc.vigencia AND rc.estado <> 'N'
            WHERE rp.consvigencia = ? 
                AND rp.vigencia = ?
                AND rp.tipo_mov = '201'";

        return $this->select($sql, [$rp, $vigencia]);
    }

    public function getDetalleRp($rp, $vigencia)
    {
        $maxVersion = getVersionGastosCcpet();

        $sql = "SELECT 
                det.cuenta,
                COALESCE(c.nombre, '') AS nombre_cuenta,
                det.productoservicio,
                COALESCE(NULLIF(srv.titulo, ''), bt.titulo, '') AS nombre_productoservicio,
                det.fuente,
                COALESCE(NULLIF(f.fuente_financiacion, ''), fc.nombre, '') AS nombre_fuente,
                det.valor,
                det.estado,
                det.indicador_producto,
                COALESCE(ind.indicador_producto, '') AS nombre_indicador,
                det.medio_pago,
                det.codigo_vigenciag,
                COALESCE(vg.nombre, '') AS nombre_vigenciag,
                COALESCE(det.codigo_politicap, '') AS codigo_politicap,
                det.bpim,
                det.seccion_presupuestal,
                COALESCE(sp.nombre, '') AS nombre_seccion_presupuestal,
                SUBSTR(det.indicador_producto, 1, 2) AS codigo_sector,
                COALESCE(sec.nombre, '') AS nombre_sector
            FROM ccpetrp_detalle AS det
            LEFT JOIN ccpet_vigenciadelgasto AS vg
                ON det.codigo_vigenciag = vg.codigo
            LEFT JOIN pptoseccion_presupuestal AS sp
                ON CAST(det.seccion_presupuestal AS UNSIGNED) = CAST(sp.id_seccion_presupuestal AS UNSIGNED)
            LEFT JOIN cuentasccpet AS c
                ON c.version = '$maxVersion'
                AND (
                    (c.codigo = det.cuenta AND (c.codigo_auxiliar = '' OR c.codigo_auxiliar IS NULL))
                    OR CONCAT(c.codigo, '-', c.codigo_auxiliar) = det.cuenta
                )
            LEFT JOIN ccpet_fuentes AS f
                ON det.fuente = f.id_fuente
            LEFT JOIN ccpet_fuentes_cuipo AS fc
                ON det.fuente = fc.codigo_fuente
            LEFT JOIN (
                SELECT codigo_indicador, MAX(indicador_producto) AS indicador_producto
                FROM ccpetproductos
                GROUP BY codigo_indicador
            ) AS ind
                ON det.indicador_producto = ind.codigo_indicador AND det.indicador_producto != ''
            LEFT JOIN ccpetservicios AS srv
                ON det.productoservicio = srv.grupo AND det.productoservicio != ''
            LEFT JOIN ccpetbienestransportables AS bt
                ON det.productoservicio = bt.grupo AND det.productoservicio != ''
            LEFT JOIN ccpetsectores AS sec
                ON SUBSTR(det.indicador_producto, 1, 2) = sec.codigo AND det.indicador_producto != ''
            WHERE det.consvigencia = '$rp'
                AND det.vigencia = '$vigencia'
                AND det.tipo_mov = '201'
                AND det.valor > 0
            GROUP BY det.id_cdpdetalle";

        return $this->select_all($sql);
    }

    public function getCuentasDebito($cuenta, $sector, $destino, $seccion)
    {
        $partesCuenta = explode('-', $cuenta);
        $cuentaBase = $partesCuenta[0];

        $sqlConcepto = "SELECT concepto_cont, tipo
                        FROM ccpetcuentas_concepto_contable
                        WHERE cuenta_p = '$cuentaBase'
                            AND estado = 'S'";
        $rowConcepto = $this->select($sqlConcepto);

        $secInt = intval($seccion);
        $sqlCc = "SELECT id_cc
                  FROM centrocostos_seccionpresupuestal
                  WHERE (id_sp = '$secInt' OR id_sp = '$seccion')";
        $rowCc = $this->select($sqlCc);

        if (empty($rowConcepto) || empty($rowCc)) {
            return [];
        }

        $sqlSectores = "SELECT id_cuenta
                        FROM ccpet_cuentasectores
                        WHERE id_sector = '$sector'";
        $rowsSectores = $this->select_all($sqlSectores);
        $arrCuentasSector = array_column($rowsSectores, 'id_cuenta');

        $codigoConcepto = $rowConcepto['concepto_cont'];
        $tipoConcepto = $rowConcepto['tipo'];
        $idCc = $rowCc['id_cc'];

        $sqlCuentas = "SELECT 
                det.cuenta,
                det.asociado_a,
                det.cc,
                COALESCE(
                    NULLIF((SELECT c.nombre FROM cuentas AS c WHERE c.cuenta = det.cuenta AND c.tipo = 'Auxiliar' LIMIT 1), ''),
                    (SELECT cn.nombre FROM cuentasnicsp AS cn WHERE cn.cuenta = det.cuenta AND cn.tipo = 'Auxiliar' LIMIT 1),
                    ''
                ) AS nombre_cuenta
            FROM conceptoscontables_det AS det
            WHERE det.codigo = '$codigoConcepto'
                AND det.cc = '$idCc'
                AND det.tipo = '$tipoConcepto'
                AND det.debito = 'S'
                AND det.destino_compra = '$destino'
            GROUP BY det.cuenta";

        $rowsCuentas = $this->select_all($sqlCuentas);
        $resultado = [];

        foreach ($rowsCuentas as $row) {
            $prefijo2 = substr($row['cuenta'], 0, 2);
            $prefijo4 = substr($row['cuenta'], 0, 4);

            if ($prefijo2 != '55') {
                $resultado[] = $row;
            } else if (
                in_array($prefijo4, $arrCuentasSector)
                || substr($cuentaBase, 0, 3) != '2.3'
                || $destino != '00'
            ) {
                $resultado[] = $row;
            }
        }

        return $resultado;
    }

    public function getConsecutivoTabla(string $tabla)
    {
        $sql = "SELECT IFNULL(MAX(id), 0) + 1 AS consecutivo FROM $tabla";
        $row = $this->select($sql);
        return (int) ($row["consecutivo"] ?? 1);
    }

    public function existeRadicadoRp($rp, $vigencia)
    {
        $sql = "SELECT COUNT(*) AS total FROM ccpetdc WHERE consvigencia = ? AND vigencia = ? AND estado <> 'N'";
        $row = $this->select($sql, [$rp, $vigencia]);
        return intval($row["total"] ?? 0) > 0;
    }

    public function isNominaRp($rp, $vigencia)
    {
        $sql = "SELECT COUNT(*) AS total FROM hum_nom_cdp_rp WHERE rp = ? AND vigencia = ?";
        $row = $this->select($sql, [$rp, $vigencia]);
        return intval($row["total"] ?? 0) > 0;
    }

    public function saveRadicarDestino(array $cabecera, array $detalle, array $retenciones)
    {
        return $this->transaction(function () use ($cabecera, $detalle, $retenciones) {
            $idCabecera = $this->getConsecutivoTabla("ccpetdc");

            $sqlCabecera = "INSERT INTO ccpetdc (id, vigencia, consvigencia, estado, fecha, tercero, valor, saldo, contrato, idcdp, tipo_mov, detalle)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $arrValuesCab = [
                $idCabecera,
                $cabecera["vigencia"],
                $cabecera["rp"],
                "S",
                $cabecera["fecha"],
                $cabecera["tercero"],
                $cabecera["valor"],
                0,
                $cabecera["contrato"],
                $cabecera["idcdp"],
                "201",
                $cabecera["detalle"]
            ];
            $this->insert($sqlCabecera, $arrValuesCab);

            $sqlDetalle = "INSERT INTO ccpetdc_detalle (
                    id, vigencia, consvigencia, cuenta, productoservicio, fuente,
                    tipo_mov, estado, indicador_producto, cod_politicap, cod_vigenciag,
                    valor, saldo, saldo_liberado, medio_pago, idrp, destino_compra,
                    sector, cuenta_debito, cuenta_credito, contabiliza, seccion_presupuestal, bpim
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $sqlCuentasAdd = "INSERT INTO ccpetdc_cuentasadd (id_detalle, consvigencia, vigencia, cuenta_debito, cuenta_credito, estado)
                              VALUES (?, ?, ?, ?, ?, ?)";

            foreach ($detalle as $item) {
                $idDetalle = $this->getConsecutivoTabla("ccpetdc_detalle");
                $cuentaDebitoPrincipal = $item["cuentas_contables"][0]["cuenta_debito"] ?? "";
                $cuentaCreditoPrincipal = $item["cuentas_contables"][0]["cuenta_credito"] ?? "";

                $arrValuesDet = [
                    $idDetalle,
                    $cabecera["vigencia"],
                    $idCabecera,
                    $item["cuenta"],
                    $item["productoservicio"],
                    $item["fuente"],
                    "201",
                    "S",
                    $item["indicador_producto"],
                    $item["codigo_politicap"],
                    $item["codigo_vigenciag"],
                    $item["valor"],
                    0,
                    0,
                    $item["medio_pago"],
                    $cabecera["rp"],
                    $item["destino_compra"],
                    $item["codigo_sector"],
                    $cuentaDebitoPrincipal,
                    $cuentaCreditoPrincipal,
                    $item["contabiliza"],
                    $item["seccion_presupuestal"],
                    $item["bpim"]
                ];
                $this->insert($sqlDetalle, $arrValuesDet);

                $totalCuentas = count(is_countable($item["cuentas_contables"]) ? $item["cuentas_contables"] : (array) $item["cuentas_contables"]);
                if ($totalCuentas > 1) {
                    for ($i = 1; $i < $totalCuentas; $i++) {
                        $arrValuesAdd = [
                            $idDetalle,
                            $idCabecera,
                            $cabecera["vigencia"],
                            $item["cuentas_contables"][$i]["cuenta_debito"],
                            $item["cuentas_contables"][$i]["cuenta_credito"],
                            "S"
                        ];
                        $this->insert($sqlCuentasAdd, $arrValuesAdd);
                    }
                }
            }

            if (!empty($retenciones)) {
                $sqlRetencion = "INSERT INTO ccpetdc_retenciones (id, iddestino, idretencion, porcentaje, valor, estado)
                                 VALUES (?, ?, ?, ?, ?, ?)";

                foreach ($retenciones as $ret) {
                    $idRetencionRow = $this->getConsecutivoTabla("ccpetdc_retenciones");
                    $arrValuesRet = [
                        $idRetencionRow,
                        $idCabecera,
                        $ret["idretencion"],
                        $ret["porcentaje"],
                        $ret["valor"],
                        "S"
                    ];
                    $this->insert($sqlRetencion, $arrValuesRet);
                }
            }

            return $idCabecera;
        });
    }

    public function getDataSearch($pagina_actual, $limite_pagina, array $filtros)
    {
        $where = "WHERE 1=1";

        if (!empty($filtros['codigo'])) {
            $codigo = $filtros['codigo'];
            $where .= " AND dc.id LIKE '$codigo'";
        }

        if (!empty($filtros['rp'])) {
            $rp = $filtros['rp'];
            $where .= " AND dc.consvigencia LIKE '$rp'";
        }

        if (!empty($filtros['objeto'])) {
            $objeto = $filtros['objeto'];
            $where .= " AND dc.detalle LIKE '%$objeto%'";
        }

        if (!empty($filtros['tercero'])) {
            $tercero = $filtros['tercero'];
            $where .= " AND (
                dc.tercero LIKE '%$tercero%'
                OR t.cedulanit LIKE '%$tercero%'
                OR t.razonsocial LIKE '%$tercero%'
                OR CONCAT_WS(' ', t.nombre1, t.nombre2, t.apellido1, t.apellido2) LIKE '%$tercero%'
            )";
        }

        if (!empty($filtros['fecha_inicial']) && !empty($filtros['fecha_final'])) {
            $fechaIni = $filtros['fecha_inicial'];
            $fechaFin = $filtros['fecha_final'];
            $where .= " AND dc.fecha BETWEEN '$fechaIni' AND '$fechaFin'";
        } elseif (!empty($filtros['fecha_inicial'])) {
            $fechaIni = $filtros['fecha_inicial'];
            $where .= " AND dc.fecha >= '$fechaIni'";
        } elseif (!empty($filtros['fecha_final'])) {
            $fechaFin = $filtros['fecha_final'];
            $where .= " AND dc.fecha <= '$fechaFin'";
        }

        if (!empty($filtros['estado'])) {
            $estado = $filtros['estado'];
            $where .= " AND dc.estado = '$estado'";
        }

        $limit = "";
        $inicio = ($pagina_actual - 1) * intval($limite_pagina);
        if ($limite_pagina !== "" && intval($limite_pagina) > 0) {
            $limit = "LIMIT $inicio, $limite_pagina";
        }

        $sql = "SELECT 
                    dc.id,
                    dc.consvigencia AS rp,
                    dc.vigencia,
                    dc.estado,
                    dc.fecha,
                    dc.tercero,
                    CASE 
                        WHEN t.razonsocial IS NOT NULL AND TRIM(t.razonsocial) <> '' THEN TRIM(t.razonsocial)
                        ELSE TRIM(CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), '')))
                    END AS nombre_tercero,
                    dc.valor,
                    dc.contrato,
                    dc.idcdp,
                    dc.detalle AS objeto
                FROM ccpetdc AS dc
                LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit
                $where
                ORDER BY dc.id DESC
                $limit";
        $rows = $this->select_all($sql);

        $sql_total = "SELECT COUNT(*) AS total_row
                      FROM ccpetdc AS dc
                      LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit
                      $where";
        $total_registros = intval($this->select($sql_total)["total_row"] ?? 0);

        $totalPages = intval($total_registros > 0 && $limite_pagina !== "" ? ceil($total_registros / $limite_pagina) : 1);
        $totalPages = $totalPages == 0 ? 1 : $totalPages;

        return [
            "data" => $rows,
            "total" => $totalPages,
            "total_registros" => $total_registros
        ];
    }

    public function getRadicadoById($id)
    {
        $sql = "SELECT 
                    dc.id,
                    dc.consvigencia AS rp,
                    dc.vigencia,
                    dc.estado,
                    dc.fecha,
                    dc.tercero,
                    dc.valor,
                    dc.contrato,
                    dc.idcdp,
                    dc.detalle
                FROM ccpetdc AS dc
                WHERE dc.id = ?";
        return $this->select($sql, [$id]);
    }

    public function tieneOrdenesPagoActivasOPagadas($rp, $vigencia)
    {
        $sql = "SELECT COUNT(*) AS total 
                FROM tesoordenpago 
                WHERE id_rp = ? 
                  AND vigencia = ? 
                  AND estado IN ('S', 'P')";
        $res = $this->select($sql, [$rp, $vigencia]);
        return intval($res["total"] ?? 0) > 0;
    }

    public function anularRadicado($id)
    {
        return $this->transaction(function () use ($id) {
            $sqlCab = "UPDATE ccpetdc SET estado = 'N' WHERE id = ?";
            $this->update($sqlCab, [$id]);

            $sqlDet = "UPDATE ccpetdc_detalle SET estado = 'N' WHERE consvigencia = ?";
            $this->update($sqlDet, [$id]);

            $sqlCuentas = "UPDATE ccpetdc_cuentasadd SET estado = 'N' WHERE consvigencia = ?";
            $this->update($sqlCuentas, [$id]);

            $sqlRet = "UPDATE ccpetdc_retenciones SET estado = 'N' WHERE iddestino = ?";
            $this->update($sqlRet, [$id]);

            return true;
        });
    }

    public function getRadicadoCompleto($id)
    {
        $sqlCab = "SELECT 
                    dc.id,
                    dc.consvigencia AS rp,
                    dc.vigencia,
                    dc.estado,
                    dc.fecha,
                    dc.contrato,
                    dc.idcdp,
                    dc.tercero,
                    CASE 
                        WHEN t.razonsocial IS NOT NULL AND TRIM(t.razonsocial) <> '' THEN TRIM(t.razonsocial)
                        ELSE TRIM(CONCAT_WS(' ', NULLIF(TRIM(t.nombre1), ''), NULLIF(TRIM(t.nombre2), ''), NULLIF(TRIM(t.apellido1), ''), NULLIF(TRIM(t.apellido2), '')))
                    END AS nombre_tercero,
                    COALESCE(NULLIF(TRIM(cdp.objeto), ''), dc.detalle) AS objeto,
                    dc.valor,
                    COALESCE(rc.id, '') AS id_registro_contrato,
                    COALESCE(rc.secop_url, '') AS secop_url
                FROM ccpetdc AS dc
                LEFT JOIN terceros AS t ON dc.tercero = t.cedulanit
                LEFT JOIN ccpetcdp AS cdp 
                    ON dc.idcdp = cdp.consvigencia AND dc.vigencia = cdp.vigencia AND cdp.tipo_mov = '201'
                LEFT JOIN ccp_registro_contrato AS rc
                    ON dc.idcdp = rc.cdp AND dc.vigencia = rc.vigencia AND rc.estado <> 'N'
                WHERE dc.id = ?";
        $cabecera = $this->select($sqlCab, [$id]);
        if (empty($cabecera)) {
            return [];
        }

        $maxVersion = getVersionGastosCcpet();
        $sqlDet = "SELECT 
                    det.id,
                    det.vigencia,
                    det.consvigencia,
                    det.cuenta,
                    COALESCE(c.nombre, '') AS nombre_cuenta,
                    det.productoservicio,
                    COALESCE(NULLIF(srv.titulo, ''), bt.titulo, '') AS nombre_productoservicio,
                    det.fuente,
                    COALESCE(NULLIF(f.fuente_financiacion, ''), fc.nombre, '') AS nombre_fuente,
                    det.valor,
                    det.estado,
                    det.indicador_producto,
                    COALESCE(ind.indicador_producto, '') AS nombre_indicador,
                    det.medio_pago,
                    det.cod_vigenciag AS codigo_vigenciag,
                    COALESCE(vg.nombre, '') AS nombre_vigenciag,
                    COALESCE(det.cod_politicap, '') AS codigo_politicap,
                    det.bpim,
                    det.seccion_presupuestal,
                    COALESCE(sp.nombre, '') AS nombre_seccion_presupuestal,
                    COALESCE(NULLIF(det.sector, ''), SUBSTR(det.indicador_producto, 1, 2)) AS codigo_sector,
                    COALESCE(sec.nombre, '') AS nombre_sector,
                    det.destino_compra,
                    det.cuenta_debito,
                    det.cuenta_credito,
                    det.contabiliza
                FROM ccpetdc_detalle AS det
                LEFT JOIN ccpet_vigenciadelgasto AS vg
                    ON det.cod_vigenciag = vg.codigo
                LEFT JOIN pptoseccion_presupuestal AS sp
                    ON CAST(det.seccion_presupuestal AS UNSIGNED) = CAST(sp.id_seccion_presupuestal AS UNSIGNED)
                LEFT JOIN cuentasccpet AS c
                    ON c.version = '$maxVersion'
                    AND (
                        (c.codigo = det.cuenta AND (c.codigo_auxiliar = '' OR c.codigo_auxiliar IS NULL))
                        OR CONCAT(c.codigo, '-', c.codigo_auxiliar) = det.cuenta
                    )
                LEFT JOIN ccpet_fuentes AS f
                    ON det.fuente = f.id_fuente
                LEFT JOIN ccpet_fuentes_cuipo AS fc
                    ON det.fuente = fc.codigo_fuente
                LEFT JOIN (
                    SELECT codigo_indicador, MAX(indicador_producto) AS indicador_producto
                    FROM ccpetproductos
                    GROUP BY codigo_indicador
                ) AS ind
                    ON det.indicador_producto = ind.codigo_indicador AND det.indicador_producto != ''
                LEFT JOIN ccpetservicios AS srv
                    ON det.productoservicio = srv.grupo AND det.productoservicio != ''
                LEFT JOIN ccpetbienestransportables AS bt
                    ON det.productoservicio = bt.grupo AND det.productoservicio != ''
                LEFT JOIN ccpetsectores AS sec
                    ON COALESCE(NULLIF(det.sector, ''), SUBSTR(det.indicador_producto, 1, 2)) = sec.codigo
                WHERE det.consvigencia = ?
                GROUP BY det.id
                ORDER BY det.id ASC";
        $detalleRows = $this->select_all($sqlDet, [$id]);

        $sqlAdd = "SELECT cuenta_debito, cuenta_credito 
                   FROM ccpetdc_cuentasadd 
                   WHERE id_detalle = ? AND consvigencia = ? AND estado = 'S'
                   ORDER BY id ASC";

        $detalle = [];
        foreach ($detalleRows as $row) {
            $cuentasContables = [
                [
                    "cuenta_debito" => $row["cuenta_debito"] ?? "",
                    "cuenta_credito" => $row["cuenta_credito"] ?? ""
                ]
            ];

            $addRows = $this->select_all($sqlAdd, [$row["id"], $id]);
            if (!empty($addRows)) {
                foreach ($addRows as $add) {
                    $cuentasContables[] = [
                        "cuenta_debito" => $add["cuenta_debito"] ?? "",
                        "cuenta_credito" => $add["cuenta_credito"] ?? ""
                    ];
                }
            }

            $row["cuentas_contables"] = $cuentasContables;
            $detalle[] = $row;
        }

        $sqlRet = "SELECT 
                    r.id,
                    r.iddestino,
                    r.idretencion,
                    COALESCE(tr.id, r.idretencion) AS id_retencion,
                    COALESCE(tr.codigo, '') AS codigo,
                    r.porcentaje,
                    r.valor,
                    COALESCE(tr.nombre, '') AS nombre
                   FROM ccpetdc_retenciones AS r
                   LEFT JOIN tesoretenciones AS tr ON r.idretencion = tr.id
                   WHERE r.iddestino = ? AND r.estado = 'S'
                   ORDER BY r.id ASC";
        $retenciones = $this->select_all($sqlRet, [$id]);

        return [
            "cabecera" => $cabecera,
            "detalle" => $detalle,
            "retenciones" => $retenciones
        ];
    }

    public function updateRadicarDestino($id, $vigencia, array $detalle, array $retenciones, bool $noAplicaRetenciones)
    {
        return $this->transaction(function () use ($id, $vigencia, $detalle, $retenciones, $noAplicaRetenciones) {
            $sqlUpdDetalle = "UPDATE ccpetdc_detalle 
                              SET destino_compra = ?, 
                                  cuenta_debito = ?, 
                                  cuenta_credito = ?, 
                                  contabiliza = ? 
                              WHERE id = ? AND consvigencia = ?";

            $sqlDelAdd = "DELETE FROM ccpetdc_cuentasadd WHERE consvigencia = ?";
            $this->delete($sqlDelAdd, [$id]);

            $sqlInsAdd = "INSERT INTO ccpetdc_cuentasadd (id_detalle, consvigencia, vigencia, cuenta_debito, cuenta_credito, estado)
                          VALUES (?, ?, ?, ?, ?, 'S')";

            foreach ($detalle as $item) {
                $idDetalle = $item["id"];
                $cuentaDebitoPrincipal = $item["cuentas_contables"][0]["cuenta_debito"] ?? "";
                $cuentaCreditoPrincipal = $item["cuentas_contables"][0]["cuenta_credito"] ?? "";
                $contabiliza = (isset($item["contabiliza"]) && $item["contabiliza"] === "N") ? "N" : "S";

                $arrValuesDet = [
                    $item["destino_compra"],
                    $cuentaDebitoPrincipal,
                    $cuentaCreditoPrincipal,
                    $contabiliza,
                    $idDetalle,
                    $id
                ];
                $this->update($sqlUpdDetalle, $arrValuesDet);

                $totalCuentas = count(is_countable($item["cuentas_contables"]) ? $item["cuentas_contables"] : (array) $item["cuentas_contables"]);
                if ($totalCuentas > 1) {
                    for ($i = 1; $i < $totalCuentas; $i++) {
                        $arrValuesAdd = [
                            $idDetalle,
                            $id,
                            $vigencia,
                            $item["cuentas_contables"][$i]["cuenta_debito"],
                            $item["cuentas_contables"][$i]["cuenta_credito"]
                        ];
                        $this->insert($sqlInsAdd, $arrValuesAdd);
                    }
                }
            }

            $sqlDelRet = "DELETE FROM ccpetdc_retenciones WHERE iddestino = ?";
            $this->delete($sqlDelRet, [$id]);

            if (!$noAplicaRetenciones && !empty($retenciones)) {
                $sqlInsRet = "INSERT INTO ccpetdc_retenciones (id, iddestino, idretencion, porcentaje, valor, estado)
                              VALUES (?, ?, ?, ?, ?, ?)";
                foreach ($retenciones as $ret) {
                    $idRetRow = $this->getConsecutivoTabla("ccpetdc_retenciones");
                    $arrValuesRet = [
                        $idRetRow,
                        $id,
                        $ret["idretencion"],
                        $ret["porcentaje"],
                        $ret["valor"],
                        "S"
                    ];
                    $this->insert($sqlInsRet, $arrValuesRet);
                }
            }

            return true;
        });
    }
}
