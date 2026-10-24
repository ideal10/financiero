<?php

class SeguimientoPdtModel extends Mysql {
    public function __construct(){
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
        $sectores = $filtros['sectores'];
        $programas = $filtros['programas'];
        $productos = $filtros['productos'];
        $indicadores = $filtros['indicadores'];
        $metas = $filtros['metas'];

        if(!empty($sectores)){
            $datos = implode(",",$sectores);
            $sectores = " AND SUBSTRING(det.indicador, 1, 2) IN ($datos)";
        }else {$sectores ="";}

        if(!empty($programas)){
            $datos = implode(",",$programas);
            $programas = " AND SUBSTRING(det.indicador, 1, 4) IN ($datos)";
        }else {$programas ="";}

        if(!empty($productos)){
            $datos = implode(",",$productos);
            $productos = " AND SUBSTRING(det.indicador, 1, 7) IN ($datos)";
        }else {$productos ="";}

        if(!empty($indicadores)){
            $datos = implode(",",$indicadores);
            $indicadores = " AND det.indicador IN ($datos)";
        }else {$indicadores ="";}

        if(!empty($metas)){
            $datos = implode(",",$metas);
            $metas = " AND det.meta IN ($datos)";
        }else {$metas ="";}
        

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
            det.vigencia,
            DATE_FORMAT(cab.fecha_actualizacion,'%d/%m/%Y') as fecha_actualizacion,
            CONCAT(pg.vigencia_inicial, ' - ', pg.vigencia_final) AS periodo,
            pg.vigencia_inicial
        FROM 
            plan_banco_proyectos_det det
        INNER JOIN  
            plan_banco_proyectos cab ON cab.id = det.banco_proyecto_id
        INNER JOIN 
            plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN 
            para_periodos_gobierno AS pg ON pdt.periodo_gobierno_id = pg.id 
        INNER JOIN 
            ccpetprogramas pro ON cab.programa = pro.codigo
        INNER JOIN 
            ccpetsectores se ON cab.sector = se.codigo
        WHERE 
            cab.inscrito = 1 AND 
            pdt.id = $pdt $sectores $programas $productos $indicadores $metas
        GROUP BY 
            det.meta,
            det.indicador,
            cab.programa,
            cab.sector,
            cab.bpin
        ORDER BY 
            cab.id DESC";

        $request = $this->select_all($sql);
        foreach ($request as &$pro) {
            $strMeta = $pro['meta'] != "" && $pro['meta'] != 0 ? $pro['meta'] : "";
            $strIndicador = $pro['indicador'];
            $arrIndicador = explode(".",formatCodigo($strIndicador,[2,2,3,2]));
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
        $indicador = $data['indicador'];
        $meta = $data['meta'];
        $bpin = $data['bpin'];
        $vigencia = $data['vigencia'];

        $sql = "SELECT 
            det.*,
            COALESCE(sum(prodet.valor),0) as valor,
            pro.bpin
        FROM 
            
            plan_inscripcion_proyectos cab
        INNER JOIN 
            plan_banco_proyectos pro ON pro.id = cab.banco_proyecto_id
        INNER JOIN 
            plan_banco_proyectos_det prodet ON prodet.banco_proyecto_id = pro.id
        INNER JOIN 
            plan_indicativo_cab ind ON ind.pdt_id = pro.pdt_id
        INNER JOIN 
            plan_indicativo_det_metas det ON ind.id = det.plan_id
        WHERE 
            (pro.bpin = '$bpin' OR pro.id = $bpin) AND 
            det.indicador = '$indicador' AND 
            det.codigo = '$meta'";
        
        $request = $this->select($sql);
        $codigoBpin = $request['bpin'];
        $cuatrenio = json_decode($request['cuatrenio'],true);
        $arrCuatrenio = [];
        $arrCuatrenioEjecucion = [];
        $periodos = [];

        foreach ($cuatrenio as $c) {
            $cantidad = $c['cantidad'];
            $periodo = $c['periodo'];

            $sql = "SELECT 
                COALESCE(sum(det.valor),0) as valor
            FROM 
                plan_inscripcion_proyectos cab
            INNER JOIN 
                plan_banco_proyectos_det det ON det.banco_proyecto_id = cab.banco_proyecto_id
            WHERE 
                cab.banco_proyecto_id = $bpin AND 
                det.indicador = '$indicador' AND 
                det.meta = '$meta' AND 
                det.vigencia = $periodo";
            $valor = $this->select($sql)['valor'];
            $c['valor'] = formatNum($valor,2);

            if($vigencia == "" || $vigencia == $periodo || $vigencia-1 == $periodo){
                $sql = "SELECT 
                    COALESCE(sum(cantidad),0) as cantidad 
                FROM 
                    plan_certificado_metas 
                WHERE 
                    codigo = '$meta'  AND 
                    banco_proyecto_id = $bpin  AND 
                    indicador = '$indicador' AND 
                    periodo = $periodo";

                $estadoRubro = $this->calcularEstadoRubro([
                    "bpin"=>$codigoBpin,
                    "indicador"=>$indicador,
                    "meta"=>$meta,
                    "periodo"=>$periodo,
                    "valor"=>$valor,
                    "msg"=>true
                ]);

                $ejecucion = $this->select($sql)['cantidad'];
                $porcentaje = ($ejecucion > 0 ? $ejecucion/$cantidad : 0);
                $porcentaje = number_format($porcentaje*100,2);

                $c['msg'] = $this->getMensaje($porcentaje);
                $c['porcentaje'] = $porcentaje;
                $c['ejecucion'] = $ejecucion;
                $c['estado_rubro'] = $estadoRubro;

                $arrCuatrenioEjecucion[] = $c;
                $periodos[] = $periodo;
            }
            $arrCuatrenio[] = $c;
        }

        $request['valor'] = formatNum($request['valor'],2);
        $request['cuatrenio'] = $arrCuatrenio;
        $request['cuatrenio_ejecucion'] = $arrCuatrenioEjecucion;
        $request['periodos'] = $periodos;
        return $request;
    }

    private function getMensaje($porcentaje){
        $msg = "No se ejecutó";

        if($porcentaje < 100 && $porcentaje > 0){
            $msg = "Lo ejecutado está por debajo de lo programado";
        }else if($porcentaje == 100){
            $msg = "Se ejecutó al 100% lo programado";
        }else if($porcentaje > 100){
            $msg = "Se ejecutó más de lo programado";
        }
        
        return $msg;
    }
    
    public function selectDefinitivo($data){
        $inicial = (float)$data['valor'];
        $bpin = $data['bpin'];
        $indicador = $data['indicador'];
        $meta = $data['meta'];
        $periodo = $data['periodo'];
        $fuente = $data['fuente'] ?? "";
        $filtroMeta = $meta !== "" ? "AND meta = '$meta'" : "";

        $sql_adicion = "SELECT COALESCE(SUM(valor),0) AS valot_total_adicion 
        FROM plan_adiciones 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        $filtroMeta";

        $data_adicion = $this->select($sql_adicion);
        $adicion = (float)$data_adicion["valot_total_adicion"];

        $sql_reduccion = "SELECT COALESCE(SUM(valor),0) AS valor_total_reduccion 
        FROM plan_reducciones 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        $filtroMeta";

        $data_reduccion = $this->select($sql_reduccion);
        $reduccion = (float)$data_reduccion["valor_total_reduccion"];

        $sql_credito = "SELECT COALESCE(SUM(valor),0) AS valor_total_credito 
        FROM plan_traslados 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        AND tipo = 'C' $filtroMeta";

        $data_credito = $this->select($sql_credito);
        $credito = (float)$data_credito["valor_total_credito"];

        $sql_contracredito = "SELECT COALESCE(SUM(valor),0) AS valor_total_contracredito 
        FROM plan_traslados 
        WHERE fuente LIKE '$fuente%' 
        AND vigencia LIKE '$periodo%' 
        AND programatico LIKE '$indicador%' 
        AND bpim LIKE '$bpin%' 
        AND tipo = 'R' 
        $filtroMeta";
        
        $data_contracredito = $this->select($sql_contracredito);
        $contracredito = (float)$data_contracredito["valor_total_contracredito"];

        $definitivo = $inicial + ($adicion - $reduccion) + ($credito - $contracredito);
        return $definitivo;
    }

    public function calcularEstadoRubro($data){
        $valor = $this->selectDefinitivo($data);

        $compromisos = $this->selectCompromisos($data);
        
        $nomina = $this->selectNominaNueva($data);
        $orden = $this->selectOrdenPago($data);
        
        $obligaciones = $nomina+$orden;

        $egresoOrden = $this->selectNominaNueva($data);
        $egresoNomina = $this->selectOrdenPago($data);
        
        $pagos = $egresoOrden+$egresoNomina;
        $porcentaje = $valor > 0 ? $obligaciones/$valor : 0;
        $porcentaje = $porcentaje*100;
        
        return [
            "compromisos"=>$compromisos,
            "obligaciones"=>$obligaciones,
            "pagos"=>$pagos,
            "porcentaje"=>number_format($porcentaje,2,'.',''),
            "msg"=>$data['msg'] ? $this->getMensaje($porcentaje) : "",
        ];
    }

    public function selectCompromisos($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";
        
        $sql = "SELECT COALESCE(sum(det.valor),0) as valor 
        FROM ccpetrp_detalle AS det, ccpetrp cab 
        WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia 
        AND cab.vigencia = $periodo AND det.vigencia = $periodo AND cab.tipo_mov='201' AND det.tipo_mov='201'
        AND det.bpim = '$bpin' AND det.indicador_producto='$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        $request = $this->select($sql)['valor'];
        return $request;
    }

    public function selectNominaNueva($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";

        $sql = "SELECT COALESCE(sum(det.valor),0) as valor  
        FROM ccpetrp_detalle AS det
        INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
        INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp 
        WHERE  HN.estado != 'N'  AND cab.tipo_mov='201' AND det.tipo_mov='201' AND cab.vigencia =$periodo AND  HN.vigencia = $periodo
        AND det.bpim = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        $valor = $this->select($sql)['valor'];

        $sql = "SELECT coalesce(sum(det.valor),0) as valor  
        FROM ccpetrp_detalle AS det
        INNER JOIN ccpetrp AS cab ON cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia
        INNER JOIN humnomina_aprobado AS HN ON cab.vigencia = HN.vigencia AND cab.consvigencia = HN.id_rp  
        WHERE HN.estado != 'N' AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%'
        AND cab.vigencia =$periodo AND  HN.vigencia = $periodo
        AND det.bpim = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";

        $valorRev = $this->select($sql)['valor'];
        $valor = $valor-$valorRev;
        return $valor;
    }

    public function selectOrdenPago($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";

        $sql = "SELECT COALESCE(sum(det.valor),0) as valor  
        FROM tesoordenpago_det AS det
        INNER JOIN tesoordenpago AS cab ON cab.id_orden = det.id_orden 
        WHERE cab.estado != 'R' AND cab.estado != 'N' AND det.vigencia = $periodo AND cab.vigencia = $periodo
        AND det.bpim = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        $request = $this->select($sql)['valor'];
        return $request;
    }

    public function selectEgresoOrden($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";

        $sql = "SELECT COALESCE(sum(det.valor),0) as valor  
        FROM tesoordenpago_det AS det 
        INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
        WHERE cab.vigencia = '$periodo' AND det.vigencia = '$periodo' AND cab.estado != 'N' AND cab.estado != 'R' 
        AND det.bpim = '$bpin'  det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        
        $request = $this->select($sql)['valor'];
        return $request;
    }

    public function selectEgresoNomina($data){
        $bpin=$data['bpin']; 
        $indicador=$data['indicador'];
        $meta=$data['meta'];
        $periodo=$data['periodo'];
        $fuente = $data['fuente'] ?? "";

        $sql = "SELECT COALESCE(sum(det.valordevengado),0) as valor  
        FROM tesoegresosnomina_det AS det
        INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
        WHERE cab.estado = 'S'  AND cab.vigencia = $periodo 
        AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS') AND SUBSTRING(det.cuentap, 1, 3) = '2.3' 
        AND det.bpin = '$bpin' AND det.indicador_producto = '$indicador' 
        AND (det.meta = '$meta' OR det.meta = '' OR det.meta = 0) AND det.fuente LIKE '$fuente%'";
        
        $request = $this->select($sql)['valor'];
        return $request;
    }
}