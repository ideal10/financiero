<?php

class InversionInicialModel extends Mysql {
    private $pdtId;
    private $vigencia;
    private $seccionPresupuestal;
    private $dependencia;
    private $bpin;
    private $nombreProyecto;
    private $codProyecto;
    private $medioPago;
    private $fuente;
    private $valor;
    private $indicadorProducto;
    private $producto;
    private $meta;
    private $politicaPublica;
    private $vigenciaGasto;
    private $detalleSectorial;
    private $gastoSectorial;
    private $flagMeta;

    public function __construct(){
        parent::__construct();
        $this->flagMeta = $this->getFlagMetaInversion();
    }

    public function getFlagMetaInversion() {
        $config = configBasica();
        return isset($config['meta']) && intval($config['meta']) === 1 ? 1 : 0;
    }

    public function getAllPdtActivos() {
        $sql = "
            SELECT
                id,
                nombre_pdt,
                YEAR(fecha_inicio) AS vigencia_inicial
            FROM
                plan_pdt
            WHERE 
                estado = 'S'
            ORDER BY
                id
        ";
        return $this->select_all($sql);
    }

    private function buildMetaCondition($alias = 'det', $meta = '', array &$params = []) {
        if ($this->flagMeta == 1) {
            $params[] = (string)$meta;
            return " AND {$alias}.metas = ?";
        }
        return " AND ({$alias}.metas = '0' OR {$alias}.metas = '' OR {$alias}.metas IS NULL)";
    }

    private function buildRowKey($dependencia, $bpin, $indicador, $meta, $fuente) {
        $metaKey = $this->flagMeta == 1 ? trim((string)$meta) : '';
        return trim((string)$dependencia) . '|' . trim((string)$bpin) . '|' . trim((string)$indicador) . '|' . $metaKey . '|' . trim((string)$fuente);
    }

