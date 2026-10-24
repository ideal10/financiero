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
        $row = $this->select_all($sql);
        return $row;
    }

    public function getEstructuraPresupuestalPoai($pdtId, $vigencia, $seccionPresupuestal, $dependencia, $sectores = [], $programas = [], $productos = [], $indicadores = []) {

        $arrData = [];

        $filtroSeccion = "";
        $filtroDependencia = "";
        $filtroSector = "";
        $filtroPrograma = "";

        $this->pdtId = $pdtId;
        $this->vigencia = $vigencia;
        $this->seccionPresupuestal = $seccionPresupuestal;
        $this->dependencia = $dependencia;


        if ($this->seccionPresupuestal != "") {
            $filtroSeccion = " AND banco_proyecto.seccion = '$this->seccionPresupuestal'";
        }

  
        if ($this->dependencia != "") {
            $filtroDependencia = " AND banco_proyecto.dependencia = '$this->dependencia'";
        }


        if (!empty($sectores)) {
            $valores = array_map(function($valor) {
                return "'" . addslashes($valor) . "'";
            }, $sectores);

            $filtroSector = " AND indicativo_cab.sector IN (" . implode(",", $valores) . ")";
        }


        if (!empty($programas)) {
            $valores = array_map(function($valor) {
                return "'" . addslashes($valor) . "'";
            }, $programas);

            $filtroPrograma = " AND indicativo_cab.programa IN (" . implode(",", $valores) . ")";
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
                indicativo_cab.pdt_id = $this->pdtId
                $filtroSector
                $filtroPrograma
            ORDER BY
                indicativo_lineas.linea_id ASC,
                indicativo_cab.sector ASC,
                indicativo_cab.programa ASC
        ";

        $rowLineas = $this->select_all($sqlLineas);

        foreach ($rowLineas as $key => $linea) {

            if ($this->flagMeta == 1) {
                $sqlMetas = "
                    SELECT
                        codigo,
                        nombre,
                        indicador
                    FROM
                        plan_indicativo_det_metas
                    WHERE
                        plan_id = '$linea[plan_indicativo_id]'
                    ORDER BY
                        codigo ASC
                ";
            } else {
                $sqlMetas = "
                    SELECT DISTINCT
                        '' AS codigo,
                        '' AS nombre,
                        indicador
                    FROM (
                        SELECT codigo AS indicador
                        FROM plan_indicativo_det_indicadores
                        WHERE plan_id = '$linea[plan_indicativo_id]'
                        UNION
                        SELECT indicador
                        FROM plan_indicativo_det_metas
                        WHERE plan_id = '$linea[plan_indicativo_id]'
                    ) AS indicadores_plan
                    WHERE
                        indicador IS NOT NULL
                        AND indicador != ''
                    ORDER BY
                        indicador ASC
                ";
            }

            $rowMetas = $this->select_all($sqlMetas);

            foreach ($rowMetas as $key => $meta) {

                $codigoProducto = substr($meta['indicador'], 0, 7);

             
                if (!empty($productos) && !in_array((string)$codigoProducto, array_map('strval', $productos), true)) {
                    continue;
                }


                if (!empty($indicadores) && !in_array((string)$meta['indicador'], array_map('strval', $indicadores), true)) {
                    continue;
                }

                $sqlProducto = "
                    SELECT DISTINCT
                        producto
                    FROM
                        ccpetproductos
                    WHERE
                        cod_producto = '$codigoProducto'
                ";

                $rowProducto = $this->select($sqlProducto);

                $sqlIndicador = "
                    SELECT DISTINCT
                        indicador_producto
                    FROM
                        ccpetproductos
                    WHERE
                        codigo_indicador = '$meta[indicador]'
                ";

                $rowIndicador = $this->select($sqlIndicador);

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
                        banco_proyecto.programa = '$linea[programa]'
                        AND banco_proyecto.estado = 'S'
                        AND inscripcion.estado = 'S'
                        $filtroSeccion
                        $filtroDependencia
                ";

                $arrBancoProyectos = $this->select_all($sqlBancoProyectos);

                foreach ($arrBancoProyectos as $rowBancoProyectos) {

                    if ($rowBancoProyectos != false) {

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
                                    bpd.valor AS valor_fuente
                                FROM
                                    plan_banco_proyectos_det AS bpd
                                WHERE
                                    bpd.banco_proyecto_id = $rowBancoProyectos[id]
                                    AND bpd.vigencia = '$this->vigencia'
                                    AND bpd.indicador = '$meta[indicador]'
                                    AND bpd.meta = '$meta[codigo]'
                                ORDER BY
                                    bpd.fuente ASC
                            ";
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
                                    SUM(bpd.valor) AS valor_fuente
                                FROM
                                    plan_banco_proyectos_det AS bpd
                                WHERE
                                    bpd.banco_proyecto_id = $rowBancoProyectos[id]
                                    AND bpd.vigencia = '$this->vigencia'
                                    AND bpd.indicador = '$meta[indicador]'
                                GROUP BY
                                    bpd.fuente
                                ORDER BY
                                    bpd.fuente ASC
                            ";
                        }

                        $rowFuentes = $this->select_all($sqlFuentes);

                        foreach ($rowFuentes as $fuente) {

                            $filtroMetaPresupuesto = $this->flagMeta == 1
                                ? " AND det.metas = '$meta[codigo]'"
                                : " AND (det.metas = '0' OR det.metas = '' OR det.metas IS NULL)";

                            $sqlPresupuesto = "
                                SELECT
                                    SUM(valorcsf + valorssf) AS valor_presupuesto
                                FROM
                                    ccpproyectospresupuesto AS cab
                                INNER JOIN
                                    ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
                                WHERE
                                    cab.codigo = '$rowBancoProyectos[bpin]'
                                    AND cab.vigencia = '$this->vigencia'
                                    AND det.id_fuente = '$fuente[codigo_fuente]'
                                    AND det.indicador_producto = '$meta[indicador]'
                                    $filtroMetaPresupuesto
                                    AND cab.estado = 'S'
                            ";

                            $rowPresupuesto = $this->select($sqlPresupuesto);

                            $estado = 0;

                            if (is_numeric($rowPresupuesto['valor_presupuesto'])) {
                                $estado = 1;
                            }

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
                                "codigo_meta" => $this->flagMeta == 1 ? $meta['codigo'] : "",
                                "nombre_meta" => $this->flagMeta == 1 ? $meta['nombre'] : "",
                                "codigo_fuente" => $fuente['codigo_fuente'],
                                "nombre_fuente" => $fuente['nombre_fuente'],
                                "valor_fuente" => $fuente['valor_fuente'],
                                "valor_presupuesto" => $rowPresupuesto['valor_presupuesto'],
                                "dependencia" => $rowBancoProyectos['dependencia'],
                                "estado" => $estado,
                            ];

                            array_push($arrData, $arrTemp);
                        }
                    }
                }
            }
        }

        return $arrData;
    }

    public function getAllValoresPresupuestales($checkIndicadorProducto, $checkMeta, $arrEstructuraPresupuestal, $vigencia) {
        if (!is_array($arrEstructuraPresupuestal)) {
            return [];
        }

        $filtroBusquedaIndicador = $filtroBusquedaMeta = "";
        
        foreach ($arrEstructuraPresupuestal as $key => $item) {
            $filtroBusquedaIndicador = $checkIndicadorProducto == "true" ? " AND det.indicador_producto = '$item[indicador_producto]'" : " AND det.indicador_producto = '$item[producto]'";

            $filtroBusquedaMeta = $this->flagMeta == 1
                ? " AND det.metas = '$item[codigo_meta]'"
                : " AND (det.metas = '0' OR det.metas = '' OR det.metas IS NULL)";

            $sqlPresupuesto = "
                SELECT
                    SUM(valorcsf + valorssf) AS valor_presupuesto,
                    SUM(valorcsf) AS valor_csf,
                    SUM(valorssf) AS valor_ssf,
                    MAX(det.vigencia_gasto) AS vigencia_gasto
                FROM
                    ccpproyectospresupuesto AS cab
                INNER JOIN 
                    ccpproyectospresupuesto_presupuesto AS det ON cab.id = det.codproyecto
                WHERE
                    cab.codigo = '$item[bpin_proyecto]'
                    AND cab.vigencia = '$vigencia'
                    AND det.id_fuente = '$item[codigo_fuente]'
                    $filtroBusquedaIndicador
                    $filtroBusquedaMeta
                    AND cab.estado = 'S'
            ";
            $rowPresupuesto = $this->select($sqlPresupuesto);

            $arrEstructuraPresupuestal[$key]['valor_presupuesto'] = $rowPresupuesto['valor_presupuesto'];
            $arrEstructuraPresupuestal[$key]['vigencia_gasto'] = $rowPresupuesto['vigencia_gasto'];
            $arrEstructuraPresupuestal[$key]['valor_csf'] = $rowPresupuesto['valor_csf'];
            $arrEstructuraPresupuestal[$key]['valor_ssf'] = $rowPresupuesto['valor_ssf'];
            $arrEstructuraPresupuestal[$key]['estado'] = is_numeric($rowPresupuesto['valor_presupuesto']) ? 1 : 0;
        }

        return $arrEstructuraPresupuestal;
    }

    public function getValorPresupuestoInversion($bpin, $vigencia, $fuente, $indicadorProducto, $medioPago, $checkMeta, $meta) {
        $campoBusqueda = $medioPago == 'CSF' ? 'det.valorcsf' : 'det.valorssf';

        $filtroMeta = $this->flagMeta == 1
            ? " AND det.metas = '$meta'"
            : " AND (det.metas = '0' OR det.metas = '' OR det.metas IS NULL)";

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
                cab.codigo = '$bpin'
                AND cab.vigencia = '$vigencia'
                AND det.id_fuente = '$fuente'
                AND det.indicador_producto = '$indicadorProducto'
                AND det.medio_pago = '$medioPago'
                $filtroMeta
                AND cab.estado = 'S'
            HAVING COUNT(*) > 0
        ";
        $row = $this->select($sql);
        return $row;
    }

    public function getCodProyecto($dependencia, $bpin, $vigencia) {
        $sql = "
            SELECT
                id
            FROM
                ccpproyectospresupuesto
            WHERE
                idunidadej = '$dependencia'
                AND codigo = '$bpin'
                AND vigencia = '$vigencia'
                AND estado = 'S'
        ";
        $row = $this->select($sql);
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

        $this->dependencia = $dependencia;
        $this->bpin = $bpin;
        $this->nombreProyecto = $nombreProyecto;
        $this->vigencia = $vigencia;

        $requestId = $this->insert($sql, [
            $this->dependencia,
            $this->bpin,
            $this->vigencia,
            $this->nombreProyecto,
            $this->nombreProyecto,
            "N",
            "S"
        ]);

        return $requestId;
    }

    public function insertPresupuestoProyecto ($arrDet) {
        $this->codProyecto = $arrDet['cod_proyecto'];
        $this->fuente = $arrDet['fuente'];
        $this->medioPago = $arrDet['medio_pago'];
        $this->valor = $arrDet['valor'];
        $this->producto = $arrDet['producto'];
        $this->indicadorProducto = $arrDet['indicador_producto'];
        $this->meta = $this->flagMeta == 1 ? $arrDet['meta'] : "";
        $this->politicaPublica = $arrDet['politica_publica'];
        $this->vigenciaGasto = $arrDet['vigencia_gasto'];
        $this->detalleSectorial = $arrDet['detalle_sectorial'];
        $this->gastoSectorial = $arrDet['gasto_sectorial'];

        $filtroMedioPago = $this->medioPago == 'CSF' ? "valorcsf" : "valorssf";

        if ($this->flagMeta == 1) {
            $sqlDelete = "
                DELETE FROM ccpproyectospresupuesto_presupuesto 
                WHERE codproyecto = $this->codProyecto 
                AND id_fuente = '$this->fuente' 
                AND medio_pago = '$this->medioPago'
                AND (
                    (indicador_producto = '$this->indicadorProducto' AND metas = '$this->meta')
                    OR (indicador_producto = '$this->indicadorProducto' AND (metas = '0' OR metas = '' OR metas IS NULL))
                    OR (indicador_producto = '$this->producto' AND metas = '$this->meta')
                    OR (indicador_producto = '$this->producto' AND (metas = '0' OR metas = '' OR metas IS NULL))
                )
            ";
        } else {
            $sqlDelete = "
                DELETE FROM ccpproyectospresupuesto_presupuesto 
                WHERE codproyecto = $this->codProyecto 
                AND id_fuente = '$this->fuente' 
                AND medio_pago = '$this->medioPago'
                AND (
                    indicador_producto = '$this->indicadorProducto'
                    OR indicador_producto = '$this->producto'
                )
                AND (metas = '0' OR metas = '' OR metas IS NULL)
            ";
        }
        $this->delete($sqlDelete);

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

        $requestInsert = $this->insert($sqlInsert, [
            $this->codProyecto,
            $this->fuente,
            $this->medioPago,
            $this->valor,
            "S",
            $arrDet['check_indicador']  ? $this->indicadorProducto : $this->producto,
            $this->meta,
            $this->politicaPublica,
            $this->vigenciaGasto,
            $this->detalleSectorial,
            $this->gastoSectorial
        ]);

        return $requestInsert;
    }

    public function existeProductoEnProyecto($codProyecto, $indicadorProducto) {
        $sql = "
            SELECT
                COUNT(*) AS total
            FROM
                ccpproyectospresupuesto_productos
            WHERE
                codproyecto = $codProyecto
                AND indicador = $indicadorProducto
                AND estado = 'S'
        ";
        $row = $this->select($sql);
        return $row['total'];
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

        $request = $this->insert($sql, [
            $codProyecto,
            $arrProducto['sector'],
            $arrProducto['programa'],
            $arrProducto['sub_programa'],
            $arrProducto['producto'],
            $arrProducto['indicador_producto'],
            "S"
        ]);

        return $request;
    }

    
    public function getDetallePdf($pdtId, $vigencia, $seccionPresupuestal = '') {
        $arrSecciones = getAllSeccionesPresupuestales();
        $arrData = [];

        foreach ($arrSecciones as $seccion) {

            $codigoSeccion = $seccion['id_cc'];

            if ($seccionPresupuestal != '' && (string)$codigoSeccion != (string)$seccionPresupuestal) {
                continue;
            }

            $arrDetalle = $this->getEstructuraPresupuestalPoai( $pdtId, $vigencia, $codigoSeccion,'',[], [],  [], []);

            $arrDetalle = $this->getAllValoresPresupuestales("true", $this->flagMeta == 1 ? "true" : "false", $arrDetalle, $vigencia);

            foreach ($arrDetalle as $detalle) {

                $valor = (float)($detalle['valor_presupuesto'] ?? 0);

                if ($valor == 0) {
                    continue;
                }

                $detalle['seccion_presupuestal'] = $codigoSeccion;
                $detalle['nombre_seccion'] = $seccion['nombre'];

                $arrData[] = $detalle;
            }
        }

        return $arrData;
    }
    
    public function getDatosPdf($pdtId, $vigencia, $secciones = []) {

        $arrDetalle = $this->getDetallePdf($pdtId, $vigencia, $secciones);

        $objRubro = new Rubros();
        $arrData = [];

        
        $arrDependencias = getAllDependencias();
        $dependencias = [];

        foreach ($arrDependencias as $dependencia) {
            $dependencias[(string)$dependencia['id']] = $dependencia;
            $dependencias[(string)$dependencia['codigo']] = $dependencia;
        }

        foreach ($arrDetalle as $detalle) {

            $valor = (float)$detalle['valor_presupuesto'];

            $codigoSeccion = $detalle['seccion_presupuestal'];
            $codigoDependencia = $detalle['dependencia'];

            $codigoSector = $detalle['sector'];
            $codigoPrograma = $detalle['programa'];
            $codigoSubprograma = $detalle['sub_programa'];
            $codigoProducto = $detalle['producto'];
            $codigoIndicador = $detalle['indicador_producto'];

            
            $datosDependencia = $dependencias[(string)$codigoDependencia] ?? [];

            $codigoDependenciaMostrar = $datosDependencia['codigo'] ?? $codigoDependencia;
            $nombreDependencia = $datosDependencia['nombre'] ?? $codigoDependencia;

            if (!isset($arrData[$codigoSeccion])) {
                $arrData[$codigoSeccion] = [
                    'codigo' => $codigoSeccion,
                    'nombre' => $detalle['nombre_seccion'],
                    'dependencias' => []
                ];
            }

            if (!isset($arrData[$codigoSeccion]['dependencias'][$codigoDependencia])) {
                $arrData[$codigoSeccion]['dependencias'][$codigoDependencia] = [
                    'codigo' => $codigoDependenciaMostrar,
                    'nombre' => $nombreDependencia,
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

                $claveRubro = $this->flagMeta == 1
                    ? $detalle['bpin_proyecto'] . '-' . $detalle['codigo_meta'] . '-' . $detalle['codigo_fuente'] . '-' . $medioPago
                    : $detalle['bpin_proyecto'] . '-' . $detalle['codigo_fuente'] . '-' . $medioPago;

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
                        'meta' => $this->flagMeta == 1 ? $detalle['codigo_meta'] : ''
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