<?php
    class EjecucionGastosPttoModel extends Mysql {
        function __construct(){
            parent::__construct();
        }
        public function selectDatos($strFechaInicial,$strFechaFinal,$strPago,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos,$arrAreas){
            /*
             * Conexión a bases de datos
             */
            $arrBases = getBases();
            $arrBasesTemp = [];
            if(!empty($arrSecciones)){
                foreach ($arrSecciones as $seccion) {
                    $base = array_filter($arrBases,function($e)use($seccion){
                        return $seccion == "'$e[codigo]'";
                    })[0];
                    $con = connectBase($base['base'], $base['usuario']);
                    $base['conexion'] = $con;
                    array_push($arrBasesTemp,$base);
                }
                $arrBases = $arrBasesTemp;
            }else{
                foreach($arrBases as $base){
                    $con = connectBase($base['base'], $base['usuario']);
                    $base['conexion'] = $con;
                    array_push($arrBasesTemp,$base);
                }
                $arrBases = $arrBasesTemp;
            }

            /*
             * Condiciones de búsqueda
             */
            $fechaAnterior = DateTime::createFromFormat("Y-m-d",$strFechaFinal);
            $fechaAnterior->modify("-1 month -1 day");
            $strFechaFinalAnterior = $fechaAnterior->format("Y-m-d");

            $intVigenciaInicial = explode("-",$strFechaInicial)[0];
            $intVigenciaFinal = explode("-",$strFechaFinal)[0];
            $arrFiltros = [
                "fecha_inicial"=>$strFechaInicial,
                "fecha_final"=>$strFechaFinal,
                "vigencia_inicial"=>$intVigenciaInicial,
                "vigencia_final"=>$intVigenciaFinal,
                "medio_pago"=>$strPago,
                "dependencias"=>$arrDependencias,
                "fuentes"=>$arrFuentes,
                "vigencias"=>$arrVigencias,
                "tipos"=>$arrTipos,
                "areas"=>$arrAreas,
            ];

            /* if(!empty($arrTipos)){
                $datos = implode(",",$arrTipos);
                $strTipos = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
                $strTiposOtro = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
            }
            if(!empty($arrDependencias)){
                $datos = implode(",",$arrDependencias);
                $strDependencia = " AND det.seccion_presupuestal IN ($datos)";
            }
            if(!empty($arrVigencias)){
                $datos = implode(",",$arrVigencias);
                $strVigencia = " AND det.vigencia_gasto IN ($datos)";
                $strVigenciaOtro = " AND det.codigo_vigenciag IN ($datos)";
            }
            if(!empty($arrFuentes)){
                $datos = implode(",",$arrFuentes);
                $strFuente = " AND det.fuente IN ($datos)";
            }
            if(!empty($arrAreas)){
                $datos = implode(",",$arrAreas);
                $strArea = " AND det.area IN ($datos)";
            } */
           
            /*
             * Consultas presupuestales
             */
            
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $arrCuentas = $this->filtrarCuentas($con,$arrFiltros);
                $arrdetalle=[];
                $intValorInicial = 0;
                /* foreach ($arrCuentas as &$cuenta) {
                    $inicial = 0;
                    //Periodo actual
                    $adicion = 0;
                    $reduccion = 0;
                    $credito = 0;
                    $contracredito = 0;
                    $disponibilidad = 0;
                    $compromisos = 0;
                    $obligacion = 0;
                    $pagos = 0;

                    //Periodo actual
                    $adicionAnterior = 0;
                    $reduccionAnterior = 0;
                    $creditoAnterior = 0;
                    $contracreditoAnterior = 0;
                    $disponibilidadAnterior = 0;
                    $compromisosAnterior = 0;
                    $obligacionAnterior = 0;
                    $pagosAnterior = 0;

                    // Consultas de funcionamiento
                    $arrInicial = $this->selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea);
                    $arrAdicion = $this->selectAdicion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrReduccion = $this->selectReduccion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrCredito = $this->selectTraslado($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,"C",$strArea);
                    $arrContracredito = $this->selectTraslado($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,"R",$strArea);
                    $arrDisponibilidad = $this->selectDisponibilidad($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrCompromisos = $this->selectCompromisos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrObligaciones = $this->selectObligaciones($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strVigencia);
                    $arrPagos = $this->selectPagos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strVigencia,$strArea);

                    $arrAdicionAnterior = $this->selectAdicion($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrReduccionAnterior = $this->selectReduccion($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrCreditoAnterior = $this->selectTraslado($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,"C",$strArea);
                    $arrContracreditoAnterior = $this->selectTraslado($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,"R",$strArea);
                    $arrDisponibilidadAnterior = $this->selectDisponibilidad($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrCompromisosAnterior = $this->selectCompromisos($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea);
                    $arrObligacionesAnterior = $this->selectObligaciones($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strVigencia);
                    $arrPagosAnterior = $this->selectPagos($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strVigencia,$strArea);

                    foreach ($arrInicial as $dato) {$inicial += round($dato['valor']);}
                    
                    foreach ($arrAdicion as $dato) {$adicion += round($dato['valor']);}
                    foreach ($arrReduccion as $dato) {$reduccion += round($dato['valor']);}
                    foreach ($arrCredito as $dato) {$credito += round($dato['valor']);}
                    foreach ($arrContracredito as $dato) {$contracredito += round($dato['valor']);}
                    foreach ($arrDisponibilidad as $dato) {$disponibilidad += round($dato['valor']);}
                    foreach ($arrCompromisos as $dato) {$compromisos += round($dato['valor']);}
                    foreach ($arrObligaciones as $dato) {$obligacion += round($dato['valor']);}
                    foreach ($arrPagos as $dato) {$pagos += round($dato['valor']);}

                    foreach ($arrAdicionAnterior as $dato) {$adicionAnterior += round($dato['valor']);}
                    foreach ($arrReduccionAnterior as $dato) {$reduccionAnterior += round($dato['valor']);}
                    foreach ($arrCreditoAnterior as $dato) {$creditoAnterior += round($dato['valor']);}
                    foreach ($arrContracreditoAnterior as $dato) {$contracreditoAnterior += round($dato['valor']);}
                    foreach ($arrDisponibilidadAnterior as $dato) {$disponibilidadAnterior += round($dato['valor']);}
                    foreach ($arrCompromisosAnterior as $dato) {$compromisosAnterior += round($dato['valor']);}
                    foreach ($arrObligacionesAnterior as $dato) {$obligacionAnterior += round($dato['valor']);}
                    foreach ($arrPagosAnterior as $dato) {$pagosAnterior += round($dato['valor']);}

                    $cuenta['inicial'] = $inicial;
                    
                    $cuenta['adicion'] = $adicion;
                    $cuenta['reduccion'] = $reduccion;
                    $cuenta['credito'] = $credito;
                    $cuenta['contracredito'] = $contracredito;
                    $cuenta['disponibilidad'] = $disponibilidad;
                    $cuenta['compromisos'] = $compromisos;
                    $cuenta['obligacion'] = $obligacion;
                    $cuenta['pagos'] = $pagos;

                    $cuenta['adicion_anterior'] = $adicionAnterior;
                    $cuenta['reduccion_anterior'] = $reduccionAnterior;
                    $cuenta['credito_anterior'] = $creditoAnterior;
                    $cuenta['contracredito_anterior'] = $contracreditoAnterior;
                    $cuenta['disponibilidad_anterior'] = $disponibilidadAnterior;
                    $cuenta['compromisos_anterior'] = $compromisosAnterior;
                    $cuenta['obligacion_anterior'] = $obligacionAnterior;
                    $cuenta['pagos_anterior'] = $pagosAnterior;

                    $definitivo = $inicial+$adicion-$reduccion+$credito-$contracredito;
                    $saldo = $definitivo-$compromisos;
                    $cuenta['definitivo'] = $definitivo;
                    $cuenta['saldo'] = $saldo;
                    array_push($arrdetalle,$cuenta);
                } */
                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);
                $base['detalle'] = $arrdetalle;
            }
            dep($arrBases);exit;
        } 
        private function selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago, SUM(det.valor) as valor, det.area 
                FROM ccpetinicialgastosfun det
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND det.cuenta LIKE '$cuenta[codigo]%'
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpetinicialgastosfun 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND cuenta = '$cuenta[codigo]'
                AND seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND vigencia_gasto = '$cuenta[vigencia_gasto]' 
                AND fuente = '$cuenta[fuente]' AND medio_pago = '$cuenta[medio_pago]' AND area = '$cuenta[area]'
                GROUP BY cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, area 
                ORDER BY cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }
        private function selectAdicion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, SUM(det.valor) as valor, det.area 
                FROM ccpet_adiciones det 
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.cuenta LIKE '$cuenta[codigo]%'
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_adiciones 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND cuenta = '$cuenta[codigo]'
                AND seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND codigo_vigenciag = '$cuenta[vigencia_gasto]' 
                AND fuente = '$cuenta[fuente]' AND medio_pago = '$cuenta[medio_pago]' AND area = '$cuenta[area]'
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }
        private function selectReduccion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, SUM(det.valor) as valor, det.area 
                FROM ccpet_reducciones det
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.cuenta LIKE '$cuenta[codigo]%'
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_reducciones 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND cuenta = '$cuenta[codigo]'
                AND seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND codigo_vigenciag = '$cuenta[vigencia_gasto]' 
                AND fuente = '$cuenta[fuente]' AND medio_pago = '$cuenta[medio_pago]' AND area = '$cuenta[area]'
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }
        private function selectTraslado($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$tipo,$strArea){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, SUM(det.valor) as valor, det.area 
                FROM ccpet_traslados det
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.cuenta LIKE '$cuenta[codigo]%' AND det.tipo = '$tipo' AND det.bpim =''
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_traslados 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND cuenta = '$cuenta[codigo]'  AND bpim ='' AND seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND codigo_vigenciag = '$cuenta[vigencia_gasto]' 
                AND fuente = '$cuenta[fuente]' AND medio_pago = '$cuenta[medio_pago]' AND area = '$cuenta[area]' AND tipo = '$tipo'
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }
        private function selectDisponibilidad($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT DISTINCT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, SUM(det.valor) as valor, 
                cab.consvigencia, 
                cab.vigencia, 
                det.area 
                FROM ccpetcdp_detalle AS det, ccpetcdp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' AND cuenta LIKE '$cuenta[codigo]%'
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT DISTINCT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, SUM(det.valor) as valor, 
                cab.consvigencia, 
                cab.vigencia, 
                det.area 
                FROM ccpetcdp_detalle AS det, ccpetcdp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia 
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal') 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.cuenta = '$cuenta[cuenta]' AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' AND det.fuente = '$cuenta[fuente]' 
                AND det.seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND det.codigo_vigenciag = '$cuenta[vigencia_gasto]' AND det.area = '$cuenta[area]'
                AND det.medio_pago = '$cuenta[medio_pago]'
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
            }
            $request = $con->select_all($sql);
            foreach ($request as &$data) {
                $strArea ="";
                if($data['area'] !=""){
                    $strArea = " AND det.area = $data[area]";
                }
                $sql = "SELECT SUM(det.valor) as valor FROM ccpetcdp_detalle AS det, ccpetcdp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia 
                AND det.consvigencia = $data[consvigencia]
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.vigencia = '$data[vigencia]' 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.cuenta = '$data[cuenta]' AND cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%' AND det.fuente = '$data[fuente]' 
                AND det.seccion_presupuestal = '$data[seccion_presupuestal]' AND det.codigo_vigenciag = '$data[vigencia_gasto]' $strArea
                AND det.medio_pago = '$data[medio_pago]'
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
                $rev = $con->select($sql)['valor'];
                $data['valor'] = round($data['valor']) - round($rev);
            }
            return $request;
        }
        private function selectCompromisos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigencia,$strFuente,$strSituacion,$strArea){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT DISTINCT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, SUM(det.valor) as valor, 
                cab.consvigencia, 
                cab.vigencia, 
                det.area 
                FROM ccpetrp_detalle AS det, ccpetrp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' AND cuenta LIKE '$cuenta[codigo]%'
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
            }else{
                $sql = "SELECT DISTINCT det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, SUM(det.valor) as valor, 
                cab.consvigencia, 
                cab.vigencia, 
                det.area 
                FROM ccpetrp_detalle AS det, ccpetrp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia 
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal') 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.cuenta = '$cuenta[cuenta]' AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' AND det.fuente = '$cuenta[fuente]' 
                AND det.seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND det.codigo_vigenciag = '$cuenta[vigencia_gasto]' AND det.area = '$cuenta[area]'
                AND det.medio_pago = '$cuenta[medio_pago]'
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
            }
            $request = $con->select_all($sql);
            foreach ($request as &$data) {
                $strArea ="";
                if($data['area'] !=""){
                    $strArea = " AND det.area = $data[area]";
                }
                $sql = "SELECT SUM(det.valor) as valor FROM ccpetrp_detalle AS det, ccpetrp cab 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia 
                AND det.consvigencia = $data[consvigencia]
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.vigencia = '$data[vigencia]' 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND det.cuenta = '$data[cuenta]' AND cab.tipo_mov LIKE '4%' AND det.tipo_mov LIKE '4%' AND det.fuente = '$data[fuente]' 
                AND det.seccion_presupuestal = '$data[seccion_presupuestal]' AND det.codigo_vigenciag = '$data[vigencia_gasto]' $strArea
                AND det.medio_pago = '$data[medio_pago]'
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area";
                $rev = $con->select($sql)['valor'];
                $data['valor'] = round($data['valor']) - round($rev);
            }
            return $request;
        }
        private function selectObligaciones($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strArea,$strVigencia){
            if($cuenta['tipo'] == "A"){ 
                $sqlNominaNueva = "SELECT DISTINCT 
                det.vigencia,
                det.consvigencia,
                det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                det.area,
                SUM(det.valor) as valor
                FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
                AND cab.vigencia = HN.vigencia AND HN.estado != 'N' AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' AND det.cuenta like '$cuenta[codigo]%' 
                $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
                //Ordenes de pago
                $sqlOrdenes = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                det.area,
                SUM(det.valor) as valor
                FROM tesoordenpago_det AS det, tesoordenpago AS cab 
                WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND cab.estado != 'R' AND det.bpim = '' AND det.cuentap like '$cuenta[codigo]%' 
                $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuentap ASC";

                //Nomina
                $sqlNomina = "SELECT DISTINCT 
                det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.vigencia_gasto, 
                det.medio_pago,
                SUM(det.valor) as valor
                FROM humnom_presupuestal AS det, humnomina_aprobado AS cab 
                WHERE cab.id_nom = det.id_nom AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND cab.estado!='N' AND det.estado='P' AND det.bpin = '' AND det.cuenta like '$cuenta[codigo]%' 
                $strDependencia $strVigencia $strFuente $strSituacion
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
                ORDER BY det.cuenta ASC";
            }else{
                $sqlNominaNueva = "SELECT DISTINCT 
                det.vigencia,
                det.consvigencia,
                det.cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                det.area,
                SUM(det.valor) as valor 
                FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
                AND cab.vigencia = HN.vigencia AND HN.estado != 'N' AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' AND det.cuenta = '$cuenta[cuenta]' AND det.fuente = '$cuenta[fuente]' 
                AND det.seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND det.codigo_vigenciag = '$cuenta[vigencia_gasto]' AND det.area = '$cuenta[area]'
                AND det.medio_pago = '$cuenta[medio_pago]'
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";

                //Ordenes de pago
                $sqlOrdenes = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                det.area,
                SUM(det.valor) as valor
                FROM tesoordenpago_det AS det, tesoordenpago AS cab 
                WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND cab.estado != 'R' AND det.bpim = '' AND det.cuentap = '$cuenta[cuenta]' 
                AND det.fuente = '$cuenta[fuente]' AND det.seccion_presupuestal = '$cuenta[seccion_presupuestal]' 
                AND det.codigo_vigenciag = '$cuenta[vigencia_gasto]' AND det.area = '$cuenta[area]'
                AND det.medio_pago = '$cuenta[medio_pago]'
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuentap ASC";

                //Nomina
                $sqlNomina = "SELECT DISTINCT 
                HD.cuenta, 
                HD.fuente, 
                HD.seccion_presupuestal, 
                HD.vigencia_gasto, 
                HD.medio_pago,
                SUM(HD.valor) as valor
                FROM humnom_presupuestal AS HD, humnomina_aprobado AS HN 
                WHERE HN.id_nom = HD.id_nom AND HN.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
                AND HN.estado!='N' AND HD.estado='P' AND HD.bpin = '' AND HD.cuenta = '$cuenta[cuenta]' 
                AND HD.fuente = '$cuenta[fuente]' AND HD.seccion_presupuestal = '$cuenta[seccion_presupuestal]' 
                AND HD.vigencia_gasto = '$cuenta[vigencia_gasto]'
                AND HD.medio_pago = '$cuenta[medio_pago]'
                GROUP BY HD.cuenta, HD.fuente, HD.seccion_presupuestal, HD.vigencia_gasto, HD.medio_pago 
                ORDER BY HD.cuenta ASC";
            }
            $arrNominaNueva = $con->select_all($sqlNominaNueva);
            $arrNomina = $con->select_all($sqlNomina);
            $arrOrdenPagos = $con->select_all($sqlOrdenes);

            foreach ($arrNominaNueva as &$data) {
                $sqlRev = "SELECT DISTINCT 
                SUM(det.valor) as valor 
                FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
                WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
                AND cab.vigencia = HN.vigencia AND HN.estado != 'N' AND cab.fecha  
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.consvigencia = $data[consvigencia]
                AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
                AND cab.tipo_mov like '4%' AND det.tipo_mov like '4%' AND det.bpim = '' AND det.cuenta = '$data[cuenta]' AND det.fuente = '$data[fuente]' 
                AND det.seccion_presupuestal = '$data[seccion_presupuestal]' AND det.codigo_vigenciag = '$data[vigencia_gasto]' AND det.area = '$data[area]'
                AND det.medio_pago = '$data[medio_pago]'
                GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuenta ASC";
                $rev = $con->select($sqlRev)['valor'];
                $data['valor'] = round($data['valor']) - round($rev);
            }
            unset($data);
            $arrBloques = [$arrNomina,$arrNominaNueva,$arrOrdenPagos];
            $request = [];
            foreach ($arrBloques as $bloque) {  foreach ($bloque as $dato){array_push($request,$dato);} }
            return $request;
        }
        private function selectPagos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependencia,$strVigenciaOtro,$strFuente,$strSituacion,$strVigencia,$strAreaOtro){
            if($cuenta['tipo'] == "A"){ 
                //Egresos orden pago
                $sqlOrdenes = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                det.area,
                SUM(det.valor) as valor
                FROM tesoordenpago_det AS det
                INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim = '' 
                AND det.cuentap like '$cuenta[codigo]%' 
                $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuentap ASC";
                
                //Egresos nomina
                $sqlNomina = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.vigencia_gasto, 
                det.medio_pago, 
                SUM(det.valordevengado) as valor
                FROM tesoegresosnomina_det AS det
                INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
                WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal')  AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin = '' 
                AND det.cuentap like '$cuenta[codigo]%'
                AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
                $strDependencia $strVigencia $strFuente $strSituacion $strArea
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
                ORDER BY det.cuentap ASC";  
            }else{
                $sqlOrdenes = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.codigo_vigenciag as vigencia_gasto, 
                det.medio_pago, 
                det.area,
                SUM(det.valor) as valor
                FROM tesoordenpago_det AS det
                INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
                WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
                AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R'
                AND det.bpim = '' AND det.cuentap = '$cuenta[cuenta]' AND det.fuente = '$cuenta[fuente]' 
                AND det.seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND det.codigo_vigenciag = '$cuenta[vigencia_gasto]' AND det.area = '$cuenta[area]'
                AND det.medio_pago = '$cuenta[medio_pago]'
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
                ORDER BY det.cuentap ASC";

                //Nomina
                $sqlNomina = "SELECT DISTINCT 
                det.cuentap as cuenta, 
                det.fuente, 
                det.seccion_presupuestal, 
                det.vigencia_gasto, 
                det.medio_pago, 
                SUM(det.valordevengado) as valor
                FROM tesoegresosnomina_det AS det
                INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
                WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal')  AND cab.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND det.id_egreso = cab.id_egreso AND cab.estado = 'S'  AND det.bpin = '' 
                AND det.cuentap = '$cuenta[cuenta]'  AND det.fuente = '$cuenta[fuente]' AND det.seccion_presupuestal = '$cuenta[seccion_presupuestal]' 
                AND det.vigencia_gasto = '$cuenta[vigencia_gasto]' AND det.medio_pago = '$cuenta[medio_pago]'
                GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
                ORDER BY det.cuentap ASC";
            }
            $arrEgresos = $con->select_all($sqlOrdenes);
            $arrEgresosNomina = $con->select_all($sqlNomina);
            $arrBloques = [$arrEgresos,$arrEgresosNomina];
            $request = [];
            foreach ($arrBloques as $bloque) {  foreach ($bloque as $dato){array_push($request,$dato);} }
            return $request;
        }
        private function filtrarCuentas($con,$arrFiltros){
            $arrCuentasInversion = [];
            $strFechaInicial = $arrFiltros['fecha_inicial'];
            $strFechaFinal = $arrFiltros['fecha_final'];
            $intVigenciaInicial = $arrFiltros['vigencia_inicial'];
            $intVigenciaFinal = $arrFiltros['vigencia_final'];
            $arrTipos = $arrFiltros['tipos'];
            $arrDependencias = $arrFiltros['dependencias'];
            $arrVigencias = $arrFiltros['vigencias'];
            $arrFuentes = $arrFiltros['fuentes'];
            $arrAreas = $arrFiltros['areas'];
            $strDependencia="";
            $strVigencia=""; 
            $strVigenciaOtro = "";
            $strFuente=""; 
            $strSituacion=$arrFiltros['medio_pago'] != "" ? "AND det.medio_pago = '$arrFiltros[medio_pago]'"  : ""; 
            $strArea=""; 
            $strTipo="";
            if(in_array("'2.3'",$arrTipos)){ 
                $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
            }else{
                $arrCuentas = getCuentasGastosCcpet();
                if(!empty($arrTipos)){
                    $datos = implode(",",$arrTipos);
                    $strTipos = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
                }
                if(!empty($arrDependencias)){
                    $datos = implode(",",$arrDependencias);
                    $strDependencia = " AND det.seccion_presupuestal IN ($datos)";
                }
                if(!empty($arrVigencias)){
                    $datos = implode(",",$arrVigencias);
                    $strVigencia = " AND det.vigencia_gasto IN ($datos)";
                    $strVigenciaOtro = " AND det.codigo_vigenciag IN ($datos)";
                }
                if(!empty($arrFuentes)){
                    $datos = implode(",",$arrFuentes);
                    $strFuente = " AND det.fuente IN ($datos)";
                }
                if(!empty($arrAreas)){
                    $datos = implode(",",$arrAreas);
                    $strArea = " AND det.area IN ($datos)";
                }
            }
            
            //Inicial
            $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago, det.area 
            FROM ccpetinicialgastosfun det
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal')
            $strDependencia $strVigencia $strFuente $strSituacion $strArea $strTipo
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrInicial = $con->select_all($sql);

            //Adicion
            $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, det.area 
            FROM ccpet_adiciones det 
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrAdicion = $con->select_all($sql);

            //Reducción
            $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, det.area 
            FROM ccpet_reducciones det
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrReduccion = $con->select_all($sql);

            //Credito
            $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, det.area 
            FROM ccpet_traslados det
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND det.tipo = 'C'
            AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrCredito = $con->select_all($sql);

            //Contracredito
            $sql = "SELECT det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag as vigencia_gasto, det.medio_pago, det.area 
            FROM ccpet_traslados det
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND det.tipo = 'R'
            AND det.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrContracredito = $con->select_all($sql);

            //Disponibilidad
            $sql = "SELECT DISTINCT det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago,det.area 
            FROM ccpetcdp_detalle AS det, ccpetcdp cab 
            WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
            BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
            AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' 
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrDisponibilidad = $con->select_all($sql);

            //Compromisos
            $sql = "SELECT DISTINCT det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago,det.area 
            FROM ccpetrp_detalle AS det, ccpetrp cab 
            WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.fecha 
            BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
            AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' 
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrCompromisos = $con->select_all($sql);

            /**Obligaciones**/
            //Nomina nueva
            $sql = "SELECT DISTINCT 
            det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago, det.area 
            FROM ccpetrp_detalle AS det, ccpetrp AS cab, humnomina_aprobado AS HN 
            WHERE cab.consvigencia = det.consvigencia AND cab.vigencia = det.vigencia AND cab.consvigencia = HN.id_rp 
            AND cab.vigencia = HN.vigencia AND HN.estado != 'N' AND cab.fecha 
            BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal')  
            AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = '' 
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $arrNominaNueva = $con->select_all($sql);

            //Ordenes de pago
            $sql = "SELECT DISTINCT 
            det.cuentap as cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago, 
            det.area 
            FROM tesoordenpago_det AS det, tesoordenpago AS cab 
            WHERE cab.id_orden = det.id_orden AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' 
            AND (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') AND cab.estado != 'R' AND det.bpim = '' 
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea 
            GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuentap ASC";
            $arrOrdenPagos = $con->select_all($sql);

            //Nomina
            $sql = "SELECT DISTINCT 
            det.cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.vigencia_gasto, 
            det.medio_pago
            FROM humnom_presupuestal AS det, humnomina_aprobado AS cab 
            WHERE cab.id_nom = det.id_nom AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado!='N' AND det.estado='P' AND det.bpin = '' 
            $strDependencia $strVigencia $strFuente $strSituacion
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
            ORDER BY det.cuenta ASC";
            $arrNomina = $con->select_all($sql);

            /* Pagos */
            
            //Egresos orden pago
            $sql = "SELECT DISTINCT 
            det.cuentap as cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.codigo_vigenciag as vigencia_gasto, 
            det.medio_pago, 
            det.area 
            FROM tesoordenpago_det AS det 
            INNER JOIN tesoegresos AS cab ON det.id_orden = cab.id_orden
            WHERE (det.vigencia = '$intVigenciaInicial' OR det.vigencia = '$intVigenciaFinal') 
            AND cab.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado != 'N' AND cab.estado != 'R' AND det.bpim = '' 
            $strDependencia $strVigenciaOtro $strFuente $strSituacion $strArea 
            GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuentap ASC";
            $arrEgresos = $con->select_all($sql);

            //Egresos nomina
            $sql = "SELECT DISTINCT 
            det.cuentap as cuenta, 
            det.fuente, 
            det.seccion_presupuestal, 
            det.vigencia_gasto, 
            det.medio_pago
            FROM tesoegresosnomina_det AS det
            INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
            WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal')  AND cab.fecha 
            BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cab.estado = 'S'  AND det.bpin = '' 
            AND NOT(det.tipo='SE' OR det.tipo='PE' OR det.tipo='DS' OR det.tipo='RE' OR det.tipo='FS')
            $strDependencia $strVigencia $strFuente $strSituacion
            GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago 
            ORDER BY det.cuentap ASC ";
            $arrEgresosNomina = $con->select_all($sql);

            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = [
                $arrInicial,
                $arrAdicion,
                $arrReduccion,
                $arrCreditos,
                $arrContraCreditos,
                $arrDisponibilidad,
                $arrCompromisos,
                $arrNominaNueva,
                $arrOrdenPagos,
                $arrNomina,
                $arrEgresos,
                $arrEgresosNomina
            ];
            $arrCuentasUsadas = [];
            foreach ($arrBloqueCuentas as $cuentas) {
                foreach ($cuentas as $cuenta) {
                    array_push($arrCuentasUsadas,$cuenta);
                }
            }
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"cuenta");
            $arrCuentasFinal = [];
            $arrTemp = [];
            $total = count($arrCuentas);
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if($cuenta['tipo'] == "A"){
                    array_push($arrCuentasFinal,$cuenta);
                }
                if($cuenta['tipo'] == "C" && in_array($cuenta['codigo'],$arrTempCuentasUsadas)){
                    $cuentas = array_filter($arrCuentasUsadas,function($e)use($cuenta){return $e['cuenta'] == $cuenta['codigo'];});
                    foreach ($cuentas as $usada) {
                        $flag = empty(array_filter($arrCuentasFinal,function($e)use($usada){
                            return $e['cuenta']== $usada['cuenta'] 
                            && $e['fuente']== $usada['fuente'] 
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['vigencia_gasto']== $usada['vigencia_gasto']
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['medio_pago']== $usada['medio_pago']
                            && $e['area']== $usada['area'];
                        }));

                        if($flag){
                            $usada['codigo'] = $cuenta['codigo'];
                            $usada['tipo'] = $cuenta['tipo'];
                            $usada['nombre'] = $cuenta['nombre'];
                            $usada['nivel'] = $cuenta['nivel'];
                            array_push($arrCuentasFinal,$usada);
                        }
                    }
                }
            }
            //Se depura las cuentas sin captura del arbol
            $total = count($arrCuentasFinal);
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentasFinal[$i];
                if($cuenta['tipo'] == "A"){
                    $codigo = $cuenta['codigo'];
                    $totalCodigo = count(str_split($codigo));
                    $capturas = array_filter($arrCuentasFinal,function($e)use($codigo,$totalCodigo){return $codigo == substr($e['codigo'],0,$totalCodigo) && $e['tipo'] == "C";});
                    if(empty($capturas)){
                        unset($arrCuentasFinal[$i]);
                    }    
                }
            }
            dep($arrCuentasFinal);exit;
            return $arrCuentasFinal;
        }
        private function filtrarInversion($con,$arrFiltros){
            $sql = "SELECT codigo, nombre FROM ccpetsectores WHERE version = (SELECT MAX(version) FROM ccpetsectores)";
            $arrSectores = $con->select_all($sql);

            $sql = "SELECT codigo, nombre,codigo_subprograma,nombre_subprograma FROM ccpetprogramas WHERE version = (SELECT MAX(version) FROM ccpetprogramas)";
            $arrProgramas = $con->select_all($sql);

            $sql = "SELECT cod_producto as codigo, producto as nombre FROM ccpetproductos WHERE version = (SELECT MAX(version) FROM ccpetproductos) GROUP BY cod_producto";
            $arrProductos = $con->select_all($sql);

            $sql = "SELECT cod_producto,codigo_indicador as codigo, indicador_producto as nombre FROM ccpetproductos WHERE version = (SELECT MAX(version) FROM ccpetproductos) GROUP BY codigo_indicador";
            $arrProgramatico = $con->select_all($sql);

            $arrCuentas = [];
            foreach ($arrSectores as $sector) {
                array_push($arrCuentas,["codigo"=>$sector['codigo'],"nombre"=>$sector['nombre'],"tipo"=>"sector"]);
                $totalSector = count(str_split($sector['codigo']));
                $programas = array_filter($arrProgramas,function($e) use($sector,$totalSector){return $sector['codigo'] == substr($e['codigo'],0,$totalSector);});
                foreach ($programas as $programa) {
                    array_push($arrCuentas,["codigo"=>$programa['codigo'],"nombre"=>$programa['nombre'],"tipo"=>"programa"]);
                    array_push($arrCuentas,["codigo"=>$programa['codigo'].$programa['codigo_subprograma'],"nombre"=>$programa['nombre_subprograma'],"tipo"=>"subprograma"]);

                    $totalPrograma = count(str_split($programa['codigo']));
                    $productos = array_filter($arrProductos,function($e) use($programa,$totalPrograma){return $programa['codigo'] == substr($e['codigo'],0,$totalPrograma);});
                    foreach ($productos as $producto) {
                        array_push($arrCuentas,["codigo"=>$producto['codigo'],"nombre"=>$producto['nombre'],"tipo"=>"producto"]);
                        $totalProducto = count(str_split($producto['codigo']));
                        $programaticos = array_filter($arrProgramatico,function($e) use($producto,$totalProducto){return $producto['codigo'] == substr($e['codigo'],0,$totalProducto);});
                        foreach ($programaticos as $programatico) {
                            array_push($arrCuentas,["codigo"=>$programatico['codigo'],"nombre"=>$programatico['nombre'],"tipo"=>"programatico"]);
                        }
                    }
                }
            }
            $strFechaInicial = $arrFiltros['fecha_inicial'];
            $strFechaFinal = $arrFiltros['fecha_final'];
            $intVigenciaInicial = $arrFiltros['vigencia_inicial'];
            $intVigenciaFinal = $arrFiltros['vigencia_final'];
            $arrTipos = $arrFiltros['tipos'];
            $arrDependencias = $arrFiltros['dependencias'];
            $arrVigencias = $arrFiltros['vigencias'];
            $arrFuentes = $arrFiltros['fuentes'];
            $arrAreas = $arrFiltros['areas'];
            $strDependencia="";
            $strDependenciaOtro="";
            $strVigencia=""; 
            $strVigenciaOtro = "";
            $strFuente=""; 
            $strSituacion=$arrFiltros['medio_pago'] != "" ? "AND det.medio_pago = '$arrFiltros[medio_pago]'"  : ""; 
            $strArea=""; 
            $strTipo="";

            if(!empty($arrTipos)){
                $datos = implode(",",$arrTipos);
                $strTipos = " AND SUBSTRING(det.cuenta, 1, 3) IN ($datos)";
            }
            if(!empty($arrDependencias)){
                $datos = implode(",",$arrDependencias);
                $strDependencia = " AND det.seccion_presupuestal IN ($datos)";
                $strDependenciaOtro = " AND cab.idunidadej IN ($datos)";
            }
            if(!empty($arrVigencias)){
                $datos = implode(",",$arrVigencias);
                $strVigencia = " AND det.vigencia_gasto IN ($datos)";
                $strVigenciaOtro = " AND det.codigo_vigenciag IN ($datos)";
            }
            if(!empty($arrFuentes)){
                $datos = implode(",",$arrFuentes);
                $strFuente = " AND det.fuente IN ($datos)";
            }
            if(!empty($arrAreas)){
                $datos = implode(",",$arrAreas);
                $strArea = " AND det.area IN ($datos)";
            }

            //Inicial
            $sql = "SELECT 
            cab.idunidadej as seccion_presupuestal, 
            cab.codigo, 
            det.id_fuente as fuente, 
            det.medio_pago, 
            det.indicador_producto, 
            det.vigencia_gasto, 
            det.area 
            FROM ccpproyectospresupuesto AS cab
            INNER JOIN ccpproyectospresupuesto_presupuesto AS det ON cab.id=det.codproyecto
            WHERE (cab.vigencia = '$intVigenciaInicial' OR cab.vigencia = '$intVigenciaFinal') 
            $strDependenciaOtro $strVigencia $strFuente $strSituacion";
            $arrInicial = $con->select_all($sql);

            $arrAdicion = [];
            $arrReduccion = [];
            $arrCreditos = [];
            $arrContracredito = [];
            $arrDisponibilidad = [];
            $arrCompromisos = [];
            $arrNominaNueva = [];
            $arrOrdenPagos = [];
            $arrNomina = [];
            $arrEgresos = [];
            $arrEgresosNomina = [];
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = [
                $arrInicial,
                $arrAdicion,
                $arrReduccion,
                $arrCreditos,
                $arrContraCreditos,
                $arrDisponibilidad,
                $arrCompromisos,
                $arrNominaNueva,
                $arrOrdenPagos,
                $arrNomina,
                $arrEgresos,
                $arrEgresosNomina
            ];
            $arrCuentasUsadas = [];
            foreach ($arrBloqueCuentas as $cuentas) {
                foreach ($cuentas as $cuenta) {
                    array_push($arrCuentasUsadas,$cuenta);
                }
            }
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"indicador_producto");
            $arrCuentasFinal = [];
            $arrTemp = [];
            $total = count($arrCuentas);
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if($cuenta['tipo'] != "programatico"){
                    array_push($arrCuentasFinal,$cuenta);
                }
                if($cuenta['tipo'] == "programatico" && in_array($cuenta['codigo'],$arrTempCuentasUsadas)){
                    array_push($arrCuentasFinal,$cuenta);
                    $cuentas = array_filter($arrCuentasUsadas,function($e)use($cuenta){return $e['indicador_producto'] == $cuenta['codigo'];});
                    foreach ($cuentas as $usada) {
                        $flag = empty(array_filter($arrCuentasFinal,function($e)use($usada){
                            return $e['codigo']== $usada['codigo']
                            && $e['indicador_producto']== $usada['indicador_producto'] 
                            && $e['fuente']== $usada['fuente'] 
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['vigencia_gasto']== $usada['vigencia_gasto']
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['medio_pago']== $usada['medio_pago']
                            && $e['area']== $usada['area'];
                        }));

                        if($flag){
                            /* $usada['codigo'] = $cuenta['codigo'];
                            $usada['tipo'] = $cuenta['tipo'];
                            $usada['nombre'] = $cuenta['nombre'];
                            $usada['nivel'] = $cuenta['nivel']; */
                            array_push($arrCuentasFinal,$usada);
                        }
                    }
                }
            }
            //Se depura las cuentas sin captura del arbol
            $total = count($arrCuentasFinal);
            //dep($arrCuentasFinal);exit;
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentasFinal[$i];
                if($cuenta['tipo'] != "programatico"){
                    $codigo = $cuenta['codigo'];
                    dep($codigo);
                    $totalCodigo = count(str_split($codigo));
                    $capturas = array_filter($arrCuentasFinal,function($e)use($codigo,$totalCodigo){
                        if($codigo == "12"){
                            //dep($codigo == substr($e['indicador_producto'],0,$totalCodigo));exit;
                        }
                        return $codigo == substr($e['indicador_producto'],0,$totalCodigo) && $e['tipo'] == "programatico";
                    });
                    if(empty($capturas)){
                        unset($arrCuentasFinal[$i]);
                    }    
                }
            }
            dep($arrCuentasFinal);exit;
            return $arrCuentasFinal;
        }
    }
?>
