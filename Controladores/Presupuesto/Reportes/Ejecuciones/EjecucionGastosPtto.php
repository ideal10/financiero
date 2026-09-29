<?php
    class EjecucionGastosPtto extends Controllers{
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
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/gastos"],
                    "excel" => ["mostrar"=>true,"funcion"=>"isModalExcel = true"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de gastos";
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_ptto.js";
                $this->view->getView($this,"ejecucion-gastos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r")){
                if($_POST){
                    $data = [
                        "secciones"=> json_decode($_POST['secciones'],true),
                        "sectores"=> json_decode($_POST['sectores'],true),
                        "programas"=> json_decode($_POST['programas'],true),
                        "productos" => json_decode($_POST['productos'],true),
                        "indicadores" => json_decode($_POST['indicadores'],true),
                        "metas" => json_decode($_POST['metas'],true),
                        "fuentes" => json_decode($_POST['fuentes'],true),
                        "dependencias" => json_decode($_POST['dependencias'],true),
                        "clasificadores" => json_decode($_POST['clasificadores'],true),
                        "tipos"=> json_decode($_POST['tipos'],true),
                        "vigencias" => json_decode($_POST['vigencias'],true),
                        "areas" => json_decode($_POST['areas'],true),   
                        "medio_pago" => strClean($_POST['situacion']),
                        "fecha_inicial" => strClean($_POST['fecha_inicial']),
                        "fecha_final" => strClean($_POST['fecha_final']),
                        "cuenta_inicial" => strClean($_POST['cuenta_inicial']),
                        "cuenta_final" => strClean($_POST['cuenta_final']),
                    ];
                    $request = $this->getReporte($data);
                    $entidad = configBasica();
                    $intTipo = intval($_POST['tipo']);
                    $data['titulo_pagina'] = "REPORTE EJECUCIÓN PRESUPUESTAL DE GASTOS";
                    $data['modulo'] = "PRESUPUESTO - $entidad[razonsocial]";
                    $data['objeto'] = $this;
                    $data['data'] = $request;
                    if($intTipo == 1){
                        $data['nombre_archivo'] ="reporte_ejecucion_gastos_general_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                        $this->view->getView($this,"ejecucion-gastos-ptto-excel-general",$data);
                    }else{
                        $data['nombre_archivo'] ="reporte_ejecucion_gastos_detallado_$entidad[razonsocial]_$entidad[nit]_".rand()*1000;
                        $this->view->getView($this,"ejecucion-gastos-ptto-excel-detallado",$data);
                    }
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
                    "tipos"=>getTiposGastosCcpet(),
                    "fuentes"=>getFuentesCcpet(),
                    "areas"=>getAreasPlaneacion(),
                    "secciones"=>getBases(),
                    "sectores"=>HelperPlaneacion::getSectoresBancoProyectos(),
                    "programas"=>HelperPlaneacion::getProgramasBancoProyectos(),
                    "productos"=>HelperPlaneacion::getProductosBancoProyectos(),
                    "indicadores"=>HelperPlaneacion::getIndicadoresBancoProyectos(),
                    "metas"=>HelperPlaneacion::getMetasBancoProyectos(),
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
                    $data = [
                        "secciones"=> json_decode($_POST['secciones'],true),
                        "sectores"=> json_decode($_POST['sectores'],true),
                        "programas"=> json_decode($_POST['programas'],true),
                        "productos" => json_decode($_POST['productos'],true),
                        "indicadores" => json_decode($_POST['indicadores'],true),
                        "metas" => json_decode($_POST['metas'],true),
                        "fuentes" => json_decode($_POST['fuentes'],true),
                        "dependencias" => json_decode($_POST['dependencias'],true),
                        "clasificadores" => json_decode($_POST['clasificadores'],true),
                        "tipos"=> json_decode($_POST['tipos'],true),
                        "vigencias" => json_decode($_POST['vigencias'],true),
                        "areas" => json_decode($_POST['areas'],true),   
                        "medio_pago" => strClean($_POST['situacion']),
                        "fecha_inicial" => strClean($_POST['fecha_inicial']),
                        "fecha_final" => strClean($_POST['fecha_final']),
                        "cuenta_inicial" => strClean($_POST['cuenta_inicial']),
                        "cuenta_final" => strClean($_POST['cuenta_final']),
                    ];

                    $request = $this->getReporte($data);
                    
                    $html = $this->getHtml($request);
                    $arrResponse = ["datos"=>$request,"html"=>$html];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getHtml($arrDatos){
            $colspan=19;
            $arrSecciones = $arrDatos['datos'];
            $arrFuentes = getFuentesCcpet();
            $html='
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center bg-blue-water"><th colspan="'.$colspan.'">Ejecución presupuestal de gastos</th></tr>
                    <tr class="text-center bg-blue-water">
                        <th>Rubro</th>
                        <th>Descripción</th>
                        <th>Inicial</th>
                        <th>Adición</th>
                        <th>Reducción</th>
                        <th>Crédito</th>
                        <th>Contracrédito</th>
                        <th>Definitivo</th>
                        <th>Disponibilidad</th>
                        <th>Compromisos</th>
                        <th>% Compromisos</th>
                        <th>Obligaciones</th>
                        <th>Pagos</th>
                        <th>% Pagos</th>
                        <th>Saldo por disponer</th>
                        <th>Saldo por comprometer</th>
                        <th>Compromisos por ejecutar</th>
                        <th>Cuentas por pagar</th>
                    </tr>
            ';
            $htmlBody="";
            foreach ($arrSecciones as $seccion) {
                $dependencias = $seccion['dependencias'];
                $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Sección: '.$seccion['codigo']." - ".$seccion['nombre'].'</td></tr>';
                $htmlBody.='
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$seccion['gastos']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['pagos'],2).'</td>
                        <td class="text-center">'.$seccion['gastos']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['gastos']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos funcionamiento</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$seccion['funcionamiento']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['pagos'],2).'</td>
                        <td class="text-center">'.$seccion['funcionamiento']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['funcionamiento']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos inversión</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$seccion['inversion']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['pagos'],2).'</td>
                        <td class="text-center">'.$seccion['inversion']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($seccion['inversion']['saldo_por_pagar'],2).'</td>
                    </tr>
                ';
                foreach ($dependencias as $dependencia) {
                    $htmlBody.='<tr class="bg-blue-water" ><td colspan="'.$colspan.'">Dependencia: '.$dependencia['codigo']." - ".$dependencia['nombre'].'</td></tr>';
                    $htmlBody.='
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_credito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['total_contracredito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['disponibilidad_actual'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['compromisos_actual'],2).'</td>
                            <td class="text-center">'.$dependencia['gastos']['porcentaje_ejecucion'].'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['obligacion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['pagos'],2).'</td>
                            <td class="text-center">'.$dependencia['gastos']['porcentaje_pagos'].'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_obligar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['gastos']['saldo_por_pagar'],2).'</td>
                        </tr>
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos funcionamiento</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_credito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['total_contracredito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['disponibilidad_actual'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['compromisos_actual'],2).'</td>
                            <td class="text-center">'.$dependencia['funcionamiento']['porcentaje_ejecucion'].'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['obligacion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['pagos'],2).'</td>
                            <td class="text-center">'.$dependencia['funcionamiento']['porcentaje_pagos'].'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_obligar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['funcionamiento']['saldo_por_pagar'],2).'</td>
                        </tr>
                        <tr class="bg-blue-light">
                            <td class="text-start"></td>
                            <td class="text-start">Total gastos inversión</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['inicial'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_adicion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_reduccion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_credito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['total_contracredito'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['definitivo'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['disponibilidad_actual'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['compromisos_actual'],2).'</td>
                            <td class="text-center">'.$dependencia['inversion']['porcentaje_ejecucion'].'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['obligacion'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['pagos'],2).'</td>
                            <td class="text-center">'.$dependencia['inversion']['porcentaje_pagos'].'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_apropiar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_comprometer'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_obligar'],2).'</td>
                            <td class="text-right">'.formatNum($dependencia['inversion']['saldo_por_pagar'],2).'</td>
                        </tr>
                    ';
                    $detalles = $dependencia['detalle'];
                    foreach ($detalles as $detalle) {
                        $estilosTipo = $detalle['tipo'] =="C" ? "bg-white cursor-pointer" : "bg-gray text-black-light fw-bold";
                        $rubro = "";
                        $nombre = $detalle['nombre'];
                        $fuente ="";
                        $meta ="";
                        $sector ="";
                        $programa="";
                        $producto="";
                        $auxiliar ="";
                        if($detalle['tipo']=="C"){
                            $fuente = array_values(array_filter($arrFuentes,function($e)use($detalle){return $detalle['fuente'] ==$e['codigo'];}))[0];
                            $fuente = $fuente['codigo']." - ".$fuente['nombre'];
                            $meta = $detalle['meta'] != "" ? "Meta: ".$detalle['nombre_meta']." - " : "";
                            if(isset($detalle['bpim'])){
                                $sector =$detalle['sector'];
                                $programa=$detalle['programa'];
                                $producto=$detalle['producto'];
                                $nombre = "$detalle[tipo_inversion]: $detalle[nombre]";
                            }
                            $nombre = $nombre." - ".$meta.$fuente;
                            if($detalle['medio_pago'] == "SSF")$nombre.="/ Sin situación de fondos";
                            $auxiliar = 'ondblclick="mypop=window.open('."'".$detalle['auxiliar']."'".','."''".','."''".');mypop.focus();"';
                        }else{
                            $detalle['tipo_inversion'] = $detalle['tipo_inversion'] == "programatico" ? "indicador" : $detalle['tipo_inversion'];
                            $nombre = isset($detalle['tipo_inversion']) ? "$detalle[tipo_inversion]: $detalle[nombre]" : $nombre; 
                        }
                        $resaltar = $this->validarPresupuesto(
                            $detalle['definitivo'],
                            $detalle['total_disponibilidad_definitivo'],
                            $detalle['total_compromisos_definitivo'],
                            $detalle['total_obligaciones'],
                            $detalle['total_pagos'],
                            $detalle['definitivo']-$detalle['total_disponibilidad_definitivo']
                        );
                        $copiar = $detalle['tipo']=="C" ? 
                        '<button type="button"  onclick="navigator.clipboard.writeText('."'".$detalle['rubro_original']."'".')" class="btn btn-primary">copiar</button>' 
                        : "";

                        if($resaltar){$resaltar = 'bg-warning';}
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
                                <td class="text-right">'.formatNum($detalle['total_credito'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['total_contracredito'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['definitivo'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['disponibilidad_actual'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['compromisos_actual'],2).'</td>
                                <td class="text-center">'.$detalle['porcentaje_ejecucion'].'</td>
                                <td class="text-right">'.formatNum($detalle['obligacion'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['pagos'],2).'</td>
                                <td class="text-center">'.$detalle['porcentaje_pagos'].'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_apropiar'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_comprometer'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_obligar'],2).'</td>
                                <td class="text-right">'.formatNum($detalle['saldo_por_pagar'],2).'</td>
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
                        <td class="text-start">Total gastos</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$arrDatos['gastos']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['pagos'],2).'</td>
                        <td class="text-center">'.$arrDatos['gastos']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['gastos']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos funcionamiento</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$arrDatos['funcionamiento']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['pagos'],2).'</td>
                        <td class="text-center">'.$arrDatos['funcionamiento']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['funcionamiento']['saldo_por_pagar'],2).'</td>
                    </tr>
                    <tr class="bg-blue-light">
                        <td class="text-start"></td>
                        <td class="text-start">Total gastos inversión</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['inicial'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_adicion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_reduccion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_credito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['total_contracredito'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['definitivo'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['disponibilidad_actual'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['compromisos_actual'],2).'</td>
                        <td class="text-center">'.$arrDatos['inversion']['porcentaje_ejecucion'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['obligacion'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['pagos'],2).'</td>
                        <td class="text-center">'.$arrDatos['inversion']['porcentaje_pagos'].'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_apropiar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_comprometer'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_obligar'],2).'</td>
                        <td class="text-right">'.formatNum($arrDatos['inversion']['saldo_por_pagar'],2).'</td>
                    </tr>
                '.$htmlBody.'
                </tbody>
            </table>';
            return $html;
        }

        public function getReporte($arrFiltros){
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
            $fecha = new DateTime ($arrFiltros['fecha_inicial']);
            $fechaFinal = new Datetime ($arrFiltros['fecha_final']);

            while( $fecha <= $fechaFinal){

                $mesInicio = clone $fecha ;
                $mesFin = clone $fecha;

                $mesInicio -> modify ('first day of this month');
                $mesFin-> modify('last day of this month');

                if ($fecha->format("Y-m") == $fechaFinal->format("Y-m")) {
                    $mesFin = clone $fechaFinal;
                }

                if ($fecha->format("Y-m") == (new DateTime($arrFiltros['fecha_inicial']))->format("Y-m")) {
                    $mesInicio = new DateTime($arrFiltros['fecha_inicial']);
                }

                $arrMeses[] = [
                    "nombre"=>$nombresMeses[$fecha ->format("F")],
                    "fecha_inicial"=> $mesInicio ->format("Y-m-d"),
                    "fecha_final"=> $mesFin ->format("Y-m-d")
                ];

                $fecha->modify('first day of next month');
    
                
            }

            $arrFiltros['clasificadores'] = $this->model->selectClasificadores("det",$arrFiltros['clasificadores']);
            $arrDependenciasLoop = $this->model->selectSeccionesPresupuestales();
            $arrBases = getBases();
            $arrBasesTemp = [];
            $arrDependencias = $arrFiltros['dependencias'];
            $arrSecciones = $arrFiltros['secciones'];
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
            $intVigenciaInicial = explode("-",$arrFiltros['fecha_inicial'])[0];
            $intVigenciaFinal = explode("-",$arrFiltros['fecha_final'])[0];
            $arrFiltros["fecha_inicial_formato"]=date_format(date_create($arrFiltros['fecha_inicial']),"d/m/Y");
            $arrFiltros["fecha_final_formato"]=date_format(date_create($arrFiltros['fecha_final']),"d/m/Y");
            $arrFiltros["vigencia_inicial"]=$intVigenciaInicial;
            $arrFiltros["vigencia_final"]=$intVigenciaFinal;

            /*
             * Consultas presupuestales
             */
            $arrGeneralBaseFuncionamiento = [];
            $arrGeneralBaseInversion = [];
            $arrGeneralBaseGastos = [];
            $arrDatosMensuales = [];
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $arrGeneralDependenciaFuncionamiento = [];
                $arrGeneralDependenciaInversion = [];
                $arrGeneralDependenciaGastos = [];
                $arrSectores=[];
                $arrDependenciasBase = array_filter($arrDependenciasLoop,function($e) use($base){return $base['codigo'] == $e['unidad'];});
                foreach ($arrDependenciasBase as &$dependencia) {
                    $arrFiltros['dependencia'] = "'$dependencia[codigo]'";
                    $arrDetalle = $this->filtrarCuentas($con,$arrFiltros);
                    foreach($arrDetalle as $item){

                        if ($item['tipo_inversion'] == "sector" && $item['longitud'] == 2) {

                            $codigo = $item['codigo'];
                            if (!isset($arrSectores[$codigo])) {
                                $arrSectores[$codigo] = [
                                    "codigo" => $codigo,
                                    "nombre" => $item['nombre'],
                                    "definitivo" => 0,
                                    "compromisos" => 0,
                                    "obligacion" => 0,
                                    "pagos" => 0
                                ];
                            }

                            $arrSectores[$codigo]['definitivo'] += $item['definitivo'];
                            $arrSectores[$codigo]['compromisos']+=$item['compromisos'];
                            $arrSectores[$codigo]['obligacion']+=$item['obligacion'];
                            $arrSectores[$codigo]['pagos']+=$item['pagos'];
                        }    

                    }
                    $dependencia['funcionamiento'] = $this->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                    $dependencia['inversion'] = $this->setCuentaGeneralDatos($arrDetalle,"inversion");
                    $dependencia['gastos'] = $this->setCuentaGeneralDatos([$dependencia['funcionamiento'],$dependencia['inversion']],"general");
                    $dependencia['detalle'] = $arrDetalle;
                    $arrGeneralDependenciaFuncionamiento[] = $dependencia['funcionamiento'];
                    $arrGeneralDependenciaInversion[] = $dependencia['inversion'];
                    $arrGeneralDependenciaGastos[] = $dependencia['gastos'];

                    foreach ($arrMeses as $meses) {
                        $arrFiltros['fecha_inicial'] = $meses['fecha_inicial'];
                        $arrFiltros['fecha_final'] = $meses['fecha_final'];

                        $arrDetalle = $this->filtrarCuentas($con,$arrFiltros);
                        $funcionamiento = $this->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                        $inversion = $this->setCuentaGeneralDatos($arrDetalle,"inversion");

                        $meses['gastos'] = $this->setCuentaGeneralDatos([$funcionamiento, $inversion],"general");
                        $arrDatosMensuales[] = $meses;        
                    }

                }
                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);
                $base['funcionamiento'] = $this->setCuentaGeneralDatos($arrGeneralDependenciaFuncionamiento,"general");
                $base['inversion'] = $this->setCuentaGeneralDatos($arrGeneralDependenciaInversion,"general");
                $base['gastos'] = $this->setCuentaGeneralDatos($arrGeneralDependenciaGastos,"general");
                $base['dependencias'] = $arrDependenciasBase;
                $base['sectores'] = array_values($arrSectores);
                $arrGeneralBaseFuncionamiento[] = $base['funcionamiento'];
                $arrGeneralBaseInversion[] = $base['inversion'];
                $arrGeneralBaseGastos[] = $base['gastos'];
            }
            return [
                "datos"=>$arrBases,
                "datosMensuales"=>$arrDatosMensuales,
                "gastos"=>$this->setCuentaGeneralDatos($arrGeneralBaseGastos,"general"),
                "funcionamiento"=>$this->setCuentaGeneralDatos($arrGeneralBaseFuncionamiento,"general"),
                "inversion"=>$this->setCuentaGeneralDatos($arrGeneralBaseInversion,"general")
            ];
        }

        
        public function validarPresupuesto($definitivo,$disponibilidad,$compromiso,$obligacion,$egreso,$saldo){
            $flag=false;
            if($definitivo < 0){
                $flag = true;
            }if($saldo < 0 ){
                $flag = true;
            }if($compromiso > $disponibilidad){
                $flag = true;
            }if($obligacion > $compromiso){
                $flag = true;
            }if($egreso > $obligacion){
                $flag = true;
            }
            return $flag;
        }

        public function filtrarCuentas($con,$arrFiltros){
            $arrTipos = $arrFiltros['tipos'];
            $arrCuentas = [];
            $arrCuentasInversion = [];
            $arrCuentasFuncionamiento = [];
            if(!empty($arrTipos)){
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
            }else{
                $arrCuentasInversion = $this->filtrarInversion($con,$arrFiltros);
                $arrCuentasFuncionamiento = $this->filtrarFuncionamiento($con,$arrFiltros);
            }
            foreach ($arrCuentasFuncionamiento as $data) { $arrCuentas[]=$data; }
            foreach ($arrCuentasInversion as $data) { $arrCuentas[] = $data; }
            return $arrCuentas;
        }

        public function filtrarFuncionamiento($con,$arrFiltros){
            $parametrosRubro = getPttoParametroRubro('funcionamiento');
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrBloqueCuentas = $this->model->selectCuentas($con,$arrFiltros,"funcionamiento");
            $arrCuentasUsadas = $this->setCuentaDatos($arrFiltros['cuenta_inicial'],$arrFiltros['cuenta_final'],$arrBloqueCuentas,$arrFiltros['clasificadores'],"funcionamiento");
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"cuenta");
            $arrCuentasFinal = [];
            $arrCuentas = getPttoCuentasGastosCcpet();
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
                            && $e['medio_pago']== $usada['medio_pago']
                            && $e['area']== $usada['area'];
                        }));

                        if($flag){
                            if(!empty($parametrosRubro)){
                                $arrRubro = $usada;
                                $arrRubro['dependencia'] = $usada['seccion_presupuestal'];
                                $rubro = getPttoRubroFormato($parametrosRubro,$arrRubro);
                            }else{
                                $rubro = "$usada[cuenta]-$usada[fuente]";
                            }

                            
                            $cta = str_replace("-","_",$usada['cuenta']); 
                            $rubroOriginal = "$usada[cuenta]-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]";
                            $rubroAuxiliar = "$cta-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]";

                            $auxiliar =URL."/presupuesto/reportes/auxiliar/gastos";
                            $auxiliar.="?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroAuxiliar&tipo=rubro_gasto";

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

        public function filtrarInversion($con,$arrFiltros){
            $parametrosRubro = getPttoParametroRubro('inversion');
            //Se agrupan todas las cuentas usadas para luego agregarlas en un solo arreglo
            $arrDatos = $this->model->selectCuentas($con,$arrFiltros,"inversion");
            $arrBloqueCuentas = $arrDatos['bloque'];
            $arrCuentasUsadas = $this->setCuentaDatos($arrFiltros['cuenta_inicial'],$arrFiltros['cuenta_final'],$arrBloqueCuentas,$arrFiltros['clasificadores'],"inversion");
            $arrCuentas = $arrDatos['cuentas'];
            $arrTempCuentasUsadas = array_column($arrCuentasUsadas,"indicador");
            $arrCuentasFinal = [];
            $total = count($arrCuentas);
            
            //Se crea el arbol con las cuentas usadas
            for ($i=0; $i < $total; $i++) { 
                $cuenta = $arrCuentas[$i];
                if(isset($cuenta['tipo_inversion'])){
                    
                    $totalCodigo = count(str_split($cuenta['codigo']));
                    $cuenta['longitud'] = $totalCodigo;
                    $capturas = array_filter($arrCuentasUsadas,function($e)use($cuenta,$totalCodigo){
                        if($cuenta['tipo_inversion']=="subprograma"){
                            return substr($cuenta['codigo'],0,$totalCodigo-4) == substr($e['indicador'],0,$totalCodigo-4);
                        }else{
                            return $cuenta['codigo'] == substr($e['indicador'],0,$totalCodigo);
                        }
                    });
                    if(!empty($capturas)){
                        $cuenta = $this->setCuentaMayorDatos($cuenta,$capturas);
                        $cuenta['rubro'] = $cuenta['cuenta'];
                        array_push($arrCuentasFinal,$cuenta);
                    }
                }
                if($cuenta['tipo_inversion'] == "programatico" && in_array($cuenta['codigo'],$arrTempCuentasUsadas)){
                    $cuentas = array_filter($arrCuentasUsadas,function($e)use($cuenta){return $e['indicador'] == $cuenta['codigo'];});
                    foreach ($cuentas as $usada) {
                        $flag = empty(array_filter($arrCuentasFinal,function($e)use($usada){
                            return $e['bpim']== $usada['bpim']
                            && $e['indicador']== $usada['indicador']
                            && $e['meta']== $usada['meta'] 
                            && $e['fuente']== $usada['fuente'] 
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['vigencia_gasto']== $usada['vigencia_gasto']
                            && $e['seccion_presupuestal']== $usada['seccion_presupuestal']
                            && $e['medio_pago']== $usada['medio_pago']
                            && $e['area']== $usada['area'];
                        }));
                        if($flag){
                            $indicador = formatCodigo($usada['indicador'],[2,2,3,3]);
                            $subprograma = formatCodigo($cuenta['subprograma'],[2,2,4]);
                            $arrIndicador= explode(".",$indicador);
                            $arrSubprograma = explode(".",$subprograma);
                            $meta ="";
                            $usada['nombre_meta'] = "";
                            if($usada['meta'] != "" && $usada['meta'] != 0){
                                $meta = "-$usada[meta]";
                                $usada['nombre_meta'] = getPlanNombreMeta([
                                    "indicador"=>$usada['indicador'],
                                    "meta"=>$usada['meta'],
                                    "bpin"=>$usada['bpim']
                                ]);
                            }

                            $indicador = "$arrSubprograma[0].$arrSubprograma[1].$arrSubprograma[2].$arrIndicador[2].$arrIndicador[3]";
                            if(!empty($parametrosRubro)){
                                $arrRubro = $usada;
                                $arrRubro['indicador'] = $arrIndicador; 
                                $arrRubro['subprograma'] = $arrSubprograma;
                                $arrRubro['dependencia'] = $usada['seccion_presupuestal']; 
                                $rubro = getPttoRubroFormato($parametrosRubro,$arrRubro);
                            }else{
                                $rubro = "$indicador-$usada[bpim]$meta-$usada[fuente]";
                            }

                            $rubroOriginal = "$usada[indicador]-$usada[bpim]";
                            $rubroOriginal.= $usada['meta'] != "" && $usada['meta'] != 0 ? "-$usada[meta]" : "";
                            $rubroOriginal.="-$usada[fuente]-$usada[seccion_presupuestal]-$usada[vigencia_gasto]-$usada[medio_pago]";
                            $auxiliar =URL."/presupuesto/reportes/auxiliar/gastos";
                            $auxiliar.="?fecha_inicial=$arrFiltros[fecha_inicial]&fecha_final=$arrFiltros[fecha_final]&rubro=$rubroOriginal&tipo=proyecto_bpin";
                            
                            $usada['rubro'] = $rubro;
                            $usada['rubro_original'] = $rubroOriginal;
                            $usada['auxiliar'] = $auxiliar;
                            $usada['tipo'] ="C";
                            $usada['sector'] = $cuenta['sector'];
                            $usada['programa'] = $cuenta['programa'];
                            $usada['subprograma'] = $cuenta['subprograma'];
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
                    if ($cuenta['meta'] != "" && $cuenta['meta'] != "0") {
                        return $e['bpim'] == $cuenta['bpim'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                        && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'] && $e['area'] == $cuenta['area']
                        && $e['indicador'] == $cuenta['indicador'] && $e['meta'] == $cuenta['meta'];
                    } else {
                        return $e['bpim'] == $cuenta['bpim'] && $e['fuente'] == $cuenta['fuente'] && $e['seccion_presupuestal'] == $cuenta['seccion_presupuestal']
                        && $e['vigencia_gasto'] == $cuenta['vigencia_gasto'] && $e['medio_pago'] == $cuenta['medio_pago'] && $e['area'] == $cuenta['area']
                        && $e['indicador'] == $cuenta['indicador'];
                    }
                }
            });
            return $arrCuentas;
        }

        public function setCuentaGeneralDatos($arrDetalle,$tipo){
            $cuenta = [];
            if($tipo=="funcionamiento"){
                $arrGeneral = array_filter($arrDetalle,function($e){return $e['longitud'] == 1 && !isset($e['tipo_inversion']);});
            }else if($tipo=="inversion"){
                $arrGeneral = array_filter($arrDetalle,function($e){return $e['longitud'] == 2 && isset($e['tipo_inversion']);});
            }else if($tipo=="general"){
                $arrGeneral = $arrDetalle;
            }
            foreach ($arrGeneral as $captura) {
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
            $cuenta = $this->setTotalyPorcentajes($cuenta);
            return $cuenta;
        }

        public function setCuentaMayorDatos($cuenta,$capturas){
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
            $cuenta = $this->setTotalyPorcentajes($cuenta);
            return $cuenta;
        }

        public function setCuentaDatos($strCuentaInicial,$strCuentaFinal,$arrBloqueCuentas,$arrClasificadores,$tipo){
            $arrCuentasUsadas = [];
            $arrCuentas = [];
            foreach ($arrBloqueCuentas as $cuentas) { 
                foreach ($cuentas as $cuenta) { 
                    if(isset($cuenta['indicador'])){
                        $cuenta['formato'] = formatCodigo($cuenta['indicador'],[2,2,3,3]);
                    }
                    if(!empty($arrClasificadores)){
                        foreach ($arrClasificadores as $clasificador) {
                            $arrClasificador = explode("-",$clasificador);
                            if(count($arrClasificador) == 2){
                                if($cuenta['cuenta'] == $arrClasificador[0] && $cuenta['fuente'] == $arrClasificador[1]){
                                    array_push($arrCuentas,$cuenta); 
                                }
                            }else{
                                if($cuenta['indicador'] == $arrClasificador[0] && $cuenta['bpim'] == $arrClasificador[1]
                                && $cuenta['fuente'] == $arrClasificador[2]){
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
                    if(isset($e['indicador'])){
                        return substr($e['formato'],0,$totalCuentaInicial) == $strCuentaInicial || substr($e['formato'],0,$totalCuentaFinal) == $strCuentaFinal ;
                    }else{
                        return substr($e['cuenta'],0,$totalCuentaInicial) == $strCuentaInicial || substr($e['cuenta'],0,$totalCuentaFinal) == $strCuentaFinal ;
                    }
                });
            }
            foreach ($arrCuentas as $cuenta) {
                $flag = boolval(empty($this->filtrarCuentasValores($arrCuentasUsadas,$cuenta,$tipo)) && $cuenta['fuente'] !="");
                if($flag){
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
                                $inicial += round($dato['valorcsf'],2);
                            }else{
                                $inicial += round($dato['valorssf'],2);
                            }
                        }else{
                            $inicial += round($dato['valor'],2);
                        }
                    }
                    foreach ($arrAdicion as $dato) {$adicion += round($dato['valor'],2);}
                    foreach ($arrReduccion as $dato) {$reduccion += round($dato['valor'],2);}
                    foreach ($arrCredito as $dato) {$credito += round($dato['valor'],2);}
                    foreach ($arrContracredito as $dato) {$contracredito += round($dato['valor'],2);}
                    foreach ($arrDisponibilidad as $dato) {$disponibilidad += round($dato['valor'],2);}
                    foreach ($arrCompromisos as $dato) {$compromisos += round($dato['valor'],2);}
                    foreach ($arrDisponibilidadLiberados as $dato) {$disponibilidadLiberados += round($dato['valor'],2);}
                    foreach ($arrCompromisosLiberados as $dato) {$compromisosLiberados += round($dato['valor'],2);}
                    foreach ($arrObligaciones as $dato) {$obligacion += round($dato['valor'],2);}
                    foreach ($arrPagos as $dato) {$pagos += round($dato['valor'],2);}

                    foreach ($arrAdicionAnterior as $dato) {$adicionAnterior += round($dato['valor'],2);}
                    foreach ($arrReduccionAnterior as $dato) {$reduccionAnterior += round($dato['valor'],2);}
                    foreach ($arrCreditoAnterior as $dato) {$creditoAnterior += round($dato['valor'],2);}
                    foreach ($arrContracreditoAnterior as $dato) {$contracreditoAnterior += round($dato['valor'],2);}
                    foreach ($arrDisponibilidadAnterior as $dato) {$disponibilidadAnterior += round($dato['valor'],2);}
                    foreach ($arrCompromisosAnterior as $dato) {$compromisosAnterior += round($dato['valor'],2);}
                    foreach ($arrDisponibilidadLiberadosAnterior as $dato) {$disponibilidadLiberadosAnterior += round($dato['valor'],2);}
                    foreach ($arrCompromisosLiberadosAnterior as $dato) {$compromisosLiberadosAnterior += round($dato['valor'],2);}
                    foreach ($arrObligacionesAnterior as $dato) {$obligacionAnterior += round($dato['valor'],2);}
                    foreach ($arrPagosAnterior as $dato) {$pagosAnterior += round($dato['valor'],2);}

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
                    $cuenta = $this->setTotalyPorcentajes($cuenta);
                    if($cuenta['total']> 0){
                        array_push($arrCuentasUsadas,$cuenta);
                    }
                }
            }
            
            return $arrCuentasUsadas;
        }

        public function setTotalyPorcentajes($cuenta){
            
            $totalDisponibilidad = $cuenta['disponibilidad']+$cuenta['disponibilidad_anterior'];
            $totalDisponibilidadLiberados = $cuenta['disponibilidad_liberados']+$cuenta['disponibilidad_liberados_anterior'];

            $totalCompromisos = $cuenta['compromisos']+$cuenta['compromisos_anterior'];
            $totalCompromisosLiberados = $cuenta['compromisos_liberados']+$cuenta['compromisos_liberados_anterior'];

            $totalObligaciones =$cuenta['obligacion']+$cuenta['obligacion_anterior'];
            $totalPagos = $cuenta['pagos']+$cuenta['pagos_anterior'];

            $totalAdicion = $cuenta['adicion']+$cuenta['adicion_anterior'];
            $totalReduccion = $cuenta['reduccion']+$cuenta['reduccion_anterior'];
            $totalCredito = $cuenta['credito']+$cuenta['credito_anterior'];
            $totalContracredito = $cuenta['contracredito']+$cuenta['contracredito_anterior'];

            $definitivo = $cuenta['inicial']+$totalAdicion-$totalReduccion+$totalCredito-$totalContracredito;
            
            $disponibilidadDefinitivo = $totalDisponibilidad-$totalDisponibilidadLiberados;
            $compromisosDefinitivo = $totalCompromisos-$totalCompromisosLiberados;

            $saldoPorApropiar = $definitivo-$disponibilidadDefinitivo;
            $saldoPorComprometer = $definitivo-$compromisosDefinitivo;
            $saldoPorObligar = $compromisosDefinitivo-$totalObligaciones;
            $saldoPorPagar = $totalObligaciones-$totalPagos;
            
            $porcentajeApropiado = $definitivo > 0 ? (round(($disponibilidadDefinitivo/$definitivo),2)*100)."%" : "0%";
            $porcentajePorApropiar = $definitivo > 0 ? (round(($saldoPorApropiar/$definitivo),2)*100)."%" : "0%";
            $porcentajePorComprometer = $saldoPorComprometer > 0 ? (round(($compromisosDefinitivo/$saldoPorComprometer),2)*100)."%" : "0%";
            $porcentajeEjecucion = $definitivo > 0 ? (round(($compromisosDefinitivo/$definitivo),2)*100)."%" : "0%";
            $porcentajePagos = $definitivo > 0 ? (round(($totalPagos/$definitivo),2)*100)."%" : "0%";
            
            $total = $cuenta['inicial']+$cuenta['adicion']+$cuenta['reduccion']+$cuenta['credito']+$cuenta['contracredito']+$cuenta['disponibilidad']+
            $cuenta['compromisos']+$cuenta['disponibilidad_liberados']+$cuenta['obligacion']+$cuenta['pagos']+
            $cuenta['adicion_anterior']+$cuenta['reduccion_anterior']+$cuenta['credito_anterior']+$cuenta['contracredito_anterior']+$cuenta['disponibilidad_anterior']+
            $cuenta['compromisos_anterior']+$cuenta['disponibilidad_liberados_anterior']+$cuenta['obligacion_anterior']+$cuenta['pagos_anterior'];

            $cuenta['total'] = $total;
            $cuenta['total_adicion'] = $totalAdicion;
            $cuenta['total_reduccion'] = $totalReduccion;
            $cuenta['total_credito'] = $totalCredito;
            $cuenta['total_contracredito'] = $totalContracredito;
            $cuenta['definitivo'] = $definitivo;
            $cuenta['disponibilidad_actual'] = $cuenta['disponibilidad']-$cuenta['disponibilidad_liberados'];
            $cuenta['compromisos_actual'] = $cuenta['compromisos']-$cuenta['compromisos_liberados'];
            $cuenta['total_disponibilidad'] = $totalDisponibilidad;
            $cuenta['total_disponibilidad_liberado'] = $totalDisponibilidadLiberados;
            $cuenta['total_disponibilidad_definitivo'] = $disponibilidadDefinitivo;
            $cuenta['porcentaje_apropiado'] = $porcentajeApropiado;
            $cuenta['saldo_por_apropiar'] = $saldoPorApropiar;
            $cuenta['porcentaje_por_apropiar'] = $porcentajePorApropiar;
            $cuenta['total_compromisos'] = $totalCompromisos;
            $cuenta['total_compromisos_liberado'] = $totalCompromisosLiberados;
            $cuenta['total_compromisos_definitivo'] = $compromisosDefinitivo;
            $cuenta['saldo_por_comprometer'] = $saldoPorComprometer;
            $cuenta['porcentaje_por_comprometer'] = $porcentajePorComprometer;
            $cuenta['porcentaje_ejecucion'] = $porcentajeEjecucion;
            $cuenta['total_obligaciones'] = $totalObligaciones;
            $cuenta['saldo_por_obligar'] = $saldoPorObligar;
            $cuenta['total_pagos'] = $totalPagos;
            $cuenta['porcentaje_pagos'] = $porcentajePagos;
            $cuenta['saldo_por_pagar'] = $saldoPorPagar;
            return $cuenta;
        }
    }
?>
