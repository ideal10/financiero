<?php
    class EjecucionIngresosPtto extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function reporte(){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/ingresos"],
                    "excel" => ["mostrar"=>true,"funcion"=>"isModalExcel = true"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de ingresos";
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_ingresos_ptto.js";
                $this->view->getView($this,"ejecucion-ingresos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r")){
                $entidad = configBasica();
                $intTipo = intval($_POST['tipo']);
                $data['titulo_pagina'] = "REPORTE EJECUCIÓN PRESUPUESTAL DE INGRESOS";
                $data['modulo'] = "PRESUPUESTO - $entidad[razonsocial]";
                $data['objeto'] = $this;
                if($intTipo == 1){
                    $data['nombre_archivo'] ="reporte_ejecucion_ingresos_general_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                    $this->view->getView($this,"ejecucion-ingresos-ptto-excel-general",$data);
                }else{
                    $data['nombre_archivo'] ="reporte_ejecucion_ingresos_detallado_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                    $this->view->getView($this,"ejecucion-ingresos-ptto-excel-detallado",$data);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r")){
                $arrData = [
                    "dependencias"=>$this->model->selectSeccionesPresupuestales(),
                    "fuentes"=>getFuentesCcpet(),
                    "secciones"=>getBases(),
                    "clasificadores"=>$this->model->selectClasificadores()
                ];
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCuentasCcpet(){
            if(checkPermiso("r")){
                if($_POST){
                    $tipo = strClean($_POST['tipo']);
                    $request = getArbolCuentasGastos($tipo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r")){
                if($_POST){
                    $arrSecciones = json_decode($_POST['secciones'],true);
                    $arrFuentes = json_decode($_POST['fuentes'],true);
                    $arrDependencias = json_decode($_POST['dependencias'],true);
                    $arrClasificadores = json_decode($_POST['clasificadores'],true);
                    $arrTipos = json_decode($_POST['tipos'],true);
                    $arrVigencias = json_decode($_POST['vigencias'],true);
                    $arrAreas = json_decode($_POST['areas'],true);   
                    $strSituacion = strClean($_POST['situacion']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCuentaInicial = strClean($_POST['cuenta_inicial']);
                    $strCuentaFinal = strClean($_POST['cuenta_final']);
                    $request = $this->getReporte(
                        $strFechaInicial,
                        $strFechaFinal,
                        $strSituacion,
                        $arrSecciones,
                        $arrDependencias,
                        $arrFuentes,
                        $arrVigencias,
                        $arrTipos,
                        $arrAreas,
                        $arrClasificadores,
                        $strCuentaInicial,
                        $strCuentaFinal,
                    );
                    $html = $this->getHtml($request);
                    $arrResponse = ["datos"=>$request,"html"=>$html];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        private function getHtml($arrDatos){
            $colspan=10;
            $arrSecciones = $arrDatos['datos'];
            $arrFuentes = getFuentesCcpet();
            $html='
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center bg-blue-water"><th colspan="'.$colspan.'">Ejecución presupuestal de ingresos</th></tr>
                    <tr class="text-center bg-blue-water">
                        <th>Rubro</th>
                        <th>Descripción</th>
                        <th>Inicial</th>
                        <th>Adición</th>
                        <th>Reducción</th>
                        <th>Definitivo</th>
                        <th>Recaudo</th>
                        <th>Saldo por recaudar</th>
                        <th>En ejecución %</th>
                    </tr>
            ';
            $htmlBody="";
            foreach ($arrSecciones as $seccion) {
                $dependencias = $seccion['dependencias'];
                $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Sección: '.$seccion['codigo']." - ".$seccion['nombre'].'</td></tr>';
                $htmlBody.='
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total ingresos</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['recaudo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['resumen']['saldo'],2).'</td>
                        <td class="text-center">'.$seccion['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $htmlBody.='
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total ingresos</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['recaudo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['resumen']['saldo'],2).'</td>
                            <td class="text-center">'.$dependencia['resumen']['porcentaje_ejecucion'].'</td>
                        </tr>
                    ';
                    $detalles = $dependencia['detalle'];

                    foreach ($detalles as $detalle) {
                        $estilosTipo = $detalle['tipo'] =="C" ? "bg-white cursor-pointer" : "bg-gray text-black-light fw-bold";
                        $nombre = $detalle['nombre'];
                        $fuente ="";
                        $auxiliar ="";

                        if($detalle['tipo']=="C"){
                            $fuente = array_values(array_filter($arrFuentes,function($e)use($detalle){return $detalle['fuente'] ==$e['codigo'];}))[0];
                            $fuente = $fuente['codigo']." - ".$fuente['nombre'];
                            $nombre = $nombre." - ".$fuente;
                            $auxiliar = 'ondblclick="mypop=window.open('."'".$detalle['auxiliar']."'".','."''".','."''".');mypop.focus();"';
                        }

                        $copiar = $detalle['tipo']=="C" ? 
                        '<button type="button"  onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="btn btn-primary">copiar</button>' 
                        : "";

                        if($this->validarPresupuesto($detalle['definitivo'])){$resaltar = 'bg-warning';}
                        $htmlBody.='
                            <tr onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="'.$estilosTipo.' '.$resaltar.'" '.$auxiliar.'>
                                <td class="text-start">
                                    <div class="d-flex gap-1 align-items-center">
                                        '.$copiar.'
                                        '.$detalle['rubro'].'
                                    </div>
                                </td>
                                <td class="text-start">'.$nombre.'</td>
                                <td class="text-right">'.formatNum($detalle['inicial'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_adicion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_reduccion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['definitivo'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['recaudo'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo'],2).'</td>
                                <td class="text-center">'.$detalle['porcentaje_ejecucion'].'</td>
                            </tr>
                        ';
                    }
                }
            }

            $html.='</thead>
                <tbody>
                    <tr class="bg-blue-water" ><td colspan="'.$colspan.'">Total general</td></tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total ingresos</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['recaudo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['resumen']['saldo'],2).'</td>
                        <td class="text-center">'.$arrDatos['resumen']['porcentaje_ejecucion'].'</td>
                    </tr>
                '.$htmlBody.'
                </tbody>
            </table>';
            return $html;
        }

        private function getReporte($strFechaInicial,$strFechaFinal,$strSituacion,$arrSecciones,$arrDependencias,$arrFuentes,$arrVigencias,$arrTipos,$arrAreas,$arrClasificadores,$strCuentaInicial,$strCuentaFinal){
            /*
             * Conexión a bases de datos
             */
            $nombresMeses = [
                "January" => "Enero",
                "February" => "Febrero",
                "March" => "Marzo",
                "April" => "Abril",
                "May" => "Mayo",
                "June" => "Junio",
                "July" => "Julio",
                "August" => "Agosto",
                "September" => "Septiembre",
                "October" => "Octubre",
                "November" => "Noviembre",
                "December" => "Diciembre"
            ];


            $arrMeses = [];
            $fecha = new DateTime ($strFechaInicial);
            $fechaFinal = new Datetime ($strFechaFinal);

            while( $fecha <= $fechaFinal){

                $mesInicio = clone $fecha ;
                $mesFin = clone $fecha;

                $mesInicio -> modify ('first day of this month');
                $mesFin-> modify('last day of this month');

                if ($fecha->format("Y-m") == $fechaFinal->format("Y-m")) {
                    $mesFin = clone $fechaFinal;
                }

                if ($fecha->format("Y-m") == (new DateTime($strFechaInicial))->format("Y-m")) {
                    $mesInicio = new DateTime($strFechaInicial);
                }

                $arrMeses[] = [
                    "nombre"=>$nombresMeses[$fecha ->format("F")],
                    "fecha_inicial"=> $mesInicio ->format("Y-m-d"),
                    "fecha_final"=> $mesFin ->format("Y-m-d")
                ];

                $fecha->modify('first day of next month');
    
                
            }
            

            $arrClasificadores = $this->model->selectClasificadores("det",$arrClasificadores);
            $arrDependenciasLoop = $this->model->selectSeccionesPresupuestales();
            $arrBases = getBases();
            $arrBasesTemp = [];
            if(!empty($arrSecciones)){
                foreach ($arrSecciones as $seccion) {
                    $base = array_values(array_filter($arrBases,function($e)use($seccion){ return $seccion == "'$e[codigo]'"; }))[0];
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
            
            /*
             * Condiciones de búsqueda
             */
            $intVigenciaInicial = explode("-",$strFechaInicial)[0];
            $intVigenciaFinal = explode("-",$strFechaFinal)[0];
            $arrFiltros = [
                "fecha_inicial"=>$strFechaInicial,
                "fecha_final"=>$strFechaFinal,
                "fecha_inicial_formato"=>date_format(date_create($strFechaInicial),"d/m/Y"),
                "fecha_final_formato"=>date_format(date_create($strFechaFinal),"d/m/Y"),
                "vigencia_inicial"=>$intVigenciaInicial,
                "vigencia_final"=>$intVigenciaFinal,
                "medio_pago"=>$strSituacion,
                "dependencias"=>$arrDependencias,
                "fuentes"=>$arrFuentes,
                "vigencias"=>$arrVigencias,
                "tipos"=>$arrTipos,
                "areas"=>$arrAreas,
                "clasificadores"=>$arrClasificadores,
                "cuenta_inicial"=>$strCuentaInicial,
                "cuenta_final"=>$strCuentaFinal
            ];
            /*
             * Consultas presupuestales
             */
            $arrGeneralBaseResumen = [];
            $arrDatosMensuales = [];
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $arrGeneralResumen = [];
                $arrDependenciasBase = array_filter($arrDependenciasLoop,function($e) use($base){return $base['codigo'] == $e['unidad'];});
                foreach ($arrDependenciasBase as &$dependencia) {
                    $arrFiltros['dependencia'] = "'$dependencia[codigo]'";
                    $arrDetalle = $this->filtrarCuentas($con,$arrFiltros);
                    $dependencia['resumen'] = $this->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                    $dependencia['detalle'] = $arrDetalle;
                    $arrGeneralResumen[] = $dependencia['resumen'];

                    foreach ($arrMeses as $meses) {
                        $arrFiltros['fecha_inicial'] = $meses['fecha_inicial'];
                        $arrFiltros['fecha_final'] = $meses['fecha_final'];

                        $arrDetalle = $this->filtrarCuentas($con,$arrFiltros);
                        $meses['resumen'] = $this->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                        $arrDatosMensuales[] = $meses;    
                    }

                }
                
                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);

                $base['resumen'] = $this->setCuentaGeneralDatos($arrGeneralResumen,"general");
                $base['dependencias'] = $arrDependenciasBase;
                $arrGeneralBaseResumen[] = $base['resumen'];
            }

            $arrData = [
                "datos"=>$arrBases,
                "datosMensuales"=>$arrDatosMensuales,
                "resumen"=>$this->setCuentaGeneralDatos($arrGeneralBaseResumen,"general"),
            ];
            return $arrData;
        }

        public function validarPresupuesto($definitivo){
            $flag=false;
            if($definitivo < 0){
                $flag = true;
            }
            return $flag;
        }

        private function filtrarCuentas($con,$arrFiltros){
            $parametrosRubro = getPttoParametroRubro('ingreso');

            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = $this->model->selectCuentas($con,$arrFiltros,"funcionamiento");
            $arrCuentasUsadas = $this->setCuentaDatos($arrFiltros['cuenta_inicial'],$arrFiltros['cuenta_final'],$arrBloqueCuentas,$arrFiltros['clasificadores'],"funcionamiento");

            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"cuenta");
            $arrCuentasFinal = [];
            $arrTemp = [];
            $arrCuentas = getPttoCuentasIngresos();
            $total = count($arrCuentas);

            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if($cuenta['tipo'] == "A"){
                    $totalCodigo = count(str_split($cuenta['codigo']));
                    $cuenta['longitud'] = $totalCodigo;
                    
                    $capturas = array_filter($arrCuentasUsadas,function($e)use($cuenta,$totalCodigo){
                        return $cuenta['codigo'] == substr($e['cuenta'],0,$totalCodigo);
                    });
                    if(!empty($capturas)){
                        $cuenta['rubro'] = $cuenta['codigo'];
                        $cuenta = $this->setCuentaMayorDatos($cuenta,$capturas);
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
                            && $e['medio_pago']== $usada['medio_pago'];
                        }));

                        if($flag){
                            if(!empty($parametrosRubro)){
                                $arrRubro = $usada;
                                $arrRubro['dependencia'] = $usada['seccion_presupuestal'];
                                $rubro = getPttoRubroFormato($parametrosRubro,$arrRubro);
                            }else{
                                $rubro = "$usada[cuenta]-$usada[fuente]";
                            }   

                            $cpc = isset($usada['cpc']) && $usada['cpc'] != "" ? "-".$usada['cpc'] : "";
                            $cta = str_replace("-","_",$usada['cuenta']); 

                            $rubroOriginal = "$usada[cuenta]-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]-$usada[cpc]";
                            $rubroAuxiliar = "$cta-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]-$usada[cpc]";

                            $rubroOriginal = "$usada[cuenta]-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]-$usada[cpc]";
                            $auxiliar =URL."/presupuesto/reportes/auxiliar/ingresos";
                            $auxiliar.="?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroAuxiliar&tipo=rubro_ingreso";
                            
                            $rubro.= $cpc != "" ? "-".$cpc : "";
                            $usada['rubro'] = $rubro;
                            $usada['rubro_original'] = $rubroOriginal;
                            $usada['auxiliar'] = $auxiliar;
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

        private function filtrarCuentasValores($arrData,$cuenta,$tipo){
            $arrCuentas = array_filter($arrData,function($e)use($cuenta,$tipo){
                return $e['cuenta'] == $cuenta['cuenta'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'];
                
            });
            return $arrCuentas;
        }

        private function setCuentaGeneralDatos($arrDetalle,$tipo){
            $cuenta = [];
            if($tipo=="funcionamiento"){
                $arrGeneral = array_filter($arrDetalle,function($e){return $e['longitud'] == 1 && !isset($e['tipo_inversion']);});
            }else if($tipo=="general"){
                $arrGeneral = $arrDetalle;
            }
            foreach ($arrGeneral as $captura) {
                $cuenta['inicial']+=$captura['inicial'];
                $cuenta['adicion']+=$captura['adicion'];
                $cuenta['reduccion']+=$captura['reduccion'];
                $cuenta['recaudo']+=$captura['recaudo'];

                $cuenta['adicion_anterior']+=$captura['adicion_anterior'];
                $cuenta['reduccion_anterior']+=$captura['reduccion_anterior'];
                $cuenta['recaudo_anterior']+=$captura['recaudo_anterior'];
            }
            $cuenta = $this->setTotalyPorcentajes($cuenta);
            return $cuenta;
        }

        private function setCuentaMayorDatos($cuenta,$capturas){
            foreach ($capturas as $captura) {
                $cuenta['inicial']+=$captura['inicial'];
                $cuenta['adicion']+=$captura['adicion'];
                $cuenta['reduccion']+=$captura['reduccion'];
                $cuenta['recaudo']+=$captura['recaudo'];

                $cuenta['adicion_anterior']+=$captura['adicion_anterior'];
                $cuenta['reduccion_anterior']+=$captura['reduccion_anterior'];
                $cuenta['recaudo_anterior']+=$captura['recaudo_anterior'];
            }
            $cuenta = $this->setTotalyPorcentajes($cuenta);
            return $cuenta;
        }

        private function setCuentaDatos($strCuentaInicial,$strCuentaFinal,$arrBloqueCuentas,$arrClasificadores,$tipo){
            $arrCuentasUsadas = [];
            $arrCuentas = [];
            foreach ($arrBloqueCuentas as $cuentas) { 
                foreach ($cuentas as $cuenta) { 
                    if(!empty($arrClasificadores)){
                        foreach ($arrClasificadores as $clasificador) {
                            $arrClasificador = explode("-",$clasificador);
                            if(count($arrClasificador) == 2){
                                if($cuenta['cuenta'] == $arrClasificador[0] && $cuenta['fuente'] == $arrClasificador[1]){
                                    array_push($arrCuentas,$cuenta); 
                                }
                            }
                        }
                    }else{
                        array_push($arrCuentas,$cuenta); 
                    }
                } 
            }
            
            if($strCuentaInicial != "" || $strCuentaFinal != ""){
                $arrCuentaInicial = str_split($strCuentaInicial);
                $arrCuentaFinal = str_split($strCuentaFinal);
                $totalCuentaInicial = count($arrCuentaInicial);
                $totalCuentaFinal = count($arrCuentaFinal);
                $arrCuentas = array_filter($arrCuentas,function($e)use($strCuentaInicial,$strCuentaFinal,$totalCuentaInicial,$totalCuentaFinal){
                    return substr($e['cuenta'],0,$totalCuentaInicial) == $strCuentaInicial || substr($e['cuenta'],0,$totalCuentaFinal) == $strCuentaFinal;
                });
            }

            foreach ($arrCuentas as $cuenta) {
                $flag = boolval(empty($this->filtrarCuentasValores($arrCuentasUsadas,$cuenta,$tipo)) && $cuenta['fuente'] !="");
                if($flag){
                    $inicial = 0;
                    //Periodo actual
                    $adicion = 0;
                    $reduccion = 0;
                    $recaudo = 0;

                    //Periodo actual
                    $adicionAnterior = 0;
                    $reduccionAnterior = 0;
                    $recaudoAnterior = 0;

                    $arrInicial = $this->filtrarCuentasValores($arrBloqueCuentas['inicial'],$cuenta,$tipo);
                    $arrAdicion = $this->filtrarCuentasValores($arrBloqueCuentas['adicion'],$cuenta,$tipo);
                    $arrReduccion = $this->filtrarCuentasValores($arrBloqueCuentas['reduccion'],$cuenta,$tipo);
                    $arrRecaudo = $this->filtrarCuentasValores($arrBloqueCuentas['recaudo'],$cuenta,$tipo);

                    $arrRecaudoAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['recaudo_anterior'],$cuenta,$tipo);
                    $arrAdicionAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['adicion_anterior'],$cuenta,$tipo);
                    $arrReduccionAnterior = $this->filtrarCuentasValores($arrBloqueCuentas['reduccion_anterior'],$cuenta,$tipo);

                    foreach ($arrInicial as $dato) { $inicial += round($dato['valor'],2); }
                    foreach ($arrAdicion as $dato) {$adicion += round($dato['valor'],2);}
                    foreach ($arrReduccion as $dato) {$reduccion += round($dato['valor'],2);}
                    foreach ($arrRecaudo as $dato) {$recaudo += round($dato['valor'],2);}

                    foreach ($arrAdicionAnterior as $dato) {$adicionAnterior += round($dato['valor'],2);}
                    foreach ($arrReduccionAnterior as $dato) {$reduccionAnterior += round($dato['valor'],2);}
                    foreach ($arrRecaudoAnterior as $dato) {$recaudoAnterior += round($dato['valor'],2);}
                    
                    $cuenta['inicial'] = $inicial;
                    $cuenta['adicion'] = $adicion;
                    $cuenta['reduccion'] = $reduccion;
                    $cuenta['recaudo'] = $recaudo;

                    $cuenta['adicion_anterior'] = $adicionAnterior;
                    $cuenta['reduccion_anterior'] = $reduccionAnterior;
                    $cuenta['recaudo_anterior'] = $recaudoAnterior;

                    $cuenta = $this->setTotalyPorcentajes($cuenta);
                    if($cuenta['total']> 0){
                        array_push($arrCuentasUsadas,$cuenta);
                    }
                }
            }
            
            return $arrCuentasUsadas;
        }

        private function setTotalyPorcentajes($cuenta){
            $recaudo = $cuenta['recaudo'];
            $totalAdicion = $cuenta['adicion']+$cuenta['adicion_anterior'];
            $totalReduccion = $cuenta['reduccion']+$cuenta['reduccion_anterior'];
            $totalRecaudo = $recaudo+$cuenta['recaudo_anterior'];

            $definitivo = $cuenta['inicial']+$totalAdicion-$totalReduccion;
            $saldo = $definitivo-$recaudo;
            $porcentajeEjecucion =  $definitivo > 0 ? (round(($recaudo/$definitivo),2)*100)."%" : "0%";
            
            $total = $cuenta['inicial']+$cuenta['adicion']+$cuenta['reduccion']+$cuenta['adicion_anterior']+$cuenta['reduccion_anterior']+$recaudo+$cuenta['recaudo_anterior'];

            $cuenta['total'] = $total;
            $cuenta['total_adicion'] = $totalAdicion;
            $cuenta['total_reduccion'] = $totalReduccion;
            $cuenta['total_recaudo'] = $totalRecaudo;

            $cuenta['recaudo'] = $recaudo;
            $cuenta['saldo'] = $saldo;
            $cuenta['definitivo'] = $definitivo;
            $cuenta['porcentaje_ejecucion'] = $porcentajeEjecucion;
            return $cuenta;
        }
    }
?>