    public function getEstructuraPresupuestalPoai($pdtId, $vigencia, $seccionPresupuestal, $dependencia, $sectores = [], $programas = [], $productos = [], $indicadores = []) {

        $arrData = [];
        $seenKeys = [];

        $this->pdtId = intval($pdtId);
        $this->vigencia = trim((string)$vigencia);
        $this->seccionPresupuestal = trim((string)$seccionPresupuestal);
        $this->dependencia = trim((string)$dependencia);

        $sectoresList = is_array($sectores) ? array_values(array_filter(array_map('strval', $sectores), function ($v) { return $v !== ''; })) : [];
        $programasList = is_array($programas) ? array_values(array_filter(array_map('strval', $programas), function ($v) { return $v !== ''; })) : [];
        $productosList = is_array($productos) ? array_values(array_filter(array_map('strval', $productos), function ($v) { return $v !== ''; })) : [];
        $indicadoresList = is_array($indicadores) ? array_values(array_filter(array_map('strval', $indicadores), function ($v) { return $v !== ''; })) : [];

        $paramsLineas = [$this->pdtId];
        $filtroSector = "";
        $filtroPrograma = "";

        if (!empty($sectoresList)) {
            $placeholders = implode(",", array_fill(0, count($sectoresList), "?"));
            $filtroSector = " AND indicativo_cab.sector IN ($placeholders)";
            $paramsLineas = array_merge($paramsLineas, $sectoresList);
        }

        if (!empty($programasList)) {
            $placeholders = implode(",", array_fill(0, count($programasList), "?"));
            $filtroPrograma = " AND indicativo_cab.programa IN ($placeholders)";
            $paramsLineas = array_merge($paramsLineas, $programasList);
        }

        $sqlLineas = "
            SELECT
                indicativo_cab.id AS plan_indicativo_id,
                indicativo_lineas.linea_id,
                eje_estrategico.nombre AS nombre_linea_estrategica,
                indicativo_cab.sector,
                sectores.nombre AS nombre_sector,
                indicativo_cab.programa,
                programas.nombre AS nombre_programa,
                programas.codigo_subprograma,
                programas.nombre_subprograma
            FROM
                plan_indicativo_det_lineas AS indicativo_lineas
            INNER JOIN
                plan_indicativo_cab AS indicativo_cab ON indicativo_lineas.plan_id = indicativo_cab.id
            INNER JOIN
                plan_eje_estrategico AS eje_estrategico ON indicativo_lineas.linea_id = eje_estrategico.id
            INNER JOIN
                ccpetsectores AS sectores ON indicativo_cab.sector = sectores.codigo
            INNER JOIN
                ccpetprogramas AS programas ON indicativo_cab.programa = programas.codigo
            WHERE
                indicativo_cab.pdt_id = ?
                $filtroSector
                $filtroPrograma
            ORDER BY
                indicativo_lineas.linea_id ASC,
                indicativo_cab.sector ASC,
                indicativo_cab.programa ASC
        ";

        $rowLineas = $this->select_all($sqlLineas, $paramsLineas);

        foreach ($rowLineas as $linea) {

            if ($this->flagMeta == 1) {
                $sqlMetas = "
                    SELECT
                        codigo,
                        nombre,
                        indicador
                    FROM
                        plan_indicativo_det_metas
                    WHERE
                        plan_id = ?
                    ORDER BY
                        codigo ASC
                ";
                $rowMetas = $this->select_all($sqlMetas, [$linea['plan_indicativo_id']]);
            } else {
                $sqlMetas = "
                    SELECT DISTINCT
                        '' AS codigo,
                        '' AS nombre,
                        indicador
                    FROM (
                        SELECT codigo AS indicador
                        FROM plan_indicativo_det_indicadores
                        WHERE plan_id = ?
                        UNION
                        SELECT indicador
                        FROM plan_indicativo_det_metas
                        WHERE plan_id = ?
                    ) AS indicadores_plan
                    WHERE
                        indicador IS NOT NULL
                        AND indicador != ''
                    ORDER BY
                        indicador ASC
                ";
                $rowMetas = $this->select_all($sqlMetas, [$linea['plan_indicativo_id'], $linea['plan_indicativo_id']]);
            }

            foreach ($rowMetas as $meta) {

                $codigoProducto = substr($meta['indicador'], 0, 7);

                if (!empty($productosList) && !in_array((string)$codigoProducto, $productosList, true)) {
                    continue;
                }

                if (!empty($indicadoresList) && !in_array((string)$meta['indicador'], $indicadoresList, true)) {
                    continue;
                }

                $rowProducto = $this->select(
                    "SELECT DISTINCT producto FROM ccpetproductos WHERE cod_producto = ?",
                    [$codigoProducto]
                );

                $rowIndicador = $this->select(
                    "SELECT DISTINCT indicador_producto FROM ccpetproductos WHERE codigo_indicador = ?",
                    [$meta['indicador']]
                );

                $paramsBanco = [$linea['programa']];
                $filtroSeccion = "";
                $filtroDependencia = "";

                if ($this->seccionPresupuestal !== "") {
                    $filtroSeccion = " AND banco_proyecto.seccion = ?";
                    $paramsBanco[] = $this->seccionPresupuestal;
                }

                if ($this->dependencia !== "") {
                    $filtroDependencia = " AND banco_proyecto.dependencia = ?";
                    $paramsBanco[] = $this->dependencia;
                }

                $sqlBancoProyectos = "
                    SELECT
                        banco_proyecto.id,
                        banco_proyecto.bpin,
                        banco_proyecto.objeto,
                        banco_proyecto.dependencia
                    FROM
                        plan_banco_proyectos AS banco_proyecto
                    INNER JOIN
                        plan_inscripcion_proyectos AS inscripcion ON inscripcion.banco_proyecto_id = banco_proyecto.id
                    WHERE
                        banco_proyecto.programa = ?
                        AND banco_proyecto.estado = 'S'
                        AND inscripcion.estado = 'S'
                        $filtroSeccion
                        $filtroDependencia
                ";

                $arrBancoProyectos = $this->select_all($sqlBancoProyectos, $paramsBanco);

                foreach ($arrBancoProyectos as $rowBancoProyectos) {

                    if ($rowBancoProyectos == false) {
                        continue;
                    }

                    // Agrupado por fuente (Opción A): una sola fila por (proyecto, indicador, meta, fuente)
                    // conservando desglose CSF/SSF sugerido por Planeación.
                    if ($this->flagMeta == 1) {
                        $sqlFuentes = "
                            SELECT
                                bpd.fuente AS codigo_fuente,
                                (
                                    SELECT fuente.nombre
                                    FROM ccpet_fuentes_cuipo AS fuente
                                    WHERE fuente.codigo_fuente = bpd.fuente
                                    LIMIT 1
                                ) AS nombre_fuente,
                                SUM(bpd.valor) AS valor_fuente,
                                SUM(CASE WHEN bpd.medio_pago = 'CSF' THEN bpd.valor ELSE 0 END) AS valor_planeacion_csf,
                                SUM(CASE WHEN bpd.medio_pago = 'SSF' THEN bpd.valor ELSE 0 END) AS valor_planeacion_ssf
                            FROM
                                plan_banco_proyectos_det AS bpd
                            WHERE
                                bpd.banco_proyecto_id = ?
                                AND bpd.vigencia = ?
                                AND bpd.indicador = ?
                                AND bpd.meta = ?
                            GROUP BY
                                bpd.fuente
                            ORDER BY
                                bpd.fuente ASC
                        ";
                        $rowFuentes = $this->select_all($sqlFuentes, [
                            $rowBancoProyectos['id'],
                            $this->vigencia,
                            $meta['indicador'],
                            $meta['codigo']
                        ]);
                    } else {
                        $sqlFuentes = "
                            SELECT
                                bpd.fuente AS codigo_fuente,
                                (
                                    SELECT fuente.nombre
                                    FROM ccpet_fuentes_cuipo AS fuente
                                    WHERE fuente.codigo_fuente = bpd.fuente
                                    LIMIT 1
                                ) AS nombre_fuente,
                                SUM(bpd.valor) AS valor_fuente,
                                SUM(CASE WHEN bpd.medio_pago = 'CSF' THEN bpd.valor ELSE 0 END) AS valor_planeacion_csf,
                                SUM(CASE WHEN bpd.medio_pago = 'SSF' THEN bpd.valor ELSE 0 END) AS valor_planeacion_ssf
                            FROM
                                plan_banco_proyectos_det AS bpd
                            WHERE
                                bpd.banco_proyecto_id = ?
                                AND bpd.vigencia = ?
                                AND bpd.indicador = ?
                            GROUP BY
                                bpd.fuente
                            ORDER BY
                                bpd.fuente ASC
                        ";
                        $rowFuentes = $this->select_all($sqlFuentes, [
                            $rowBancoProyectos['id'],
                            $this->vigencia,
                            $meta['indicador']
                        ]);
                    }

                    foreach ($rowFuentes as $fuente) {

                        $paramsPtto = [
                            $rowBancoProyectos['bpin'],
                            $rowBancoProyectos['dependencia'],
                            $this->vigencia,
                            $fuente['codigo_fuente'],
                            $meta['indicador']
                        ];
                        $filtroMetaPresupuesto = $this->buildMetaCondition('det', $meta['codigo'], $paramsPtto);

                        $sqlPresupuesto = "
                            SELECT
                                COUNT(*) AS total_filas,
                                SUM(det.valorcsf + det.valorssf) AS valor_presupuesto,
                                SUM(det.valorcsf) AS valor_csf,
                                SUM(det.valorssf) AS valor_ssf
                            FROM
                                ccpproyectospresupuesto AS cab
                            INNER JOIN
                                ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
                            WHERE
                                cab.codigo = ?
                                AND cab.idunidadej = ?
                                AND cab.vigencia = ?
                                AND det.id_fuente = ?
                                AND det.indicador_producto = ?
                                $filtroMetaPresupuesto
                                AND cab.estado = 'S'
                                AND det.estado = 'S'
                        ";

                        $rowPresupuesto = $this->select($sqlPresupuesto, $paramsPtto);

                        $tieneCaptura = !empty($rowPresupuesto) && intval($rowPresupuesto['total_filas'] ?? 0) > 0;
                        $valorPlanCsf = (float)($fuente['valor_planeacion_csf'] ?? 0);
                        $valorPlanSsf = (float)($fuente['valor_planeacion_ssf'] ?? 0);
                        $medioPagoSugerido = ($valorPlanSsf > 0 && $valorPlanCsf <= 0) ? 'SSF' : 'CSF';

                        $codigoMeta = $this->flagMeta == 1 ? $meta['codigo'] : "";
                        $rowKey = $this->buildRowKey(
                            $rowBancoProyectos['dependencia'],
                            $rowBancoProyectos['bpin'],
                            $meta['indicador'],
                            $codigoMeta,
                            $fuente['codigo_fuente']
                        );
                        $seenKeys[$rowKey] = true;

                        $arrTemp = [
                            "plan_indicativo_id" => $linea['plan_indicativo_id'],
                            "linea_id" => $linea['linea_id'],
                            "nombre_linea_estrategica" => $linea['nombre_linea_estrategica'],
                            "sector" => $linea['sector'],
                            "nombre_sector" => $linea['nombre_sector'],
                            "programa" => $linea['programa'],
                            "nombre_programa" => $linea['nombre_programa'],
                            "sub_programa" => $linea['codigo_subprograma'],
                            "nombre_sub_programa" => $linea['nombre_subprograma'],
                            "producto" => $codigoProducto,
                            "nombre_producto" => $rowProducto['producto'] ?? '',
                            "indicador_producto" => $meta['indicador'],
                            "nombre_indicador_producto" => $rowIndicador['indicador_producto'] ?? '',
                            "bpin_proyecto" => $rowBancoProyectos['bpin'],
                            "nombre_proyecto" => $rowBancoProyectos['objeto'],
                            "codigo_meta" => $codigoMeta,
                            "nombre_meta" => $this->flagMeta == 1 ? $meta['nombre'] : "",
                            "codigo_fuente" => $fuente['codigo_fuente'],
                            "nombre_fuente" => $fuente['nombre_fuente'] ?? '',
                            "valor_fuente" => (float)$fuente['valor_fuente'],
                            "valor_planeacion_csf" => $valorPlanCsf,
                            "valor_planeacion_ssf" => $valorPlanSsf,
                            "medio_pago_sugerido" => $medioPagoSugerido,
                            "valor_presupuesto" => $tieneCaptura ? (float)$rowPresupuesto['valor_presupuesto'] : null,
                            "valor_csf" => $tieneCaptura ? (float)$rowPresupuesto['valor_csf'] : 0,
                            "valor_ssf" => $tieneCaptura ? (float)$rowPresupuesto['valor_ssf'] : 0,
                            "dependencia" => $rowBancoProyectos['dependencia'],
                            "estado" => $tieneCaptura ? 1 : 0,
                            "en_planeacion" => true,
                        ];

                        $arrData[] = $arrTemp;
                    }
                }
            }
        }

        // Incorporar rubros existentes en Presupuesto Inicial que ya no coinciden con la sugerencia de Planeación
        $arrDesvinculados = $this->getRubrosPresupuestoNoEnPlaneacion(
            $seenKeys,
            $sectoresList,
            $programasList,
            $productosList,
            $indicadoresList
        );

        foreach ($arrDesvinculados as $desv) {
            $arrData[] = $desv;
        }

        return $arrData;
    }

