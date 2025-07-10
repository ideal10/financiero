<?php
    class EjecucionGastosPtto extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function reporte(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/gastos"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de gastos";
                $data['modulo'] = "ccpet";
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_ptto.js";
                $this->view->getView($this,"ejecucion-gastos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getDatos(){
            if(!empty($_SESSION)){
                $arrData = [
                    "dependencias"=>getSeccionesPresupuestales(),
                    "tipos"=>getTiposGastosCcpet(),
                    "fuentes"=>getFuentesCcpet(),
                    "areas"=>getAreasPlaneacion(),
                    "secciones"=>getBases()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function generar(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrSecciones = json_decode($_POST['secciones'],true);
                    $arrFuentes = json_decode($_POST['fuentes'],true);
                    $arrDependencias = json_decode($_POST['dependencias'],true);
                    $arrTipos = json_decode($_POST['tipos'],true);
                    $arrVigencias = json_decode($_POST['vigencias'],true);
                    $arrAreas = json_decode($_POST['areas'],true);   
                    $strSituacion = strClean($_POST['situacion']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $request = $this->getReporte($strFechaInicial,$strFechaFinal,$strSituacion,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos,$arrAreas);
                    $html = $this->getHtml($request);
                    $arrResponse = ["datos"=>$request,"html"=>$html];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getHtml($arrSecciones){
            $arrFuentes = getFuentesCcpet();
            $html="";
            foreach ($arrSecciones as $seccion) {
                $dependencias = $seccion['dependencias'];
                $html.='
                    <tr class="bg-secondary fw-bold" ><td colspan="42">Sección: '.$seccion['codigo']." - ".$seccion['nombre'].'</td></tr>
                    <tr class="text-center bg-blue-water fw-bold">
                        <td>Rubro</td>
                        <td>Descripción</td>
                        <td>Sector</td>
                        <td>Programa</td>
                        <td>Producto</td>
                        <td>Fuente</td>
                        <td>Situación</td>
                        <td>Inicial</td>
                        <td>Adición anterior</td>
                        <td>Adición actual</td>
                        <td>Reducción anterior</td>
                        <td>Reducción actual</td>
                        <td>Crédito anterior</td>
                        <td>Crédito actual</td>
                        <td>Contracrédito anterior</td>
                        <td>Contracrédito actual</td>
                        <td>Disponibilidad anterior</td>
                        <td>Liberación de disponibilidad anterior</td>
                        <td>Disponibilidad actual</td>
                        <td>Liberación de disponibilidad actual</td>
                        <td>Total disponibilidad</td>
                        <td>Definitivo</td>
                        <td>%</td>
                        <td>Saldo por apropiar</td>
                        <td>Compromiso anterior</td>
                        <td>Liberación de compromiso anterior</td>
                        <td>Compromiso actual</td>
                        <td>Liberación de compromiso actual</td>
                        <td>Total compromisos</td>
                        <td>Total liberación de compromisos</td>
                        <td>Compromisos definitivo</td>
                        <td>Saldo por comprometer</td>
                        <td>%</td>
                        <td>Obligaciones anteriores</td>
                        <td>Obligaciones actuales</td>
                        <td>Total obligaciones</td>
                        <td>Saldo compromisos por obligar</td>
                        <td>Pagos anteriores</td>
                        <td>Pagos actuales</td>
                        <td>Total pagos</td>
                        <td>Saldo</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $html.='<tr class="bg-secondary fw-bold" ><td colspan="46">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $areas = $dependencia['areas'];
                    foreach ($areas as $area) {
                        $html.='<tr class="bg-secondary fw-bold" ><td colspan="46">Area: '.$area['codigo']." - ".$area['nombre'].'</td></tr>';
                        $detalles = $area['detalle'];
                        foreach ($detalles as $detalle) {
                            $estilosTipo = $detalle['tipo'] =="C" ? "bg-white" : "bg-gray fw-bold";
                            $rubro = "";
                            $nombre = $detalle['nombre'];
                            $fuente ="";
                            $sector ="";
                            $programa="";
                            $producto="";
                            if($detalle['tipo']=="C"){
                                $fuente = array_values(array_filter($arrFuentes,function($e)use($detalle){return $detalle['fuente'] ==$e['codigo'];}))[0];
                                $fuente = $fuente['codigo']." - ".$fuente['nombre'];
                                if(isset($detalle['bpim'])){
                                    $sector =$detalle['sector'];
                                    $programa=$detalle['programa'];
                                    $producto=$detalle['producto'];
                                    $nombre = "$detalle[tipo_inversion]: $detalle[nombre]";
                                    $rubro = "$detalle[indicador]-$detalle[bpim]-$detalle[fuente]-$detalle[seccion_presupuestal]-$detalle[vigencia_gasto]";
                                }else{
                                    $rubro = $detalle['cuenta'];
                                }
                            }else{
                                $nombre = isset($detalle['tipo_inversion']) ? "$detalle[tipo_inversion]: $detalle[nombre]" : $nombre; 
                                $rubro = $detalle['codigo'];
                            }
                            $html.='
                                <tr class="'.$estilosTipo.'">
                                    <td class="text-start">'.$rubro.'</td>
                                    <td class="text-start">'.ucfirst(strtolower($nombre)).'</td>
                                    <td>'.$sector.'</td>
                                    <td>'.$programa.'</td>
                                    <td>'.$producto.'</td>
                                    <td>'.$fuente.'</td>
                                    <td>'.$detalle['medio_pago'].'</td>
                                    <td>'.formatNum($detalle['inicial']).'</td>
                                    <td>'.formatNum($detalle['adicion_anterior']).'</td>
                                    <td>'.formatNum($detalle['adicion']).'</td>
                                    <td>'.formatNum($detalle['reduccion_anterior']).'</td>
                                    <td>'.formatNum($detalle['reduccion']).'</td>
                                    <td>'.formatNum($detalle['credito_anterior']).'</td>
                                    <td>'.formatNum($detalle['credito']).'</td>
                                    <td>'.formatNum($detalle['contracredito_anterior']).'</td>
                                    <td>'.formatNum($detalle['contracredito']).'</td>
                                    <td>'.formatNum($detalle['disponibilidad_anterior']).'</td>
                                    <td>'.formatNum($detalle['disponibilidad_liberados_anterior']).'</td>
                                    <td>'.formatNum($detalle['disponibilidad']).'</td>
                                    <td>'.formatNum($detalle['disponibilidad_liberados']).'</td>
                                    <td>'.formatNum($detalle['total_disponibilidad']).'</td>
                                    <td>'.formatNum($detalle['definitivo']).'</td>
                                    <td>%</td>
                                    <td>Saldo por apropiar</td>
                                    <td>Compromiso anterior</td>
                                    <td>Liberación de compromiso anterior</td>
                                    <td>Compromiso actual</td>
                                    <td>Liberación de compromiso actual</td>
                                    <td>Total compromisos</td>
                                    <td>Total liberación de compromisos</td>
                                    <td>Compromisos definitivo</td>
                                    <td>Saldo por comprometer</td>
                                    <td>%</td>
                                    <td>Obligaciones anteriores</td>
                                    <td>Obligaciones actuales</td>
                                    <td>Total obligaciones</td>
                                    <td>Saldo compromisos por obligar</td>
                                    <td>Pagos anteriores</td>
                                    <td>Pagos actuales</td>
                                    <td>Total pagos</td>
                                    <td>Saldo</td>
                                </tr>
                            ';
                        }
                    }
                }
            }
            return $html;
        }
        public function getReporte($strFechaInicial,$strFechaFinal,$strSituacion,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos,$arrAreas){
            /*
             * Conexión a bases de datos
             */
            $arrDependenciasLoop = getSeccionesPresupuestales();
            $arrAreasLoop = getAreasPlaneacion();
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
            if(!empty($arrDependencias)){
                $arrTemp = [];
                foreach ($arrDependenciasLoop as $data) {
                    if(in_array("'$data[codigo]'",$arrDependencias)){$arrTemp[] = $data;}
                }
                $arrDependenciasLoop = $arrTemp;
            }
            if(!empty($arrAreas)){
                $arrTemp = [];
                foreach ($arrAreasLoop as $data) {
                    if(in_array("'$data[codigo]'",$arrAreas)){$arrTemp[] = $data;}
                }
                $arrAreasLoop = $arrTemp;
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
                "fecha_final_anterior"=>$strFechaFinalAnterior,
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

            /*
             * Consultas presupuestales
             */
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                foreach ($arrDependenciasLoop as &$dependencia) {
                    foreach ($arrAreasLoop as &$area) {
                        $arrFiltros['dependencia'] = "'$dependencia[codigo]'";
                        $arrFiltros['area'] = "'$area[codigo]'";
                        $arrDetalle = $this->filtrarCuentas($con,$arrFiltros);
                        $area['detalle'] = $arrDetalle;
                    }
                    $dependencia['areas'] = $arrAreasLoop;
                }
                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);
                $base['dependencias'] = $arrDependenciasLoop;
            }
            return $arrBases;
        }
        public function filtrarCuentas($con,$arrFiltros){
            $arrTipos = $arrFiltros['tipos'];
            $arrCuentas = [];
            $arrCuentasInversion = [];
            $arrCuentasFuncionamiento = [];
            if(count($arrTipos) == 1 && in_array("'2.3'",$arrTipos)){ 
                $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
            }
            if(!in_array("'2.3'",$arrTipos)){
                $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
            }
            if((count($arrTipos) > 1 || empty($arrTipos)) && in_array("'2.3'",$arrTipos)){
                $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
                $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
            }
            foreach ($arrCuentasFuncionamiento as $data) { $arrCuentas[]=$data; }
            foreach ($arrCuentasInversion as $data) { $arrCuentas[] = $data; }
            return $arrCuentas;
        }
        public function filtrarFuncionamiento($con,$arrFiltros){
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = $this->model->selectCuentas($con,$arrFiltros,"funcionamiento");
            $arrCuentasUsadas = $this->setCuentaDatos($arrBloqueCuentas,"funcionamiento");

            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"cuenta");
            $arrCuentasFinal = [];
            $arrTemp = [];
            $arrCuentas = getCuentasGastosCcpet();
            /* usort($arrCuentas, function($a, $b) {
                return version_compare($a['codigo'], $b['codigo']);
            }); */
            $total = count($arrCuentas);
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if($cuenta['tipo'] == "A"){
                    $totalCodigo = count(str_split($cuenta['codigo']));
                    $capturas = array_filter($arrCuentasUsadas,function($e)use($cuenta,$totalCodigo){
                        return $cuenta['codigo'] == substr($e['cuenta'],0,$totalCodigo);
                    });
                    if($cuenta['codigo']=="2.1.1.01.03.001"){dep($capturas);exit;}
                    if(!empty($capturas)){
                        foreach ($capturas as $captura) {
                            $cuenta['inicial']+=$captura['inicial'];
                            $cuenta['adicion']+=$captura['adicion'];
                            $cuenta['reduccion']+=$captura['reduccion'];
                            $cuenta['credito']+=$captura['credito'];
                            $cuenta['contracredito']+=$captura['contracredito'];
                            $cuenta['disponibilidad']+=$captura['disponibilidad'];
                            $cuenta['compromisos']+=$captura['compromisos'];
                            $cuenta['disponibilidad_liberados']+=$captura['disponibilidad_liberados'];
                            $cuenta['compromisos_liberados']+=$captura['compromisos_liberados'];
                            $cuenta['obligacion']+=$captura['obligacion'];
                            $cuenta['pagos']+=$captura['pagos'];

                            $cuenta['adicion_anterior']+=$captura['adicion_anterior'];
                            $cuenta['reduccion_anterior']+=$captura['reduccion_anterior'];
                            $cuenta['credito_anterior']+=$captura['credito_anterior'];
                            $cuenta['contracredito_anterior']+=$captura['contracredito_anterior'];
                            $cuenta['disponibilidad_anterior']+=$captura['disponibilidad_anterior'];
                            $cuenta['compromisos_anterior']+=$captura['compromisos_anterior'];
                            $cuenta['disponibilidad_liberados_anterior']+=$captura['disponibilidad_liberados_anterior'];
                            $cuenta['compromisos_liberados_anterior']+=$captura['compromisos_liberados_anterior'];
                            $cuenta['obligacion_anterior']+=$captura['obligacion_anterior'];
                            $cuenta['pagos_anterior']+=$captura['pagos_anterior'];
                        }
                        $totalDisponibilidad = $cuenta['disponibilidad']-$cuenta['disponibilidad_liberados'];
                        $totalCompromisos = $cuenta['compromisos']-$cuenta['compromisos_liberados'];
                        $definitivo = $cuenta['inicial']+$cuenta['adicion']-$cuenta['reduccion']+$cuenta['credito']-$captura['contracredito'];
                        $saldo = $definitivo-$totalCompromisos;
                        $cuenta['total_disponibilidad'] = $totalDisponibilidad;
                        $cuenta['total_compromisos'] = $totalCompromisos;
                        $cuenta['definitivo'] = $definitivo;
                        $cuenta['saldo'] = $saldo;
                        array_push($arrCuentasFinal,$cuenta);
                    }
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
            return $arrCuentasFinal;
        }
        public function filtrarInversion($con,$arrFiltros){
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrDatos = $this->model->selectCuentas($con,$arrFiltros,"inversion");
            $arrBloqueCuentas = $arrDatos['bloque'];
            $arrCuentasUsadas = $this->setCuentaDatos($arrBloqueCuentas,"inversion");
            $arrCuentas = $arrDatos['cuentas'];
            foreach ($arrBloqueCuentas as $cuentas) {
                foreach ($cuentas as $cuenta) {
                    $arrCuentasUsadas[] = $cuenta; 
                }
            }
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"indicador");
            $arrCuentasFinal = [];
            $arrTemp = [];
            $total = count($arrCuentas);
            
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if(isset($cuenta['tipo_inversion'])){
                    $totalCodigo = count(str_split($cuenta['codigo']));
                    $capturas = array_filter($arrCuentasUsadas,function($e)use($cuenta,$totalCodigo){
                        if($cuenta['tipo_inversion']=="subprograma"){
                            return substr($cuenta['codigo'],0,$totalCodigo-4) == substr($e['indicador'],0,$totalCodigo-4);
                        }else{
                            return $cuenta['codigo'] == substr($e['indicador'],0,$totalCodigo);
                        }
                    });
                    if(!empty($capturas)){
                        foreach ($capturas as $captura) {
                            $cuenta['inicial']+=$captura['inicial'];
                            $cuenta['adicion']+=$captura['adicion'];
                            $cuenta['reduccion']+=$captura['reduccion'];
                            $cuenta['credito']+=$captura['credito'];
                            $cuenta['contracredito']+=$captura['contracredito'];
                            $cuenta['disponibilidad']+=$captura['disponibilidad'];
                            $cuenta['compromisos']+=$captura['compromisos'];
                            $cuenta['disponibilidad_liberados']+=$captura['disponibilidad_liberados'];
                            $cuenta['compromisos_liberados']+=$captura['compromisos_liberados'];
                            $cuenta['obligacion']+=$captura['obligacion'];
                            $cuenta['pagos']+=$captura['pagos'];

                            $cuenta['adicion_anterior']+=$captura['adicion_anterior'];
                            $cuenta['reduccion_anterior']+=$captura['reduccion_anterior'];
                            $cuenta['credito_anterior']+=$captura['credito_anterior'];
                            $cuenta['contracredito_anterior']+=$captura['contracredito_anterior'];
                            $cuenta['disponibilidad_anterior']+=$captura['disponibilidad_anterior'];
                            $cuenta['compromisos_anterior']+=$captura['compromisos_anterior'];
                            $cuenta['disponibilidad_liberados_anterior']+=$captura['disponibilidad_liberados_anterior'];
                            $cuenta['compromisos_liberados_anterior']+=$captura['compromisos_liberados_anterior'];
                            $cuenta['obligacion_anterior']+=$captura['obligacion_anterior'];
                            $cuenta['pagos_anterior']+=$captura['pagos_anterior'];
                        }
                        array_push($arrCuentasFinal,$cuenta);
                    }
                }
                if($cuenta['tipo_inversion'] == "programatico" && in_array($cuenta['codigo'],$arrTempCuentasUsadas)){
                    $cuentas = array_filter($arrCuentasUsadas,function($e)use($cuenta){return $e['indicador'] == $cuenta['codigo'];});
                    foreach ($cuentas as $usada) {
                        $flag = empty(array_filter($arrCuentasFinal,function($e)use($usada){
                            return $e['bpim']== $usada['bpim']
                            && $e['indicador']== $usada['indicador'] 
                            && $e['fuente']== $usada['fuente'] 
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['vigencia_gasto']== $usada['vigencia_gasto']
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['medio_pago']== $usada['medio_pago']
                            && $e['area']== $usada['area'];
                        }));
                        if($flag){
                            $usada['tipo'] ="C";
                            $usada['sector'] = $cuenta['sector'];
                            $usada['programa'] = $cuenta['programa'];
                            $usada['producto'] = $cuenta['producto'];
                            $usada['tipo_inversion'] = "proyecto";
                            array_push($arrCuentasFinal,$usada);
                        }
                    }
                }
            }
            return $arrCuentasFinal;
        }
        public function filtrarCuentasValores($arrData,$cuenta,$tipo){
            $arrCuentas = array_filter($arrData,function($e)use($cuenta,$tipo){
                if($tipo == "funcionamiento"){
                    return $e['cuenta'] == $cuenta['cuenta'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                    && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'] && $e['area'] == $cuenta['area'];
                }else{
                    return $e['bpim'] == $cuenta['bpim'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                    && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'] && $e['area'] == $cuenta['area']
                    && $e['indicador'] == $cuenta['indicador'];
                }
            });
            return $arrCuentas;
        }
        public function setCuentaDatos($arrBloqueCuentas,$tipo){
            $arrCuentasUsadas = [];
            dep($arrBloqueCuentas);exit;
            foreach ($arrBloqueCuentas as $cuentas) {
                //$datos = $arrBloqueCuentas[$cuentas];
                foreach ($cuentas as $cuenta) {
                    $inicial = 0;
                    //Periodo actual
                    $adicion = 0;
                    $reduccion = 0;
                    $credito = 0;
                    $contracredito = 0;
                    $disponibilidad = 0;
                    $compromisos = 0;
                    $disponibilidadLiberados=0;
                    $compromisosLiberados = 0;
                    $obligacion = 0;
                    $pagos = 0;

                    //Periodo actual
                    $adicionAnterior = 0;
                    $reduccionAnterior = 0;
                    $creditoAnterior = 0;
                    $contracreditoAnterior = 0;
                    $disponibilidadAnterior = 0;
                    $compromisosAnterior = 0;
                    $disponibilidadLiberadosAnterior=0;
                    $compromisosLiberadosAnterior = 0;
                    $obligacionAnterior = 0;
                    $pagosAnterior = 0;

                    $arrInicial = $this->filtrarCuentasValores($arrBloqueCuentas['inicial'],$cuenta,$tipo);
                    $arrAdicion = $this->filtrarCuentasValores($arrBloqueCuentas['adicion'],$cuenta,$tipo);
                    $arrReduccion = $this->filtrarCuentasValores($arrBloqueCuentas['reduccion'],$cuenta,$tipo);
                    $arrCredito = $this->filtrarCuentasValores($arrBloqueCuentas['creditos'],$cuenta,$tipo);
                    $arrContracredito = $this->filtrarCuentasValores($arrBloqueCuentas['contracreditos'],$cuenta,$tipo);
                    $arrDisponibilidad = $this->filtrarCuentasValores($arrBloqueCuentas['disponibilidad'],$cuenta,$tipo);
                    $arrCompromisos = $this->filtrarCuentasValores($arrBloqueCuentas['compromisos'],$cuenta,$tipo);
                    $arrDisponibilidadLiberados = $this->filtrarCuentasValores($arrBloqueCuentas['disponibilidad_liberados'],$cuenta,$tipo);
                    $arrCompromisosLiberados = $this->filtrarCuentasValores($arrBloqueCuentas['compromisos_liberados'],$cuenta,$tipo);
                    $arrObligaciones = $this->filtrarCuentasValores($arrBloqueCuentas['obligaciones'],$cuenta,$tipo);
                    $arrPagos = $this->filtrarCuentasValores($arrBloqueCuentas['egresos'],$cuenta,$tipo);

                    $arrAdicionAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['adicion_anterior'],$cuenta,$tipo);
                    $arrReduccionAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['reduccion_anterior'],$cuenta,$tipo);
                    $arrCreditoAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['creditos_anterior'],$cuenta,$tipo);
                    $arrContracreditoAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['contracreditos_anterior'],$cuenta,$tipo);
                    $arrDisponibilidadAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['disponibilidad_anterior'],$cuenta,$tipo);
                    $arrCompromisosAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['compromisos_anterior'],$cuenta,$tipo);
                    $arrDisponibilidadLiberadosAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['disponibilidad_liberados_anterior'],$cuenta,$tipo);
                    $arrCompromisosLiberadosAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['compromisos_liberados_anterior'],$cuenta,$tipo);
                    $arrObligacionesAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['obligaciones_anterior'],$cuenta,$tipo);
                    $arrPagosAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['egresos_anterior'],$cuenta,$tipo);

                    foreach ($arrInicial as $dato) {
                        if(isset($dato['bpim'])){
                            if($dato['medio_pago'] == "CSF"){
                                $inicial += round($dato['valorcsf']);
                            }else{
                                $inicial += round($dato['valorssf']);
                            }
                        }else{
                            $inicial += round($dato['valor']);
                        }
                    }
                    foreach ($arrAdicion as $dato) {$adicion += round($dato['valor']);}
                    foreach ($arrReduccion as $dato) {$reduccion += round($dato['valor']);}
                    foreach ($arrCredito as $dato) {$credito += round($dato['valor']);}
                    foreach ($arrContracredito as $dato) {$contracredito += round($dato['valor']);}
                    foreach ($arrDisponibilidad as $dato) {$disponibilidad += round($dato['valor']);}
                    foreach ($arrCompromisos as $dato) {$compromisos += round($dato['valor']);}
                    foreach ($arrDisponibilidadLiberados as $dato) {$disponibilidadLiberados += round($dato['valor']);}
                    foreach ($arrCompromisosLiberados as $dato) {$compromisosLiberados += round($dato['valor']);}
                    foreach ($arrObligaciones as $dato) {$obligacion += round($dato['valor']);}
                    foreach ($arrPagos as $dato) {$pagos += round($dato['valor']);}

                    foreach ($arrAdicionAnterior as $dato) {$adicionAnterior += round($dato['valor']);}
                    foreach ($arrReduccionAnterior as $dato) {$reduccionAnterior += round($dato['valor']);}
                    foreach ($arrCreditoAnterior as $dato) {$creditoAnterior += round($dato['valor']);}
                    foreach ($arrContracreditoAnterior as $dato) {$contracreditoAnterior += round($dato['valor']);}
                    foreach ($arrDisponibilidadAnterior as $dato) {$disponibilidadAnterior += round($dato['valor']);}
                    foreach ($arrCompromisosAnterior as $dato) {$compromisosAnterior += round($dato['valor']);}
                    foreach ($arrDisponibilidadLiberadosAnterior as $dato) {$disponibilidadLiberadosAnterior += round($dato['valor']);}
                    foreach ($arrCompromisosLiberadosAnterior as $dato) {$compromisosLiberadosAnterior += round($dato['valor']);}
                    foreach ($arrObligacionesAnterior as $dato) {$obligacionAnterior += round($dato['valor']);}
                    foreach ($arrPagosAnterior as $dato) {$pagosAnterior += round($dato['valor']);}

                    $cuenta['inicial'] = $inicial;
                    $cuenta['adicion'] = $adicion;
                    $cuenta['reduccion'] = $reduccion;
                    $cuenta['credito'] = $credito;
                    $cuenta['contracredito'] = $contracredito;
                    $cuenta['disponibilidad'] = $disponibilidad;
                    $cuenta['compromisos'] = $compromisos;
                    $cuenta['disponibilidad_liberados'] = $disponibilidadLiberados;
                    $cuenta['compromisos_liberados'] = $compromisosLiberados;
                    $cuenta['obligacion'] = $obligacion;
                    $cuenta['pagos'] = $pagos;

                    $cuenta['adicion_anterior'] = $adicionAnterior;
                    $cuenta['reduccion_anterior'] = $reduccionAnterior;
                    $cuenta['credito_anterior'] = $creditoAnterior;
                    $cuenta['contracredito_anterior'] = $contracreditoAnterior;
                    $cuenta['disponibilidad_anterior'] = $disponibilidadAnterior;
                    $cuenta['compromisos_anterior'] = $compromisosAnterior;
                    $cuenta['disponibilidad_liberados_anterior'] = $disponibilidadLiberadosAnterior;
                    $cuenta['compromisos_liberados_anterior'] = $compromisosLiberadosAnterior;
                    $cuenta['obligacion_anterior'] = $obligacionAnterior;
                    $cuenta['pagos_anterior'] = $pagosAnterior;
                    
                    $totalDisponibilidad = $disponibilidad-$disponibilidadLiberados;
                    $totalCompromisos = $compromisos-$compromisosLiberados;

                    $definitivo = $inicial+$adicion-$reduccion+$credito-$contracredito;
                    $saldo = $definitivo-$totalCompromisos;

                    $cuenta['total_disponibilidad'] = $totalDisponibilidad;
                    $cuenta['total_compromisos'] = $totalCompromisos;
                    $cuenta['definitivo'] = $definitivo;
                    $cuenta['saldo'] = $saldo;
                    array_push($arrCuentasUsadas,$cuenta);
                }
            }
            return $arrCuentasUsadas;
        }
        
    }
?>
