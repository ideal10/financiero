<?php

class SeguimientoPdtModel extends Mysql {
    function __construct(){
        parent::__construct();
    }

    public function selectPDTs() {
        $sql = " SELECT
        id,
        nombre_pdt as nombre,
        YEAR(fecha_inicio) AS vigencia_inicial
        FROM plan_pdt
        WHERE estado = 'S'
        ORDER BY id ";
        $request = $this->select_all($sql);
        return $request;
    }

    public function selectLineas($id) {
        $sql = "SELECT id, nombre FROM plan_eje_estrategico WHERE pdt_id = ? ORDER BY id ASC";
        $request = $this->select_all($sql,[$id]);
        return $request;
    }

    public function selectDatos($filtros=[]){
        $pdt = intval($filtros['pdt']);
        $vigencia = intval($filtros['vigencia']);

        

        $sql = "SELECT 
        cab.id,
        cab.bpin,
        cab.sector,
        cab.objeto,
        cab.programa,
        cab.subprograma,  
        pdt.nombre_pdt as nombre_plan,
        pro.nombre as nombre_programa,
        pro.nombre_subprograma,
        se.nombre as nombre_sector,
        cab.estado,
        cab.pdt_id as plan,
        cab.estado_proyecto,
        cab.dependencia,
        cab.seccion,
        cab.inscrito,
        det.indicador,
        det.meta,
        DATE_FORMAT(cab.fecha_registro,'%d/%m/%Y') as fecha_registro,
        DATE_FORMAT(cab.fecha_registro,'%Y') as vigencia,
        DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') as fecha_actualizacion,
        CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo,
        pg.vigencia_inicial
        FROM plan_banco_proyectos_det det
        INNER JOIN  plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
        INNER JOIN plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
        INNER JOIN ccpetprogramas pro ON cab.programa = pro.codigo
        INNER JOIN ccpetsectores se ON cab.sector = se.codigo
        WHERE cab.inscrito = 1 AND pdt.id = $pdt
        GROUP BY det.meta,det.indicador,cab.programa,cab.sector,cab.bpin
        ORDER BY cab.id DESC";

        $request = $this->select_all($sql);
        foreach ($request as &$pro) {
            $strMeta = $pro['meta'] != "" && $pro['meta'] != 0 ? $pro['meta'] : "";
            $strIndicador = $pro['indicador'];
            $arrIndicador = explode(".",formatCodigo($strIndicador,[2,2,3,2]));
            $strSector = $arrIndicador[0];
            $strPrograma = $arrIndicador[0].$arrIndicador[1];
            $strProducto = $arrIndicador[0].$arrIndicador[1].$arrIndicador[2];

            $pro['programa_format'] = formatCodigo($pro['programa'],[2,2]);
            $pro['producto_format'] = formatCodigo($strProducto,[2,2,3]);
            $pro['indicador_format'] = formatCodigo($strIndicador,[2,2,3,2]);
            $pro['nombre_producto'] = getPaginacionProductos(1,1,$strPrograma,$strProducto)['data'][0]['nombre'];
            $pro['nombre_indicador'] = getPaginacionIndicadores(1,1,$strProducto,$pro['indicador'])['data'][0]['nombre'];
            $pro['meta'] = $this->getMeta([
                "bpin"=>$pro['id'],
                "meta"=>$strMeta,
                "indicador"=>$strIndicador,
                "vigencia"=>$vigencia,
            ]);
        }
        return $request;
    }