    /**
     * Obtiene los registros activos de presupuesto inicial de inversión que ya existen en
     * ccpproyectospresupuesto_presupuesto para la vigencia/filtros actuales, pero que ya no
     * figuran en la programación sugerida de Planeación (plan_banco_proyectos_det).
     */
    private function getRubrosPresupuestoNoEnPlaneacion(array $seenKeys, array $sectoresList, array $programasList, array $productosList, array $indicadoresList) {
        $params = [$this->vigencia];
        $whereExtra = "";

        if ($this->dependencia !== "") {
            $whereExtra .= " AND cab.idunidadej = ?";
            $params[] = $this->dependencia;
        }

        if ($this->seccionPresupuestal !== "") {
            $whereExtra .= " AND (
                EXISTS (
                    SELECT 1 FROM plan_banco_proyectos bp_sec
                    WHERE bp_sec.bpin = cab.codigo
                      AND bp_sec.dependencia = cab.idunidadej
                      AND bp_sec.seccion = ?
                )
                OR EXISTS (
                    SELECT 1 FROM pptoseccion_presupuestal sp_sec
                    WHERE sp_sec.id_seccion_presupuestal = cab.idunidadej
                      AND sp_sec.id_unidad_ejecutora = ?
                      AND sp_sec.estado = 'S'
                )
            )";
            $params[] = $this->seccionPresupuestal;
            $params[] = $this->seccionPresupuestal;
        }

        if (!empty($sectoresList)) {
            $placeholders = implode(",", array_fill(0, count($sectoresList), "?"));
            $whereExtra .= " AND SUBSTRING(det.indicador_producto, 1, 2) IN ($placeholders)";
            $params = array_merge($params, $sectoresList);
        }

        if (!empty($programasList)) {
            $placeholders = implode(",", array_fill(0, count($programasList), "?"));
            $whereExtra .= " AND SUBSTRING(det.indicador_producto, 1, 4) IN ($placeholders)";
            $params = array_merge($params, $programasList);
        }

        if (!empty($productosList)) {
            $placeholders = implode(",", array_fill(0, count($productosList), "?"));
            $whereExtra .= " AND SUBSTRING(det.indicador_producto, 1, 7) IN ($placeholders)";
            $params = array_merge($params, $productosList);
        }

        if (!empty($indicadoresList)) {
            $placeholders = implode(",", array_fill(0, count($indicadoresList), "?"));
            $whereExtra .= " AND det.indicador_producto IN ($placeholders)";
            $params = array_merge($params, $indicadoresList);
        }

