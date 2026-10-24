<?php
require "Modelos/Planeacion/Reportes/SeguimientoPdtModel.php";
class SeguimientoPdtFuentesModel extends Mysql {
    private $seguimiento;

    public function __construct(){
        parent::__construct();
        $this->seguimiento = new SeguimientoPdtModel();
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
            cab.codigo,
            cab.consecutivo,
            det.sector,
            det.programa,
            det.producto,
            det.indicador,
            det.meta,
            bp.id,
            bp.bpin,
            bp.objeto,
            pdt.nombre_pdt as nombre_plan,
            pro.nombre as nombre_programa,
            pro.nombre_subprograma,
            se.nombre as nombre_sector,
            cab.pdt_id as plan,
            cab.solicitud_id,
            DATE_FORMAT(cab.fecha,'%d/%m/%Y') as fecha
        FROM 
            contrasolicitudproyecto cab
        INNER JOIN 
            plan_solicitud_proyectos_det det ON det.solicitud_id = cab.solicitud_id
        INNER JOIN  
            plan_banco_proyectos bp ON bp.id = det.banco_proyecto_id
        INNER JOIN 
            plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN 
            para_periodos_gobierno pg ON pdt.periodo_gobierno_id = pg.id 
        INNER JOIN 
            ccpetprogramas pro ON det.programa = pro.codigo
        INNER JOIN 
            ccpetsectores se ON det.sector = se.codigo
        WHERE 
            cab.estado = 'CE' AND 
            cab.pdt_id = $pdt $sectores $programas $productos $indicadores $metas
        GROUP BY 
            bp.id,
            det.indicador,
            det.meta
        ORDER BY 
            cab.codigo DESC";

        $sqlFuente = "SELECT 
            det.fuente
        FROM 
            contrasolicitudproyecto cab
        INNER JOIN 
            plan_solicitud_proyectos_det det ON det.solicitud_id = cab.solicitud_id
        INNER JOIN  
            plan_banco_proyectos bp ON bp.id = det.banco_proyecto_id
        INNER JOIN 
            plan_pdt pdt ON cab.pdt_id = pdt.id
        INNER JOIN 
            para_periodos_gobierno pg ON pdt.periodo_gobierno_id = pg.id 
        INNER JOIN 
            ccpetprogramas pro ON det.programa = pro.codigo
        INNER JOIN 
            ccpetsectores se ON det.sector = se.codigo
        WHERE 
            cab.estado = 'CE' AND 
            cab.pdt_id = $pdt $sectores $programas $productos $indicadores $metas
        GROUP BY 
            det.fuente
        ORDER BY 
            cab.codigo DESC";


        $request = $this->select_all($sql);
        $requestFuentes = $this->select_all($sqlFuente);
        $fuentes = [];

        foreach ($requestFuentes as $req) {
            $fuentes[] = $req['fuente'];
        }

        foreach ($request as &$pro) {
            $strBpin = $pro['bpin'];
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

            $pro['nombre_meta'] = HelperPlaneacion::getNombreMeta([
                "bpin"=>$strBpin,
                "meta"=>$strMeta,
                "indicador"=>$strIndicador,
            ]);

            $arrFuentes = [];
            $totalCantidadCertificada = 0;
            $totalCantidadCompromisos = 0;
            $totalCantidadObligaciones = 0;
            $totalValorCertificado=0;
            $totalValorCompromisos = 0;
            $totalValorObligaciones = 0;
           
            foreach ($fuentes as $fuente) {
                $estadoFisico = $this->getEstadoMeta([
                    "bpin"=>$pro['id'],
                    "indicador"=>$strIndicador,
                    "meta"=>$strMeta,
                    "periodo"=>$vigencia,
                    "fuente"=>$fuente,
                    "solicitud"=>$pro['solicitud_id'],
                    "certificado"=>$pro['codigo']
                ]);

                $estadoFinanciero = $this->seguimiento->calcularEstadoRubro([
                    "bpin"=>$strBpin,
                    "indicador"=>$strIndicador,
                    "meta"=>$strMeta,
                    "periodo"=>$vigencia,
                    "fuente"=>$fuente,
                    "valor"=>$estadoFisico['valor'],
                    "msg"=>false,
                ]);


                $cantidadCertificada = $estadoFisico['cantidad'];
                $valorCertificado = $estadoFisico['valor'];
                $factor = $cantidadCertificada > 0 ? $valorCertificado/$cantidadCertificada : 0;

                $valorCompromisos = $estadoFinanciero['compromisos'];
                $cantidadCompromisos = $factor > 0 ? $valorCompromisos/$factor : 0;

                $valorObligaciones = $estadoFinanciero['obligaciones'];
                $cantidadObligaciones = $factor > 0 ? $valorObligaciones/$factor : 0;
                
                $arrFuentes[] = [
                    "fuente"=>$fuente,
                    "cantidad_certificada"=>$cantidadCertificada,
                    "cantidad_compromisos"=>$cantidadCompromisos,
                    "cantidad_obligaciones"=>$cantidadObligaciones,
                    "valor_certificado"=>$valorCertificado,
                    "valor_compromisos"=>$valorCompromisos,
                    "valor_obligaciones"=>$valorObligaciones,
                ];

                $totalCantidadCertificada+=$cantidadCertificada;
                $totalCantidadCompromisos+=$cantidadCompromisos;
                $totalCantidadObligaciones+=$cantidadObligaciones;

                $totalValorCertificado+=$valorCertificado;
                $totalValorCompromisos+=$valorCompromisos;
                $totalValorObligaciones+=$valorObligaciones;
            }

            $pro['total_cantidad_certificada'] = $totalCantidadCertificada;
            $pro['total_cantidad_compromisos'] = $totalCantidadCompromisos;
            $pro['total_cantidad_obligaciones'] = $totalCantidadObligaciones;

            $pro['total_valor_certificado'] = $totalValorCertificado;
            $pro['total_valor_compromisos'] = $totalValorCompromisos;
            $pro['total_valor_obligaciones'] = $totalValorObligaciones;

            $pro['total_avance_compromisos'] = $totalCantidadCertificada > 0 ? number_format(($totalCantidadCompromisos/$totalCantidadCertificada)*100,2) : 0;
            $pro['total_avance_obligaciones'] = $totalCantidadCertificada > 0 ? number_format(($totalCantidadObligaciones/$totalCantidadCertificada)*100,2) : 0;

            $pro['fuentes'] = $arrFuentes;
        }
        
        $data = ["data"=>$request,"fuentes"=>$fuentes];
        return $data;
    }

    private function getEstadoMeta($data){
        $indicador = $data['indicador'];
        $meta = $data['meta'];
        $bpin = $data['bpin'];
        $vigencia = $data['periodo'];
        $fuente = $data['fuente'];

        $sql = "SELECT COALESCE(SUM(me.cantidad),0) as cantidad,COALESCE(SUM(sol.valor),0) as valor
        FROM plan_certificado_metas me
        INNER JOIN plan_solicitud_proyectos_det sol ON sol.banco_proyecto_id = me. banco_proyecto_id 
        WHERE me.codigo = '$meta' 
        AND me.indicador = '$indicador' 
        AND me.periodo = '$vigencia'
        AND sol.fuente = '$fuente'
        AND me.banco_proyecto_id = $bpin";

        $request = $this->select($sql);
        return $request;
    } 
}