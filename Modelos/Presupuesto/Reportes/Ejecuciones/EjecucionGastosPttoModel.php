<?php
    class EjecucionGastosPttoModel extends Mysql {
        function __construct(){
            parent::__construct();
        }
        public function selectDatos($strFechaInicial,$strFechaFinal,$strSituacion,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos){
            
            /*
             * Conexión a bases de datos
             */
            $arrBases = getBases();
            $arrBasesTemp = [];
            if(!empty($arrTipos)){
                foreach ($arrBases as $base) {
                    if(in_array($base['codigo'],$arrSecciones)){
                        array_push($arrBasesTemp,$base);
                    }
                }
                $arrBases = $arrBasesTemp;
            }
            foreach($arrBases as &$base){
                $con = connectBase($base['base'], $base['usuario']);
                $base['conexion'] = $con;
            }
            unset($base);

            /*
             * Condiciones de búsqueda
             */
            $fechaAnterior = DateTime::createFromFormat("Y-m-d",$strFechaFinal);
            $fechaAnterior->modify("-1 month -1 day");
            $strFechaFinalAnterior = $fechaAnterior->format("Y-m-d");

            $intVigenciaInicial = explode("-",$strFechaInicial)[0];
            $intVigenciaFinal = explode("-",$strFechaFinal)[0];
            $strDependenciaInicial ="";
            $strVigenciaInicial ="";
            $strVigenciaOtro ="";
            $strTipo = "";
            $strFuenteInicial ="";
            $strSituacion = $strSituacion != "" ? " AND medio_pago = $strSituacion" :"";
            if(!empty($arrDependencias)){
                $datos = implode(",",$arrDependencias);
                $strDependenciaInicial = " AND seccion_presupuestal IN ($datos)";
            }
            if(!empty($arrVigencias)){
                $datos = implode(",",$arrVigencias);
                $strVigenciaInicial = " AND vigencia_gasto IN ($datos)";
                $strVigenciaOtro = " AND codigo_vigenciag IN ($datos)";
            }
            if(!empty($arrFuentes)){
                $datos = implode(",",$arrFuentes);
                $strFuenteInicial = " AND fuente IN ($datos)";
            }
            /*
             * Consultas presupuestales
             */
            
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $arrCuentas = $this->filtrarCuentas($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$strDependenciaInicial,$strVigenciaInicial,$strFuenteInicial,$strSituacion,$strVigenciaOtro);
                $arrdetalle=[];
                $intValorInicial = 0;
                foreach ($arrCuentas as &$cuenta) {
                    $inicial = 0;
                    //Periodo actual
                    $adicion = 0;
                    $reduccion = 0;
                    $credito = 0;
                    $contracredito = 0;
                    $disponibilidad = 0;
                    $compromisos = 0;
                    $obligacion = 0;
                    $egresos = 0;

                    //Periodo actual
                    $adicionAnterior = 0;
                    $reduccionAnterior = 0;
                    $creditoAnterior = 0;
                    $contracreditoAnterior = 0;
                    $disponibilidadAnterior = 0;
                    $compromisosAnterior = 0;
                    $obligacionAnterior = 0;
                    $egresosAnterior = 0;

                    /*
                    * Consultas de funcionamiento
                    */
                    $arrInicial = $this->selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaInicial,$strFuenteInicial,$strSituacion);
                    $arrAdicion = $this->selectAdicion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrReduccion = $this->selectReduccion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrCredito = $this->selectTraslado($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,"C");
                    $arrContracredito = $this->selectTraslado($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,"R");
                    $arrDisponibilidad = $this->selectDisponibilidad($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrCompromisos = $this->selectCompromisos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrObligaciones = $this->selectObligaciones($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$strVigenciaInicial);
                    $arrEgresos = $this->selectEgresos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$strVigenciaInicial);

                    $arrAdicionAnterior = $this->selectAdicion($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrReduccionAnterior = $this->selectReduccion($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrCreditoAnterior = $this->selectTraslado($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,"C");
                    $arrContracreditoAnterior = $this->selectTraslado($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,"R");
                    $arrDisponibilidadAnterior = $this->selectDisponibilidad($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrCompromisosAnterior = $this->selectCompromisos($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrObligacionesAnterior = $this->selectObligaciones($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$strVigenciaInicial);
                    $arrEgresosAnterior = $this->selectEgresos($con,$strFechaInicial,$strFechaFinalAnterior,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$strVigenciaInicial);

                    foreach ($arrInicial as $dato) {$inicial += round($dato['valor']);}
                    
                    foreach ($arrAdicion as $dato) {$adicion += round($dato['valor']);}
                    foreach ($arrReduccion as $dato) {$reduccion += round($dato['valor']);}
                    foreach ($arrCredito as $dato) {$credito += round($dato['valor']);}
                    foreach ($arrContracredito as $dato) {$contracredito += round($dato['valor']);}
                    foreach ($arrDisponibilidad as $dato) {$disponibilidad += round($dato['valor']);}
                    foreach ($arrCompromisos as $dato) {$compromisos += round($dato['valor']);}
                    foreach ($arrObligaciones as $dato) {$obligacion += round($dato['valor']);}
                    foreach ($arrEgresos as $dato) {$egresos += round($dato['valor']);}

                    foreach ($arrAdicionAnterior as $dato) {$adicionAnterior += round($dato['valor']);}
                    foreach ($arrReduccionAnterior as $dato) {$reduccionAnterior += round($dato['valor']);}
                    foreach ($arrCreditoAnterior as $dato) {$creditoAnterior += round($dato['valor']);}
                    foreach ($arrContracreditoAnterior as $dato) {$contracreditoAnterior += round($dato['valor']);}
                    foreach ($arrDisponibilidadAnterior as $dato) {$disponibilidadAnterior += round($dato['valor']);}
                    foreach ($arrCompromisosAnterior as $dato) {$compromisosAnterior += round($dato['valor']);}
                    foreach ($arrObligacionesAnterior as $dato) {$obligacionAnterior += round($dato['valor']);}
                    foreach ($arrEgresosAnterior as $dato) {$egresosAnterior += round($dato['valor']);}

                    $cuenta['inicial'] = $inicial;
                    
                    $cuenta['adicion'] = $adicion;
                    $cuenta['reduccion'] = $reduccion;
                    $cuenta['credito'] = $credito;
                    $cuenta['contracredito'] = $contracredito;
                    $cuenta['disponibilidad'] = $disponibilidad;
                    $cuenta['compromisos'] = $compromisos;
                    $cuenta['obligacion'] = $obligacion;
                    $cuenta['egresos'] = $egresos;

                    $cuenta['adicion_anterior'] = $adicionAnterior;
                    $cuenta['reduccion_anterior'] = $reduccionAnterior;
                    $cuenta['credito_anterior'] = $creditoAnterior;
                    $cuenta['contracredito_anterior'] = $contracreditoAnterior;
                    $cuenta['disponibilidad_anterior'] = $disponibilidadAnterior;
                    $cuenta['compromisos_anterior'] = $compromisosAnterior;
                    $cuenta['obligacion_anterior'] = $obligacionAnterior;
                    $cuenta['egresos_anterior'] = $egresosAnterior;

                    $cuenta['definitivo'] = $inicial+$adicion-$reduccion+$credito-$contracredito;
                    array_push($arrdetalle,$cuenta);
                }
                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);
                $base['detalle'] = $arrdetalle;
            }
            dep($arrBases);exit;
        } 
        private function selectInicial($con,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaInicial,$strFuenteInicial,$strSituacion){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpetinicialgastosfun 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND cuenta LIKE '$cuenta[codigo]%'
                $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
                GROUP BY cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, area 
                ORDER BY cuenta ASC";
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
        private function selectAdicion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_adiciones 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
                AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta LIKE '$cuenta[codigo]%'
                $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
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
        private function selectReduccion($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_reducciones 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
                AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta LIKE '$cuenta[codigo]%'
                $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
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
        private function selectTraslado($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$tipo){
            if($cuenta['tipo'] == "A"){ 
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_traslados 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
                AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta LIKE '$cuenta[codigo]%' AND tipo = '$tipo'
                $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
            }else{
                $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
                FROM ccpet_traslados 
                WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND cuenta = '$cuenta[codigo]'
                AND seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND codigo_vigenciag = '$cuenta[vigencia_gasto]' 
                AND fuente = '$cuenta[fuente]' AND medio_pago = '$cuenta[medio_pago]' AND area = '$cuenta[area]' AND tipo = '$tipo'
                GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
                ORDER BY cuenta ASC";
            }
            $request = $con->select_all($sql);
            return $request;
        }
        private function selectDisponibilidad($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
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
                $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
        private function selectCompromisos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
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
                $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
        private function selectObligaciones($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$strVigenciaInicial){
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
                $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
                $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
                AND HN.estado!='N' AND HD.estado='P' AND HD.bpin = '' AND HD.cuenta like '$cuenta[codigo]%' 
                $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
                GROUP BY HD.cuenta, HD.fuente, HD.seccion_presupuestal, HD.vigencia_gasto, HD.medio_pago 
                ORDER BY HD.cuenta ASC";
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
        private function selectEgresos($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$strVigenciaInicial){
            if($cuenta['tipo'] == "A"){ 
                //Egresos orden pago
                $sqlOrdenes = "SELECT DISTINCT 
                TD.cuentap as cuenta, 
                TD.fuente, 
                TD.seccion_presupuestal, 
                TD.codigo_vigenciag as vigencia_gasto, 
                TD.medio_pago, 
                TD.area,
                SUM(TD.valor) as valor
                FROM tesoordenpago_det AS TD, tesoegresos AS TE 
                WHERE (TD.vigencia = '$intVigenciaInicial' OR TD.vigencia = '$intVigenciaFinal') 
                AND TE.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TE.estado != 'N' AND TE.estado != 'R' AND TD.bpim = '' 
                AND TD.cuentap like '$cuenta[codigo]%' AND TD.id_orden = TE.id_orden
                $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
                GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.codigo_vigenciag, TD.medio_pago, TD.area 
                ORDER BY TD.cuentap ASC";
                dep($sqlOrdenes);
                

                //Egresos nomina
                $sqlNomina = "SELECT DISTINCT 
                TD.cuentap as cuenta, 
                TD.fuente, 
                TD.seccion_presupuestal, 
                TD.vigencia_gasto, 
                TD.medio_pago, 
                SUM(TD.valordevengado) as valor
                FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE 
                WHERE (TE.vigencia = '$intVigenciaInicial' OR TE.vigencia = '$intVigenciaFinal')  AND TE.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TD.id_egreso = TE.id_egreso AND TE.estado = 'S'  AND TD.bpin = '' 
                AND TD.cuentap like '$cuenta[codigo]%'
                AND NOT(TD.tipo='SE' OR TD.tipo='PE' OR TD.tipo='DS' OR TD.tipo='RE' OR TD.tipo='FS')
                $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
                GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.vigencia_gasto, TD.medio_pago 
                ORDER BY TD.cuentap ASC";
                dep($sqlNomina);exit;
                
            }else{
                $sqlOrdenes = "SELECT DISTINCT 
                TD.cuentap as cuenta, 
                TD.fuente, 
                TD.seccion_presupuestal, 
                TD.codigo_vigenciag as vigencia_gasto, 
                TD.medio_pago, 
                TD.area,
                SUM(TD.valor) as valor
                FROM tesoordenpago_det AS TD, tesoegresos AS TE 
                WHERE (TD.vigencia = '$intVigenciaInicial' OR TD.vigencia = '$intVigenciaFinal') 
                AND TE.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TE.estado != 'N' AND TE.estado != 'R'
                AND TD.bpim = '' AND TD.cuentap = '$cuenta[cuenta]' AND TD.fuente = '$cuenta[fuente]' 
                AND TD.seccion_presupuestal = '$cuenta[seccion_presupuestal]' AND TD.codigo_vigenciag = '$cuenta[vigencia_gasto]' AND TD.area = '$cuenta[area]'
                AND TD.medio_pago = '$cuenta[medio_pago]'
                GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.codigo_vigenciag, TD.medio_pago, TD.area 
                ORDER BY TD.cuentap ASC";

                //Nomina
                $sqlNomina = "SELECT DISTINCT 
                TD.cuentap as cuenta, 
                TD.fuente, 
                TD.seccion_presupuestal, 
                TD.vigencia_gasto, 
                TD.medio_pago, 
                SUM(TD.valordevengado) as valor
                FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE 
                WHERE (TE.vigencia = '$intVigenciaInicial' OR TE.vigencia = '$intVigenciaFinal')  AND TE.fecha 
                BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TD.id_egreso = TE.id_egreso AND TE.estado = 'S'  AND TD.bpin = '' 
                AND TD.cuentap = '$cuenta[cuenta]'  AND TD.fuente = '$cuenta[fuente]' AND TD.seccion_presupuestal = '$cuenta[seccion_presupuestal]' 
                AND TD.vigencia_gasto = '$cuenta[vigencia_gasto]' AND TD.medio_pago = '$cuenta[medio_pago]'
                GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.vigencia_gasto, TD.medio_pago 
                ORDER BY TD.cuentap ASC";
            }
            $arrEgresos = $con->select_all($sqlOrdenes);
            $arrEgresosNomina = $con->select_all($sqlNomina);
            $arrBloques = [$arrEgresos,$arrEgresosNomina];
            $request = [];
            foreach ($arrBloques as $bloque) {  foreach ($bloque as $dato){array_push($request,$dato);} }
            return $request;
        }
        private function filtrarCuentas($con,$strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$strDependenciaInicial,$strVigenciaInicial,$strFuenteInicial,$strSituacion,$strVigenciaOtro){
            $arrCuentas = getCuentasGastosCcpet();
            //Inicial
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, area 
            FROM ccpetinicialgastosfun 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal')
            $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
            GROUP BY cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, area 
            ORDER BY cuenta ASC";
            $arrInicial = $con->select_all($sql);

            //Adicion
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, area 
            FROM ccpet_adiciones 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
            $arrAdicion = $con->select_all($sql);

            //Reducción
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, area 
            FROM ccpet_reducciones 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' $cuenta
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
            $arrReduccion = $con->select_all($sql);

            //Credito
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, area 
            FROM ccpet_traslados 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND tipo = 'C'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
            $arrCredito = $con->select_all($sql);

            //Contracredito
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, area 
            FROM ccpet_traslados 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND tipo = 'R'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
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
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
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
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
            GROUP BY det.cuentap, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuentap ASC";
            $arrOrdenPagos = $con->select_all($sql);

            //Nomina
            $sql = "SELECT DISTINCT 
            HD.cuenta, 
            HD.fuente, 
            HD.seccion_presupuestal, 
            HD.vigencia_gasto, 
            HD.medio_pago
            FROM humnom_presupuestal AS HD, humnomina_aprobado AS HN 
            WHERE HN.id_nom = HD.id_nom AND HN.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND HN.estado!='N' AND HD.estado='P' AND HD.bpin = '' 
            $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
            GROUP BY HD.cuenta, HD.fuente, HD.seccion_presupuestal, HD.vigencia_gasto, HD.medio_pago 
            ORDER BY HD.cuenta ASC";
            $arrNomina = $con->select_all($sql);

            /* Egresos */
            //Egresos orden pago
            $sql = "SELECT DISTINCT 
            TD.cuentap as cuenta, 
            TD.fuente, 
            TD.seccion_presupuestal, 
            TD.codigo_vigenciag as vigencia_gasto, 
            TD.medio_pago, 
            TD.area 
            FROM tesoordenpago_det AS TD, tesoegresos AS TE 
            WHERE (TD.vigencia = '$intVigenciaInicial' OR TD.vigencia = '$intVigenciaFinal') 
            AND TE.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TE.estado != 'N' AND TE.estado != 'R' AND TD.bpim = '' 
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
            GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.codigo_vigenciag, TD.medio_pago, TD.area 
            ORDER BY TD.cuentap ASC";
            $arrEgresos = $con->select_all($sql);

            //Egresos nomina
            $sql = "SELECT DISTINCT TD.cuentap as cuenta, TD.fuente, TD.seccion_presupuestal, TD.vigencia_gasto, TD.medio_pago
            FROM tesoegresosnomina_det AS TD, tesoegresosnomina AS TE 
            WHERE (TE.vigencia = '$intVigenciaInicial' OR TE.vigencia = '$intVigenciaFinal')  AND TE.fecha 
            BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND TD.id_egreso = TE.id_egreso AND TE.estado = 'S'  AND TD.bpin = '' 
            AND NOT(TD.tipo='SE' OR TD.tipo='PE' OR TD.tipo='DS' OR TD.tipo='RE' OR TD.tipo='FS')
            $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
            GROUP BY TD.cuentap, TD.fuente, TD.seccion_presupuestal, TD.vigencia_gasto, TD.medio_pago 
            ORDER BY TD.cuentap ASC ";
            $arrEgresosNomina = $con->select_all($sql);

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
            return $arrCuentasFinal;
        }
    }
?>