        if ($this->pdtId > 0) {
            $whereExtra .= " AND (
                NOT EXISTS (
                    SELECT 1 FROM plan_banco_proyectos bp_any
                    WHERE bp_any.bpin = cab.codigo AND bp_any.dependencia = cab.idunidadej
                )
                OR EXISTS (
                    SELECT 1 FROM plan_banco_proyectos bp_pdt
                    WHERE bp_pdt.bpin = cab.codigo AND bp_pdt.dependencia = cab.idunidadej AND bp_pdt.pdt_id = ?
                )
            )";
            $params[] = $this->pdtId;
        }

        $metaGroupExpr = $this->flagMeta == 1 ? "COALESCE(det.metas, '')" : "''";

        $sql = "
            SELECT
                cab.id AS cod_proyecto,
                cab.idunidadej AS dependencia,
                cab.codigo AS bpin_proyecto,
                cab.nombre AS nombre_proyecto_ptto,
                det.indicador_producto,
                $metaGroupExpr AS codigo_meta,
                det.id_fuente AS codigo_fuente,
                (
                    SELECT f.nombre
                    FROM ccpet_fuentes_cuipo f
                    WHERE f.codigo_fuente = det.id_fuente
                    LIMIT 1
                ) AS nombre_fuente,
                SUM(det.valorcsf + det.valorssf) AS valor_presupuesto,
                SUM(det.valorcsf) AS valor_csf,
                SUM(det.valorssf) AS valor_ssf,
                MAX(det.vigencia_gasto) AS vigencia_gasto
            FROM
                ccpproyectospresupuesto AS cab
            INNER JOIN
                ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
            WHERE
                cab.vigencia = ?
                AND cab.estado = 'S'
                AND det.estado = 'S'
                $whereExtra
            GROUP BY
                cab.id,
                cab.idunidadej,
                cab.codigo,
                cab.nombre,
                det.indicador_producto,
                $metaGroupExpr,
                det.id_fuente
            ORDER BY
                det.indicador_producto ASC,
                cab.codigo ASC,
                det.id_fuente ASC
        ";

        $rows = $this->select_all($sql, $params);
        $resultado = [];

        foreach ($rows as $row) {
            $codigoMeta = $this->flagMeta == 1 ? trim((string)$row['codigo_meta']) : '';
            $rowKey = $this->buildRowKey(
                $row['dependencia'],
                $row['bpin_proyecto'],
                $row['indicador_producto'],
                $codigoMeta,
                $row['codigo_fuente']
            );

            if (isset($seenKeys[$rowKey])) {
                continue;
            }
            $seenKeys[$rowKey] = true;

            $indicador = (string)$row['indicador_producto'];
            $codigoSector = substr($indicador, 0, 2);
            $codigoPrograma = substr($indicador, 0, 4);
            $codigoProducto = substr($indicador, 0, 7);

            $rowSector = $this->select("SELECT nombre FROM ccpetsectores WHERE codigo = ? LIMIT 1", [$codigoSector]);
            $rowPrograma = $this->select("SELECT nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas WHERE codigo = ? LIMIT 1", [$codigoPrograma]);
            $rowProducto = $this->select("SELECT DISTINCT producto FROM ccpetproductos WHERE cod_producto = ? LIMIT 1", [$codigoProducto]);
            $rowIndicador = $this->select("SELECT DISTINCT indicador_producto FROM ccpetproductos WHERE codigo_indicador = ? LIMIT 1", [$indicador]);

            $rowBanco = $this->select(
                "SELECT objeto FROM plan_banco_proyectos WHERE bpin = ? AND dependencia = ? ORDER BY id DESC LIMIT 1",
                [$row['bpin_proyecto'], $row['dependencia']]
            );

            $rowLinea = $this->select(
                "SELECT ic.id AS plan_indicativo_id, il.linea_id, ee.nombre AS nombre_linea_estrategica
                 FROM plan_indicativo_cab ic
                 INNER JOIN plan_indicativo_det_lineas il ON il.plan_id = ic.id
                 INNER JOIN plan_eje_estrategico ee ON ee.id = il.linea_id
                 WHERE ic.pdt_id = ? AND ic.programa = ?
                 LIMIT 1",
                [$this->pdtId, $codigoPrograma]
            );

            $nombreMeta = "";
            if ($this->flagMeta == 1 && $codigoMeta !== "") {
                $rowMeta = $this->select(
                    "SELECT m.nombre
                     FROM plan_indicativo_det_metas m
                     INNER JOIN plan_indicativo_cab ic ON ic.id = m.plan_id
                     WHERE ic.pdt_id = ? AND m.codigo = ?
                     LIMIT 1",
                    [$this->pdtId, $codigoMeta]
                );
                $nombreMeta = $rowMeta['nombre'] ?? '';
            }

            $valorCsf = (float)($row['valor_csf'] ?? 0);
            $valorSsf = (float)($row['valor_ssf'] ?? 0);
            $medioPagoSugerido = ($valorSsf > 0 && $valorCsf <= 0) ? 'SSF' : 'CSF';

            $resultado[] = [
                "plan_indicativo_id" => $rowLinea['plan_indicativo_id'] ?? '',
                "linea_id" => $rowLinea['linea_id'] ?? '',
                "nombre_linea_estrategica" => $rowLinea['nombre_linea_estrategica'] ?? 'Sin línea en plan indicativo',
                "sector" => $codigoSector,
                "nombre_sector" => $rowSector['nombre'] ?? '',
                "programa" => $codigoPrograma,
                "nombre_programa" => $rowPrograma['nombre'] ?? '',
                "sub_programa" => $rowPrograma['codigo_subprograma'] ?? '',
                "nombre_sub_programa" => $rowPrograma['nombre_subprograma'] ?? '',
                "producto" => $codigoProducto,
                "nombre_producto" => $rowProducto['producto'] ?? '',
                "indicador_producto" => $indicador,
                "nombre_indicador_producto" => $rowIndicador['indicador_producto'] ?? '',
                "bpin_proyecto" => $row['bpin_proyecto'],
                "nombre_proyecto" => $rowBanco['objeto'] ?? $row['nombre_proyecto_ptto'],
                "codigo_meta" => $codigoMeta,
                "nombre_meta" => $nombreMeta,
                "codigo_fuente" => $row['codigo_fuente'],
                "nombre_fuente" => $row['nombre_fuente'] ?? '',
                "valor_fuente" => 0,
                "valor_planeacion_csf" => 0,
                "valor_planeacion_ssf" => 0,
                "medio_pago_sugerido" => $medioPagoSugerido,
                "valor_presupuesto" => (float)$row['valor_presupuesto'],
                "valor_csf" => $valorCsf,
                "valor_ssf" => $valorSsf,
                "vigencia_gasto" => $row['vigencia_gasto'] ?? '',
                "dependencia" => $row['dependencia'],
                "estado" => 1,
                "en_planeacion" => false,
            ];
        }

        return $resultado;
    }

    public function getAllValoresPresupuestales($checkIndicadorProducto, $checkMeta, $arrEstructuraPresupuestal, $vigencia) {
        if (!is_array($arrEstructuraPresupuestal)) {
            return [];
        }

        $vigenciaClean = trim((string)$vigencia);
        $usarIndicador = ($checkIndicadorProducto === "true" || $checkIndicadorProducto === true || $checkIndicadorProducto === 1 || $checkIndicadorProducto === "1");

        foreach ($arrEstructuraPresupuestal as $key => $item) {
            $indicadorBusqueda = $usarIndicador ? ($item['indicador_producto'] ?? '') : ($item['producto'] ?? '');
            $params = [
                $item['bpin_proyecto'] ?? '',
                $vigenciaClean,
                $item['codigo_fuente'] ?? '',
                $indicadorBusqueda
            ];

            $filtroDependencia = "";
            if (isset($item['dependencia']) && trim((string)$item['dependencia']) !== '') {
                $filtroDependencia = " AND cab.idunidadej = ?";
                $params[] = trim((string)$item['dependencia']);
            }

            $filtroBusquedaMeta = $this->buildMetaCondition('det', $item['codigo_meta'] ?? '', $params);

            $sqlPresupuesto = "
                SELECT
                    COUNT(*) AS total_filas,
                    SUM(det.valorcsf + det.valorssf) AS valor_presupuesto,
                    SUM(det.valorcsf) AS valor_csf,
                    SUM(det.valorssf) AS valor_ssf,
                    MAX(det.vigencia_gasto) AS vigencia_gasto
                FROM
                    ccpproyectospresupuesto AS cab
                INNER JOIN 
                    ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
                WHERE
                    cab.codigo = ?
                    AND cab.vigencia = ?
                    AND det.id_fuente = ?
                    AND det.indicador_producto = ?
                    $filtroDependencia
                    $filtroBusquedaMeta
                    AND cab.estado = 'S'
                    AND det.estado = 'S'
            ";
            $rowPresupuesto = $this->select($sqlPresupuesto, $params);
            $tieneCaptura = !empty($rowPresupuesto) && intval($rowPresupuesto['total_filas'] ?? 0) > 0;

            $arrEstructuraPresupuestal[$key]['valor_presupuesto'] = $tieneCaptura ? (float)$rowPresupuesto['valor_presupuesto'] : null;
            $arrEstructuraPresupuestal[$key]['vigencia_gasto'] = $rowPresupuesto['vigencia_gasto'] ?? '';
            $arrEstructuraPresupuestal[$key]['valor_csf'] = $tieneCaptura ? (float)$rowPresupuesto['valor_csf'] : 0;
            $arrEstructuraPresupuestal[$key]['valor_ssf'] = $tieneCaptura ? (float)$rowPresupuesto['valor_ssf'] : 0;
            $arrEstructuraPresupuestal[$key]['estado'] = $tieneCaptura ? 1 : 0;
        }

        return $arrEstructuraPresupuestal;
    }

    public function getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago, $checkMeta, $meta, $dependencia = '') {
        $medioPagoClean = strtoupper(trim((string)$medioPago)) === 'SSF' ? 'SSF' : 'CSF';
        $campoBusqueda = $medioPagoClean === 'CSF' ? 'det.valorcsf' : 'det.valorssf';

        $params = [
            trim((string)$bpin),
            trim((string)$vigencia),
            trim((string)$fuente),
            trim((string)$indicadorProducto),
            $medioPagoClean
        ];

        $filtroDependencia = "";
        if (trim((string)$dependencia) !== '') {
            $filtroDependencia = " AND cab.idunidadej = ?";
            $params[] = trim((string)$dependencia);
        }

        $filtroMeta = $this->buildMetaCondition('det', $meta, $params);

        $sql = "
            SELECT
                SUM($campoBusqueda) AS valor_presupuesto,
                MAX(det.politicas_publicas) AS politicas_publicas,
                MAX(det.vigencia_gasto) AS vigencia_gasto,
                MAX(det.detalle_sectorial) AS detalle_sectorial,
                MAX(det.sectorial_gasto) AS sectorial_gasto
            FROM
                ccpproyectospresupuesto AS cab
            INNER JOIN 
                ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
            WHERE
                cab.codigo = ?
                AND cab.vigencia = ?
                AND det.id_fuente = ?
                AND det.indicador_producto = ?
                AND det.medio_pago = ?
                $filtroDependencia
                $filtroMeta
                AND cab.estado = 'S'
                AND det.estado = 'S'
            HAVING COUNT(*) > 0
        ";
        return $this->select($sql, $params);
    }

    public function getCodProyecto($dependencia, $bpin, $vigencia) {
        $sql = "
            SELECT
                id
            FROM
                ccpproyectospresupuesto
            WHERE
                idunidadej = ?
                AND codigo = ?
                AND vigencia = ?
                AND estado = 'S'
            LIMIT 1
        ";
        $row = $this->select($sql, [trim((string)$dependencia), trim((string)$bpin), trim((string)$vigencia)]);
        return !empty($row) ? $row['id'] : null;
    }

    public function insertCabProyecto($dependencia, $bpin, $nombreProyecto, $vigencia) {
        $sql = "
            INSERT INTO ccpproyectospresupuesto (
                idunidadej,
                codigo,
                vigencia,
                nombre,
                descripcion,
                aprobado,
                estado
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ";

        $this->dependencia = trim((string)$dependencia);
        $this->bpin = trim((string)$bpin);
        $this->nombreProyecto = trim((string)$nombreProyecto);
        $this->vigencia = trim((string)$vigencia);

        return $this->insert($sql, [
            $this->dependencia,
            $this->bpin,
            $this->vigencia,
            $this->nombreProyecto,
            $this->nombreProyecto,
            "N",
            "S"
        ]);
    }

    /**
     * Verifica si un rubro de inversión ya registra movimientos presupuestales en la vigencia.
     * Retorna un arreglo de descripciones de los movimientos encontrados (vacío si no hay ejecución).
     */
    public function getMovimientosPresupuestales($vigencia, $dependencia, $bpin, $indicadorProducto, $producto, $meta, $fuente, $medioPago = '') {
        $vigenciaClean = trim((string)$vigencia);
        $depClean = trim((string)$dependencia);
        $bpinClean = trim((string)$bpin);
        $indClean = trim((string)$indicadorProducto);
        $prodClean = trim((string)$producto);
        $metaClean = $this->flagMeta == 1 ? trim((string)$meta) : '';
        $fuenteClean = trim((string)$fuente);
        $medioClean = strtoupper(trim((string)$medioPago));

        $indicadoresCheck = array_values(array_unique(array_filter([$indClean, $prodClean], function ($v) { return $v !== ''; })));
        if (empty($indicadoresCheck)) {
            $indicadoresCheck = [$indClean];
        }
        $indPlaceholders = implode(",", array_fill(0, count($indicadoresCheck), "?"));

        $buildExtra = function ($alias, $colMeta, array &$params) use ($metaClean, $medioClean) {
            $sqlExtra = "";
            if ($this->flagMeta == 1 && $metaClean !== '') {
                $sqlExtra .= " AND {$alias}.{$colMeta} = ?";
                $params[] = $metaClean;
            }
            if ($medioClean === 'CSF' || $medioClean === 'SSF') {
                $sqlExtra .= " AND {$alias}.medio_pago = ?";
                $params[] = $medioClean;
            }
            return $sqlExtra;
        };

        $movimientos = [];

        // 1. Adiciones
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM ccpet_adiciones det
             WHERE det.vigencia = ? AND det.seccion_presupuestal = ? AND det.bpim = ? AND det.fuente = ?
               AND det.programatico IN ($indPlaceholders) AND det.tipo_cuenta = 'G' $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Adiciones (" . intval($r['total']) . ")";
        }

        // 2. Reducciones
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM ccpet_reducciones det
             WHERE det.vigencia = ? AND det.seccion_presupuestal = ? AND det.bpim = ? AND det.fuente = ?
               AND det.programatico IN ($indPlaceholders) AND det.tipo_cuenta = 'G' $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Reducciones (" . intval($r['total']) . ")";
        }

        // 3. Traslados
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM ccpet_traslados det
             WHERE det.vigencia = ? AND det.seccion_presupuestal = ? AND det.bpim = ? AND det.fuente = ?
               AND det.programatico IN ($indPlaceholders) $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Traslados (" . intval($r['total']) . ")";
        }

        // 4. Disponibilidades (CDP)
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM ccpetcdp_detalle det
             INNER JOIN ccpetcdp cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
             WHERE det.vigencia = ? AND det.seccion_presupuestal = ? AND det.bpim = ? AND det.fuente = ?
               AND det.indicador_producto IN ($indPlaceholders) AND cab.tipo_mov = '201' AND det.tipo_mov = '201' $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Disponibilidades / CDP (" . intval($r['total']) . ")";
        }

        // 5. Compromisos (RP)
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM ccpetrp_detalle det
             INNER JOIN ccpetrp cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
             WHERE det.vigencia = ? AND det.seccion_presupuestal = ? AND det.bpim = ? AND det.fuente = ?
               AND det.indicador_producto IN ($indPlaceholders) AND cab.tipo_mov = '201' AND det.tipo_mov = '201' $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Compromisos / RP (" . intval($r['total']) . ")";
        }

        // 6. Órdenes de pago
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM tesoordenpago_det det
             INNER JOIN tesoordenpago cab ON cab.id_orden = det.id_orden
             WHERE det.vigencia = ? AND det.seccion_presupuestal = ? AND det.bpim = ? AND det.fuente = ?
               AND det.indicador_producto IN ($indPlaceholders) AND cab.estado NOT IN ('R', 'N') $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Órdenes de pago (" . intval($r['total']) . ")";
        }

        // 7. Egresos de nómina
        $params = array_merge([$vigenciaClean, $depClean, $bpinClean, $fuenteClean], $indicadoresCheck);
        $extra = $buildExtra('det', 'meta', $params);
        $r = $this->select(
            "SELECT COUNT(*) AS total FROM tesoegresosnomina_det det
             INNER JOIN tesoegresosnomina cab ON cab.id_egreso = det.id_egreso
             WHERE YEAR(cab.fecha) = ? AND det.seccion_presupuestal = ? AND det.bpin = ? AND det.fuente = ?
               AND det.indicador_producto IN ($indPlaceholders) AND cab.estado = 'S' $extra",
            $params
        );
        if (intval($r['total'] ?? 0) > 0) {
            $movimientos[] = "Egresos de nómina (" . intval($r['total']) . ")";
        }

        return $movimientos;
    }

    public function deletePresupuestoProyecto($codProyecto, $fuente, $indicadorProducto, $producto, $meta, $medioPago = '') {
        $codProyectoInt = intval($codProyecto);
        $fuenteClean = trim((string)$fuente);
        $indClean = trim((string)$indicadorProducto);
        $prodClean = trim((string)$producto);
        $metaClean = $this->flagMeta == 1 ? trim((string)$meta) : '';
        $medioClean = strtoupper(trim((string)$medioPago));

        $params = [$codProyectoInt, $fuenteClean];
        $filtroMedio = "";
        if ($medioClean === 'CSF' || $medioClean === 'SSF') {
            $filtroMedio = " AND medio_pago = ?";
            $params[] = $medioClean;
        }

        if ($this->flagMeta == 1) {
            $sqlDelete = "
                DELETE FROM ccpproyectospresupuesto_presupuesto
                WHERE codproyecto = ?
                AND id_fuente = ?
                $filtroMedio
                AND (
                    (indicador_producto = ? AND metas = ?)
                    OR (indicador_producto = ? AND (metas = '0' OR metas = '' OR metas IS NULL))
                    OR (indicador_producto = ? AND metas = ?)
                    OR (indicador_producto = ? AND (metas = '0' OR metas = '' OR metas IS NULL))
                )
            ";
            $params = array_merge($params, [$indClean, $metaClean, $indClean, $prodClean, $metaClean, $prodClean]);
        } else {
            $sqlDelete = "
                DELETE FROM ccpproyectospresupuesto_presupuesto
                WHERE codproyecto = ?
                AND id_fuente = ?
                $filtroMedio
                AND (indicador_producto = ? OR indicador_producto = ?)
                AND (metas = '0' OR metas = '' OR metas IS NULL)
            ";
            $params = array_merge($params, [$indClean, $prodClean]);
        }

        return $this->delete($sqlDelete, $params);
    }

    public function insertPresupuestoProyecto($arrDet) {
        $this->codProyecto = intval($arrDet['cod_proyecto']);
        $this->fuente = trim((string)$arrDet['fuente']);
        $this->medioPago = strtoupper(trim((string)$arrDet['medio_pago'])) === 'SSF' ? 'SSF' : 'CSF';
        $this->valor = (float)$arrDet['valor'];
        $this->producto = trim((string)$arrDet['producto']);
        $this->indicadorProducto = trim((string)$arrDet['indicador_producto']);
        $this->meta = $this->flagMeta == 1 ? trim((string)$arrDet['meta']) : "";
        $this->politicaPublica = trim((string)$arrDet['politica_publica']);
        $this->vigenciaGasto = trim((string)$arrDet['vigencia_gasto']);
        $this->detalleSectorial = trim((string)$arrDet['detalle_sectorial']);
        $this->gastoSectorial = trim((string)$arrDet['gasto_sectorial']);

        $this->deletePresupuestoProyecto(
            $this->codProyecto,
            $this->fuente,
            $this->indicadorProducto,
            $this->producto,
            $this->meta,
            $this->medioPago
        );

        // Si el valor es 0, se elimina el registro de ese medio de pago en lugar de dejar filas en 0
        if ($this->valor <= 0) {
            return true;
        }

        $filtroMedioPago = $this->medioPago === 'CSF' ? "valorcsf" : "valorssf";
        $checkIndicador = !empty($arrDet['check_indicador']) && $arrDet['check_indicador'] !== '0' && $arrDet['check_indicador'] !== 'false';

        $sqlInsert = "
            INSERT INTO ccpproyectospresupuesto_presupuesto (
                codproyecto,
                id_fuente,
                medio_pago,
                $filtroMedioPago,
                estado,
                indicador_producto,
                metas,
                politicas_publicas,
                vigencia_gasto,
                detalle_sectorial,
                sectorial_gasto
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )
        ";

        return $this->insert($sqlInsert, [
            $this->codProyecto,
            $this->fuente,
            $this->medioPago,
            $this->valor,
            "S",
            $checkIndicador ? $this->indicadorProducto : $this->producto,
            $this->meta,
            $this->politicaPublica,
            $this->vigenciaGasto,
            $this->detalleSectorial,
            $this->gastoSectorial
        ]);
    }

    public function existeProductoEnProyecto($codProyecto, $indicadorProducto) {
        $sql = "
            SELECT
                COUNT(*) AS total
            FROM
                ccpproyectospresupuesto_productos
            WHERE
                codproyecto = ?
                AND indicador = ?
                AND estado = 'S'
        ";
        $row = $this->select($sql, [intval($codProyecto), trim((string)$indicadorProducto)]);
        return intval($row['total'] ?? 0);
    }

    public function insertProductoEnProyecto($codProyecto, $arrProducto) {
        $sql = "
            INSERT INTO ccpproyectospresupuesto_productos (
                codproyecto,
                sector,
                programa,
                subprograma,
                producto,
                indicador,
                estado
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?
            )
        ";

        return $this->insert($sql, [
            intval($codProyecto),
            $arrProducto['sector'],
            $arrProducto['programa'],
            $arrProducto['sub_programa'],
            $arrProducto['producto'],
            $arrProducto['indicador_producto'],
            "S"
        ]);
    }

    public function getDetallePdf(string $vigencia) {
        $sql = "
            SELECT
                cab.codigo AS bpin_proyecto,
                cab.nombre AS nombre_proyecto,
                cab.idunidadej AS dependencia,
                det.id_fuente AS codigo_fuente,
                det.indicador_producto,
                det.metas AS codigo_meta,
                det.vigencia_gasto,
                SUM(det.valorcsf) AS valor_csf,
                SUM(det.valorssf) AS valor_ssf
            FROM
                ccpproyectospresupuesto AS cab
            INNER JOIN
                ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
            WHERE
                cab.vigencia = ?
                AND cab.estado = 'S'
                AND det.estado = 'S'
            GROUP BY
                cab.id,
                det.id_fuente,
                det.indicador_producto,
                det.metas,
                det.vigencia_gasto
            HAVING
                SUM(det.valorcsf) <> 0
                OR SUM(det.valorssf) <> 0
            ORDER BY
                SUBSTR(det.indicador_producto, 1, 4) ASC,
                det.metas ASC,
                cab.id ASC,
                det.id_fuente ASC,
                det.vigencia_gasto ASC
        ";
        $arrData = $this->select_all($sql, [$vigencia]);

        if (empty($arrData)) {
            return [];
        }

        $dependencias = getDependenciasExportacion($vigencia);
        $secciones = array_column(getAllSeccionesPresupuestales(), 'nombre', 'id_cc');
        $sectores = array_column($this->select_all("SELECT codigo, nombre FROM ccpetsectores"), 'nombre', 'codigo');
        $programas = array_column($this->select_all("SELECT codigo, nombre, codigo_subprograma, nombre_subprograma FROM ccpetprogramas"), null, 'codigo');
        $arrProductos = $this->select_all("SELECT cod_producto, producto, codigo_indicador, indicador_producto FROM ccpetproductos");
        $productos = array_column($arrProductos, 'producto', 'cod_producto');
        $indicadores = array_column($arrProductos, 'indicador_producto', 'codigo_indicador');
        $fuentes = array_column($this->select_all("SELECT codigo_fuente, nombre FROM ccpet_fuentes_cuipo"), 'nombre', 'codigo_fuente');

        foreach ($arrData as &$detalle) {
            $indicador = $detalle['indicador_producto'];
            $dependencia = $dependencias[$detalle['dependencia']] ?? ['nombre' => 'DEPENDENCIA SIN CONFIGURAR', 'unidad' => ''];
            $programa = $programas[substr($indicador, 0, 4)] ?? [];

            $detalle['valor_presupuesto'] = (float)$detalle['valor_csf'] + (float)$detalle['valor_ssf'];
            $detalle['codigo_meta'] = $this->flagMeta == 1 ? $detalle['codigo_meta'] : '';
            $detalle['nombre_dependencia'] = $dependencia['nombre'];
            $detalle['seccion_presupuestal'] = $dependencia['unidad'];
            $detalle['nombre_seccion'] = $secciones[$dependencia['unidad']] ?? $dependencia['nombre'];
            $detalle['sector'] = substr($indicador, 0, 2);
            $detalle['nombre_sector'] = $sectores[$detalle['sector']] ?? '';
            $detalle['programa'] = substr($indicador, 0, 4);
            $detalle['nombre_programa'] = $programa['nombre'] ?? '';
            $detalle['sub_programa'] = $programa['codigo_subprograma'] ?? '';
            $detalle['nombre_sub_programa'] = $programa['nombre_subprograma'] ?? '';
            $detalle['producto'] = substr($indicador, 0, 7);
            $detalle['nombre_producto'] = $productos[$detalle['producto']] ?? '';
            $detalle['nombre_indicador_producto'] = $indicadores[$indicador] ?? '';
            $detalle['nombre_fuente'] = $fuentes[$detalle['codigo_fuente']] ?? '';
        }
        unset($detalle);

        return $arrData;
    }

    public function getDatosPdf(string $vigencia) {

        $arrDetalle = $this->getDetallePdf($vigencia);

        if (empty($arrDetalle)) {
            return [];
        }

        $objRubro = new Rubros();
        $arrData = [];

        foreach ($arrDetalle as $detalle) {

            $valor = $detalle['valor_presupuesto'];

            $codigoSeccion = $detalle['seccion_presupuestal'];
            $codigoDependencia = $detalle['dependencia'];

            $codigoSector = $detalle['sector'];
            $codigoPrograma = $detalle['programa'];
            $codigoSubprograma = $detalle['sub_programa'];
            $codigoProducto = $detalle['producto'];
            $codigoIndicador = $detalle['indicador_producto'];

            if (!isset($arrData[$codigoSeccion])) {
                $arrData[$codigoSeccion] = [
                    'codigo' => $codigoSeccion,
                    'nombre' => $detalle['nombre_seccion'],
                    'dependencias' => []
                ];
            }

            if (!isset($arrData[$codigoSeccion]['dependencias'][$codigoDependencia])) {
                $arrData[$codigoSeccion]['dependencias'][$codigoDependencia] = [
                    'codigo' => $codigoDependencia,
                    'nombre' => $detalle['nombre_dependencia'],
                    'sectores' => []
                ];
            }

            if (!isset($arrData[$codigoSeccion]['dependencias'][$codigoDependencia]['sectores'][$codigoSector])) {
                $arrData[$codigoSeccion]['dependencias'][$codigoDependencia]['sectores'][$codigoSector] = [
                    'codigo' => $codigoSector,
                    'nombre' => $detalle['nombre_sector'],
                    'tipo' => 'sector',
                    'valor' => 0,
                    'programas' => []
                ];
            }

            $sector = &$arrData[$codigoSeccion]['dependencias'][$codigoDependencia]['sectores'][$codigoSector];
            $sector['valor'] += $valor;

            if (!isset($sector['programas'][$codigoPrograma])) {
                $sector['programas'][$codigoPrograma] = [
                    'codigo' => $codigoPrograma,
                    'nombre' => $detalle['nombre_programa'],
                    'tipo' => 'programa',
                    'valor' => 0,
                    'subprogramas' => []
                ];
            }

            $programa = &$sector['programas'][$codigoPrograma];
            $programa['valor'] += $valor;

            if (!isset($programa['subprogramas'][$codigoSubprograma])) {
                $programa['subprogramas'][$codigoSubprograma] = [
                    'codigo' => $codigoSubprograma,
                    'nombre' => $detalle['nombre_sub_programa'],
                    'tipo' => 'subprograma',
                    'valor' => 0,
                    'productos' => []
                ];
            }

            $subprograma = &$programa['subprogramas'][$codigoSubprograma];
            $subprograma['valor'] += $valor;

            if (!isset($subprograma['productos'][$codigoProducto])) {
                $subprograma['productos'][$codigoProducto] = [
                    'codigo' => $codigoProducto,
                    'nombre' => $detalle['nombre_producto'],
                    'tipo' => 'producto',
                    'valor' => 0,
                    'indicadores' => []
                ];
            }

            $producto = &$subprograma['productos'][$codigoProducto];
            $producto['valor'] += $valor;

            if (!isset($producto['indicadores'][$codigoIndicador])) {
                $producto['indicadores'][$codigoIndicador] = [
                    'codigo' => $codigoIndicador,
                    'nombre' => $detalle['nombre_indicador_producto'],
                    'tipo' => 'indicador',
                    'valor' => 0,
                    'rubros' => []
                ];
            }

            $indicador = &$producto['indicadores'][$codigoIndicador];
            $indicador['valor'] += $valor;

            $vigenciaGasto = $detalle['vigencia_gasto'] ?? '';

            foreach (['CSF' => 'valor_csf', 'SSF' => 'valor_ssf'] as $medioPago => $campoValor) {

                $valorMedioPago = (float)($detalle[$campoValor] ?? 0);

                if ($valorMedioPago == 0) {
                    continue;
                }

                $claveRubro = implode('-', [$detalle['bpin_proyecto'], $detalle['codigo_meta'], $detalle['codigo_fuente'], $vigenciaGasto, $medioPago]);

                if (!isset($indicador['rubros'][$claveRubro])) {

                    $arrRubro = [
                        'cuenta' => '',
                        'fuente' => $detalle['codigo_fuente'],
                        'dependencia' => $codigoDependencia,
                        'codigo_vigencia' => $vigenciaGasto,
                        'vigencia_gasto' => $vigenciaGasto,
                        'medio_pago' => $medioPago,
                        'bpim' => $detalle['bpin_proyecto'],
                        'indicador' => $codigoIndicador,
                        'meta' => $detalle['codigo_meta']
                    ];

                    $rubro = $objRubro->getRubro($arrRubro);

                    $indicador['rubros'][$claveRubro] = [
                        'codigo' => $rubro['codigo'] ?? '',
                        'nombre' => $rubro['nombre'] ?? '',
                        'codigo_meta' => $detalle['codigo_meta'],
                        'bpin' => $detalle['bpin_proyecto'],
                        'codigo_fuente' => $detalle['codigo_fuente'],
                        'nombre_proyecto' => $detalle['nombre_proyecto'],
                        'nombre_fuente' => $detalle['nombre_fuente'],
                        'dependencia' => $codigoDependencia,
                        'vigencia_gasto' => $vigenciaGasto,
                        'medio_pago' => $medioPago,
                        'valor' => 0
                    ];
                }

                $indicador['rubros'][$claveRubro]['valor'] += $valorMedioPago;
            }

            unset($sector, $programa, $subprograma, $producto, $indicador);
        }

        foreach ($arrData as &$seccion) {

            $seccion['dependencias'] = array_values($seccion['dependencias']);

            foreach ($seccion['dependencias'] as &$dependencia) {
                ksort($dependencia['sectores'], SORT_NUMERIC);
                $dependencia['sectores'] = array_values($dependencia['sectores']);

                foreach ($dependencia['sectores'] as &$sector) {

                    $sector['programas'] = array_values($sector['programas']);

                    foreach ($sector['programas'] as &$programa) {

                        $programa['subprogramas'] = array_values($programa['subprogramas']);

                        foreach ($programa['subprogramas'] as &$subprograma) {

                            $subprograma['productos'] = array_values($subprograma['productos']);

                            foreach ($subprograma['productos'] as &$producto) {

                                $producto['indicadores'] = array_values($producto['indicadores']);

                                foreach ($producto['indicadores'] as &$indicador) {
                                    $indicador['rubros'] = array_values($indicador['rubros']);
                                }

                                unset($indicador);
                            }

                            unset($producto);
                        }

                        unset($subprograma);
                    }

                    unset($programa);
                }

                unset($sector);
            }

            unset($dependencia);
        }

        unset($seccion);

        return array_values($arrData);
    }

}