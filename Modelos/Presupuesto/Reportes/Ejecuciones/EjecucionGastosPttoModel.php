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
                $base['con'] = $con;
            }
            unset($base);

            /*
             * Condiciones de búsqueda
             */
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
            $arrCuentas = $this->filtrarCuentas($intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal);

            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $arrdetalle=[];
                $intValorInicial = 0;
                foreach ($arrCuentas as &$cuenta) {
                    $inicial = 0;
                    $adicion = 0;
                    $reduccion = 0;
                    $credito = 0;
                    $contracredito = 0;
                    $disponibilidad = 0;
                    /*
                    * Consultas de funcionamiento
                    */
                    $arrInicial = $this->selectInicial($intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaInicial,$strFuenteInicial,$strSituacion);
                    $arrAdicion = $this->selectAdicion($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrReduccion = $this->selectReduccion($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);
                    $arrCredito = $this->selectTraslado($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,"C");
                    $arrContracredito = $this->selectTraslado($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,"R");
                    $arrDisponibilidad = $this->selectDisponibilidad($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion);

                    if($cuenta['tipo']=="A"){
                        foreach ($arrInicial as $dato) {$inicial += $dato['valor'];}
                        foreach ($arrAdicion as $dato) {$adicion += $dato['valor'];}
                        foreach ($arrReduccion as $dato) {$reduccion += $dato['valor'];}
                        foreach ($arrCredito as $dato) {$credito += $dato['valor'];}
                        foreach ($arrContracredito as $dato) {$contracredito += $dato['valor'];}
                        foreach ($arrDisponibilidad as $dato) {$disponibilidad += $dato['valor'];}
                        $cuenta['inicial'] = $inicial;
                        $cuenta['adicion'] = $adicion;
                        $cuenta['reduccion'] = $reduccion;
                        $cuenta['credito'] = $credito;
                        $cuenta['contracredito'] = $contracredito;
                        $cuenta['disponibilidad'] = $disponibilidad;
                        $cuenta['definitivo'] = $inicial+$adicion-$reduccion+$credito-$contracredito;
                        array_push($arrdetalle,$cuenta);
                    }else if($cuenta['tipo']=="C"){
                        if($cuenta['codigo']=="2.1.1.01.02.003"){
                            dep($arrInicial);exit;
                        }
                    }

                }
                unset($base['con']);
                $base['detalle'] = $arrdetalle;
            }
            dep($arrBases);exit;
        } 
        private function selectInicial($intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaInicial,$strFuenteInicial,$strSituacion){
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, SUM(valor) as valor, area 
            FROM ccpetinicialgastosfun 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND cuenta LIKE '$cuenta[codigo]%' 
            $strDependenciaInicial $strVigenciaInicial $strFuenteInicial $strSituacion
            GROUP BY cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, area 
            ORDER BY cuenta ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        private function selectAdicion($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
            FROM ccpet_adiciones 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta LIKE '$cuenta[codigo]%' 
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        private function selectReduccion($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
            FROM ccpet_reducciones 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta LIKE '$cuenta[codigo]%' 
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        private function selectTraslado($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion,$tipo){
            $sql = "SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag as vigencia_gasto, medio_pago, SUM(valor) as valor, area 
            FROM ccpet_traslados 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') AND tipo = '$tipo'
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta LIKE '$cuenta[codigo]%' 
            $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion 
            GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, area 
            ORDER BY cuenta ASC";
            $request = $this->select_all($sql);
            return $request;
        }
        private function selectDisponibilidad($strFechaInicial,$strFechaFinal,$intVigenciaInicial,$intVigenciaFinal,$cuenta,$strDependenciaInicial,$strVigenciaOtro,$strFuenteInicial,$strSituacion){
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
            AND cab.tipo_mov = '201' AND det.tipo_mov = '201' AND det.bpim = ''
            AND det.cuenta LIKE '$cuenta[codigo]%' $strDependenciaInicial $strVigenciaOtro $strFuenteInicial $strSituacion
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.codigo_vigenciag, det.medio_pago, det.area 
            ORDER BY det.cuenta ASC";
            $request = $this->select_all($sql);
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
                $rev = $this->select($sql)['valor'];
                $data['valor'] = round($data['valor']) - round($rev);
            }
            return $request;
        }
        private function filtrarCuentas($intVigenciaInicial,$intVigenciaFinal,$strFechaInicial,$strFechaFinal){
            $arrCuentas = getCuentasGastosCcpet();
            //Inicial
            $sql ="SELECT cuenta FROM ccpetinicialgastosfun 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            ORDER BY cuenta ASC";
            $arrInicial = $this->select_all($sql);

            //Adicion
            $sql = "SELECT cuenta FROM ccpet_adiciones 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta like '2%' ORDER BY cuenta ASC";
            $arrAdicion = $this->select_all($sql);

            //Reduccion
            $sql = "SELECT cuenta FROM ccpet_reducciones 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND cuenta like '2%' ORDER BY cuenta ASC";
            $arrReduccion = $this->select_all($sql);

            //Credito
            $sql = "SELECT cuenta FROM ccpet_traslados 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND tipo='C' AND cuenta like '2%' ORDER BY cuenta ASC";
            $arrCreditos = $this->select_all($sql);

            //Contracredito
            $sql = "SELECT cuenta FROM ccpet_traslados 
            WHERE (vigencia = '$intVigenciaInicial' OR vigencia = '$intVigenciaFinal') 
            AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal' AND tipo='R' AND cuenta like '2%'ORDER BY cuenta ASC";
            $arrContraCreditos = $this->select_all($sql);

            $arrBloqueCuentas = [$arrInicial,$arrAdicion,$arrReduccion,$arrCreditos,$arrContraCreditos];
            $arrCuentasUsadas = [];
            foreach ($arrBloqueCuentas as $cuentas) {
                foreach ($cuentas as $cuenta) {
                    array_push($arrCuentasUsadas,$cuenta['cuenta']);
                }
            }
            $arrCuentasUsadas = array_filter(array_unique($arrCuentasUsadas),function($e){return $e!="";});
            $total = count($arrCuentas);
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if($cuenta['tipo'] == "C" && !in_array($cuenta['codigo'],$arrCuentasUsadas)){
                    unset($arrCuentas[$i]);
                }
            }
            return $arrCuentas;
        }
    }
?>