    private function getMeta($data){
            $con = new Mysql();
            $indicador = $data['indicador'];
            $meta = $data['meta'];
            $bpin = $data['bpin'];
            $vigencia = $data['vigencia'];

            $sql = "SELECT det.*
            FROM plan_inscripcion_proyectos cab
            INNER JOIN plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
            INNER JOIN plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
            INNER JOIN plan_indicativo_det_metas det ON ind.id = det.plan_id
            WHERE (pro.bpin = '$bpin' OR pro.id = $bpin) AND det.indicador = '$indicador'
            AND det.codigo = '$meta'";
            
            $request = $con->select($sql);
            
            $cuatrenio = json_decode($request['cuatrenio'],true);
            $arrCuatrenio = [];
            $arrCuatrenioEjecucion = [];
            $periodos = [];
            foreach ($cuatrenio as $c) {
                $cantidad = $c['cantidad'];
                $periodo = $c['periodo'];
                if($vigencia == "" || $vigencia == $periodo || $vigencia-1 == $periodo){
                    $sql = "SELECT COALESCE(sum(cantidad),0) as cantidad 
                    FROM plan_certificado_metas 
                    WHERE codigo = '$meta' 
                    AND banco_proyecto_id = $bpin 
                    AND indicador = '$indicador'
                    AND periodo = $periodo";
    
                    $ejecucion = $this->select($sql)['cantidad'];
                    $porcentaje = ($ejecucion > 0 ? $ejecucion/$cantidad : 0);
                    $porcentaje = round($porcentaje,2)*100;
                    $c['porcentaje'] = $porcentaje;
                    $c['ejecucion'] = $ejecucion;
                    $arrCuatrenioEjecucion[] = $c;
                    $periodos[] = $periodo;
                }
                $arrCuatrenio[] = $c;

            }

            $request['cuatrenio'] = $arrCuatrenio;
            $request['cuatrenio_ejecucion'] = $arrCuatrenioEjecucion;
            $request['periodos'] = $periodos;
            return $request;
        }

    public function getDataInforme($pdtId) {
        $this->pdtId = $pdtId;

        $sqlLineas = "
            SELECT
                indicativo_cab.id AS plan_indicativo_id,
                indicativo_lineas.linea_id,
                eje_estrategico.nombre AS nombre_linea_estrategica,
                indicativo_cab.sector,
                sectores.nombre AS nombre_sector,
                indicativo_cab.programa,
                programas.nombre AS nombre_programa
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
            ORDER BY
                indicativo_lineas.linea_id ASC, indicativo_cab.sector ASC, indicativo_cab.programa ASC            
        ";
        $rowLineas = $this->select_all($sqlLineas);
        $arrData = [];

        foreach ($rowLineas as $key => $linea) {
            $sqlMetas = "
                SELECT
                    codigo,
                    nombre,
                    cantidad,
                    unidad,
                    indicador,
                    tipo_linea,
                    linea_base
                FROM
                    plan_indicativo_det_metas
                WHERE
                    plan_id = '$linea[plan_indicativo_id]'
                ORDER BY
                    codigo ASC
            ";
            $rowMetas = $this->select_all($sqlMetas);
            foreach ($rowMetas as $key => $meta) {
                $codigoProducto = substr($meta['indicador'], 0, 7);

                $sqlProducto = "
                    SELECT DISTINCT
                        producto
                    FROM
                        ccpetproductos
                    WHERE
                        cod_producto = $codigoProducto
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
                        bpin,
                        objeto
                    FROM
                        plan_banco_proyectos
                    WHERE
                        programa = '$linea[programa]'
                        AND estado = 'S'
                ";
                $rowBancoProyectos = $this->select($sqlBancoProyectos);

                $bpinProyecto = $rowBancoProyectos['bpin'] != '' ? $rowBancoProyectos['bpin'] : "";
                $nombreProyecto = $rowBancoProyectos['objeto'] != '' ? $rowBancoProyectos['objeto'] : "";

                $arrTemp = [
                    "plan_indicativo_id" => $linea['plan_indicativo_id'],
                    "linea_id" => $linea['linea_id'],
                    "nombre_linea_estrategica" => $linea['nombre_linea_estrategica'],
                    "sector" => $linea['sector'],
                    "nombre_sector" => $linea['nombre_sector'],
                    "programa" => $linea['programa'],
                    "nombre_programa" => $linea['nombre_programa'],
                    "codigo_meta" => $meta['codigo'],
                    "nombre_meta" => $meta['nombre'],
                    "bpin_proyecto" => $bpinProyecto,
                    "nombre_proyecto" => $nombreProyecto,
                    "nombre_producto" => $rowProducto['producto'],
                    "indicador_producto" => $meta['indicador'],
                    "nombre_indicador_producto" => $rowIndicador['indicador_producto'],
                    "unidad_medida" => $meta['unidad'],
                    "linea_base" => $meta['linea_base'],
                    "meta" => $meta['cantidad'],
                ];

                array_push($arrData, $arrTemp);
            }
        }

        return $arrData;
    }
}