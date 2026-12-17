<?php
namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Liquidacion;

use App\Http\Controllers\Controller;
use CalculosNovedadModel;
use Exception;
use HelperVarios;
use NovedadModel;

    HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/NovedadModel");
    HelperVarios::getFile("/Modelos/GestionHumana/Procesos/Nomina/Liquidacion/CalculosNovedadModel");

    class LiquidacionController extends Controller{
        private $novedad;
        private $calculo;

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:gestion-humana/procesos/nomina/menu');
            $this->novedad = new NovedadModel();
            $this->calculo = new CalculosNovedadModel();

            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function buscarPlanilla(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/planilla/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Planilla";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"planilla-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearPlanilla(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Planilla";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"planilla-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function verPlanilla(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($id);
                $request = $this->model->selectLiquidacion($intId);
                $estado = $request['estado'];
                $flag = false;
                if($estado == "S" && $request['solicitud'] =='' && $request['tipo'] == 2 && checkPermiso("u")){
                    $flag = true;
                }
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/planilla/crear"],
                    "guardar" => ["mostrar"=>$flag ,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/ver/$intId"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel',$id)"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf',$id)"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/planilla/buscar"],
                ];
                $data['vue'] =true;
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Planilla";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"planilla-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/pagos/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Pago empleados y descuentos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"pagos-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                ];
                $data['vue'] =true;
                $data['titulo_pagina'] = "Pago empleados y descuentos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"pagos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($id);
                $request = $this->model->selectLiquidacion($intId);
                $estado = $request['estado'];
                $flag = false;
                if($estado == "S" && $request['solicitud'] =='' && !$request['planilla'] && checkPermiso("u")){
                    $flag = true;
                }
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/gestion-humana/procesos/nomina/pagos/crear"],
                    "guardar" => ["mostrar"=>$flag,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/ver/$intId"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel',$id)"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf',$id)"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                ];
                $data['vue'] =true;
                $data['consecutivo'] = $intId;
                $data['titulo_pagina'] = "Pago empleados y descuentos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
                $this->view->getView($this,"pagos-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intTipo = intval($_POST['tipo']);
                $intId = intval($id);

                $request = $this->model->selectLiquidacion($intId);
                $liquidacion = $this->model->ordenarLiquidacion($request);
                
                $data['liquidacion'] = $liquidacion;
                $data['modulo'] = "GESTIÓN HUMANA";
                if($intTipo == 1){
                    $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                    $data['nombre_archivo'] ="liquidacion_pago_empleados_descuentos_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"pagos-excel",$data);
                }else{
                    $data['titulo_pagina'] = "PLANILLA";
                    $data['nombre_archivo'] ="liquidacion_planilla_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"planilla-excel",$data);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(string $id = ''){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intTipo = intval($_POST['tipo']);
                $intId = intval($id);

                $request = $this->model->selectLiquidacion($intId);
                $liquidacion = $this->model->ordenarLiquidacion($request);

                $data['liquidacion'] = $liquidacion;
                $data['modulo'] = "GESTIÓN HUMANA";

                if($intTipo == 1){
                    $data['titulo_pagina'] = "PAGO EMPLEADOS Y DESCUENTOS";
                    $data['nombre_archivo'] ="liquidacion_pago_empleados_descuentos_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"pagos-pdf",$data);
                }else{
                    $data['titulo_pagina'] = "PLANILLA";
                    $data['nombre_archivo'] ="liquidacion_planilla_".random_int(0, mt_getrandmax())*1000;
                    $this->view->getView($this,"planilla-pdf",$data);
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getData(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intRetroactivo = intval($_POST['retroactivo']);
                    if($intTipo == 1 || $intRetroactivo == 1){
                        $request = $this->novedad->selectNovedades($intRetroactivo);
                    }else{
                        $request = $this->model->selectLiquidaciones();
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function save(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $arrData = json_decode($_POST['data'],true);
                $arrNovedad = json_decode($_POST['novedad'],true);
                $arrLiquidaciones = json_decode($_POST['liquidaciones'],true);
                
                if( empty($arrData)){
                    $arrResponse = ["status"=>false,"msg"=>"Error de datos"];
                }else{
                    try {
                        $this->model->beginTransaction();
                        
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $strFecha = strClean($_POST['fecha']);
                        $intMes = intval($arrNovedad['mes']);
                        $intVigencia = intval($arrNovedad['vigencia']);
                        $intRetroactivo = intval($_POST['retroactivo']);
                        $strDescripcion ="";
                        $intTipo = intval($_POST['tipo_pago']);
                        $intIdNovedad = intval($arrNovedad['id']);
                        $arrDescuentos = json_decode($_POST['descuentos'],true);
                        $arrRetenciones = json_decode($_POST['retenciones'],true);
                        $opcion = 2;
                        if($intConsecutivo == 0 ){
                            $opcion = 1;
                            if($intTipo == 1){
                                $strDescripcion = strClean($arrNovedad['descripcion']);
                            }else if($intTipo == 2){
                                $fecha = date_create($strFecha);
                                $intVigencia = $fecha instanceof \DateTimeInterface ? date_format($fecha,"Y") : false;
                                $intMes = $fecha instanceof \DateTimeInterface ? date_format($fecha,"m") : false;
                                $intMes = substr($intMes,0,1) == 0 ? substr($intMes,1,1) : $intMes;
                                $intIdNovedad = 0;
                                $strDescripcion = "Planilla para pagos ".implode(",",array_column($arrLiquidaciones,"id"));
                            }
                            $strDescripcion = $intRetroactivo ? "Retroactivos - ".$strDescripcion : $strDescripcion;
                            $request = $this->model->insertLiquidacion($strFecha,$intMes,$intVigencia,$intIdNovedad,$strDescripcion,$intRetroactivo,$intTipo,$arrLiquidaciones);
                        }

                        if($opcion == 1){
                            $this->model->insertLiquidacionDet($request,$arrData,$arrDescuentos,$arrRetenciones,$intTipo);
                            insertAuditoria("hum_auditoria","hum_funciones_id",4,"Crear",$request,"Liquidaciones de nomina","hum_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                        }else{
                            $this->model->updateLiquidacionDet($intConsecutivo,$arrData,$intTipo);
                            insertAuditoria("hum_auditoria","hum_funciones_id",4,"Editar",$intConsecutivo,"Liquidaciones de nomina","hum_funciones");
                            $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente."];
                        } 

                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.","error"=>$e->getMessage()];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getEdit(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                $intId = intval($_POST['codigo']);
                $intTipo = intval($_POST['tipo']);
                $request = $this->model->selectLiquidacion($intId);
                if(!empty($request)){
                    $arrResponse = $this->model->ordenarLiquidacion($request);
                    $arrResponse['consecutivos'] = $this->model->selectConsecutivos($intTipo);
                }else{
                    $consecutivo = $this->model->selectConsecutivos($intTipo);
                    $consecutivo = $consecutivo[count(is_countable($consecutivo) ? $consecutivo : (array) $consecutivo)-1]['id'];
                    $arrResponse = ["status"=>false,"consecutivo"=>$consecutivo];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearch(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strCodigo = strClean($_POST['codigo']);
                    $request = $this->model->selectLiquidacionesSearch($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strCodigo,$intTipo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function changeData(){
            if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){
                $id = intval($_POST['id']);
                $intModo = intval($_POST['modo']);
                $intTipo = intval($_POST['tipo']);
                $request = $this->model->updateLiquidacion($id,$intModo,$intTipo);
                if($request == 1){
                    insertAuditoria("hum_auditoria","hum_funciones_id",4,"Anular",$id,"Liquidaciones de nomina","hum_funciones");
                    $arrResponse = ["status"=>true,"msg"=>$intModo ? "Liquidacion eliminada con éxito" : "Liquidación anulada con éxito"];
                }else if($request == "existe"){
                    $arrResponse = ["status"=>false,"msg"=>"La liquidación ya tiene solicitud de cdp, deberá anularlo."];
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Ha ocurrido un error, inténtelo de nuevo."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSelectNov(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intCodigo = intval($_POST['codigo']);
                    $intRetroactivo = intval($_POST['retroactivo']);
                    $arrLiquidaciones = json_decode($_POST['liquidaciones'],true);
                    if(empty($arrLiquidaciones)){
                        $arrNovedades = $this->novedad->selectNovedad($intCodigo,$intRetroactivo);
                        $arrNovedades = $this->calculo->getNovedadesCalculadas($arrNovedades,$intRetroactivo,$intTipo);
                        $arrData = $this->calculo->getOrdenar($arrNovedades);
                    }else{
                        $arrData = $this->getPlanillas($intRetroactivo,$intTipo,$arrLiquidaciones);
                    }
                    echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        private function getPlanillas($intRetroactivo,$intTipo,$arrLiquidaciones){
            $arrPlanillas = [];
            foreach ($arrLiquidaciones as $cab) {
                $arrNovedades = $this->novedad->selectNovedad($cab['novedad_id'],$intRetroactivo);
                $arrNovedades = $this->calculo->getNovedadesCalculadas($arrNovedades,$intRetroactivo,$intTipo);
                $arrData = $this->calculo->getOrdenar($arrNovedades,$intTipo);
                
                array_push($arrPlanillas,[
                    "liquidacion"=>$arrData['liquidacion'],
                    "liquidacion_id"=>$cab['id'],
                    "neto"=>$arrData['neto'],
                    "id"=>$cab['novedad_id']
                ]);
            }

            $arrTempData = [];
            foreach ($arrPlanillas as $cab) {
                $liquidacion = $cab['liquidacion'];
                foreach ($liquidacion as $det) {
                    $det['liquidacion_id'] = $cab['liquidacion_id'];
                    if($det['type'] !="total"){
                        $total = count($arrTempData);
                        if($total > 0){
                            $flag = true;
                            for ($i=0; $i < $total; $i++) { 
                                $data = $arrTempData[$i];
                                if($data['documento'] == $det['documento'] && $data['tipo_pago'] == $det['tipo_pago'] && 
                                $data['nombre']==$det['nombre']){
                                    $data['valor_arl']+=$det['valor_arl'];
                                    $data['valor_salud_empresa']+=$det['valor_salud_empresa'];
                                    $data['valor_pension_empresa']+=$det['valor_pension_empresa'];
                                    $data['valor_salud_empleado']+=$det['valor_salud_empleado'];
                                    $data['valor_pension_empleado']+=$det['valor_pension_empleado'];
                                    $data['valor_aporte_ccf']+=$det['valor_aporte_ccf'];
                                    $data['valor_aporte_sena']+=$det['valor_aporte_sena'];
                                    $data['valor_aporte_icbf']+=$det['valor_aporte_icbf'];
                                    $data['valor_aporte_inst']+=$det['valor_aporte_inst'];
                                    $data['valor_aporte_esap']+=$det['valor_aporte_esap'];
                                    $arrTempData[$i] = $data;
                                    $flag = false;
                                    break;
                                }
                                
                            }
                            if($flag){array_push($arrTempData,$det); }
                        }else{
                            array_push($arrTempData,$det);
                        }
                    }
                }
            }

            $arrTerceros = array_unique(array_column($arrTempData,"documento"));
            $arrData = [];
            foreach ($arrTerceros as $tercero) {
                $arr = array_filter($arrTempData,fn($e) => $tercero == $e['documento']);
                $totalAporteCcf = 0;
                $totalAporteEsap = 0;
                $totalAporteIcbf = 0;
                $totalAporteInst = 0;
                $totalAporteSena = 0;
                $totalArl = 0;
                $totalPensionEmpresa = 0;
                $totalPensionEmpleado = 0;
                $totalSaludEmpresa = 0;
                $totalSaludEmpleado = 0;
                $totalPago = 0;
                $totalValor = 0;
                $totalEmpleado = 0;
                $totalResultado = 0;
                $totalFondo = 0;
                $arrPagoSalario = array_filter($arr,fn($e) => $e['tipo_pago'] == "01");

                if(count($arrPagoSalario) > 0){
                    $keys = array_keys($arrPagoSalario);
                    $diasSalario = $arrPagoSalario[$keys[1]]['dias'];
                    $diasNovedad = $arrPagoSalario[$keys[0]]['dias'];
                    $totalDias = $diasNovedad+$diasSalario;
                    if($totalDias > 30){
                        $arr[$keys[1]]['dias'] = $diasSalario-1;
                    }
                }

                foreach ($arr as $det) {
                    if($det['tipo_pago'] != 40){
                        $pagosEmpleado = $this->model->selectPagoEmpleado($det['liquidacion_id'],$tercero,$det['tipo_pago'],$det['nombre']);
                        $det['valor_fondo'] = $pagosEmpleado['valor_fondo'];
                        $det['valor_pension_empleado'] = $pagosEmpleado['valor_pension_empleado'];
                        $det['valor_salud_empleado'] = $pagosEmpleado['valor_salud_empleado'];

                        $valorNeto = $det['valor_aporte_ccf']+$det['valor_aporte_esap']+$det['valor_aporte_icbf']+$det['valor_aporte_inst']
                        +$det['valor_aporte_sena']+$det['valor_arl']+$det['valor_pension_empresa']+$det['valor_salud_empresa'];
                        $valorNetoEmpleado = $det['valor_fondo']+$det['valor_pension_empleado']+$det['valor_salud_empleado'];
                        $resultado = $valorNeto+$valorNetoEmpleado;
                        $totalPago +=$valorNeto;
                        $totalFondo +=$det['valor_fondo'];
                        $totalAporteCcf += $det['valor_aporte_ccf'];
                        $totalAporteEsap += $det['valor_aporte_esap'];
                        $totalAporteIcbf += $det['valor_aporte_icbf'];
                        $totalAporteInst += $det['valor_aporte_inst'];
                        $totalAporteSena += $det['valor_aporte_sena'];
                        $totalArl += $det['valor_arl'];
                        $totalPensionEmpresa += $det['valor_pension_empresa'];
                        $totalSaludEmpresa += $det['valor_salud_empresa'];
                        $totalPensionEmpleado += $det['valor_pension_empleado'];
                        $totalSaludEmpleado += $det['valor_salud_empleado'];
                        $totalValor += $det['total'];
                        $totalEmpleado+=$valorNetoEmpleado;
                        $totalResultado+=$resultado;
                        $det['valor_total_salud'] = $det['valor_salud_empresa']+$det['valor_salud_empleado'];
                        $det['valor_total_pension'] = $det['valor_fondo']+$det['valor_pension_empleado']+$det['valor_pension_empresa'];
                        $det['valor_neto'] = $valorNeto;
                        $det['valor_empleado'] = $valorNetoEmpleado;
                        $det['resultado'] = $resultado;

                        $det["valor_arl_formato"]=formatNum($det['valor_arl']);
                        $det["valor_salud_empleado_formato"]=formatNum($det['valor_salud_empleado']);
                        $det["valor_salud_empresa_formato"]=formatNum($det['valor_salud_empresa']);
                        $det["valor_pension_empleado_formato"]=formatNum($det['valor_pension_empleado']);
                        $det["valor_pension_empresa_formato"]=formatNum($det['valor_pension_empresa']);
                        $det["valor_fondo_formato"]=formatNum($det['valor_fondo'],0);
                        $det["valor_aporte_ccf_formato"]=formatNum($det['valor_aporte_ccf']);
                        $det["valor_aporte_sena_formato"]=formatNum($det['valor_aporte_sena']);
                        $det["valor_aporte_icbf_formato"]=formatNum($det['valor_aporte_icbf']);
                        $det["valor_aporte_inst_formato"]=formatNum($det['valor_aporte_inst']);
                        $det["valor_aporte_esap_formato"]=formatNum($det['valor_aporte_esap']);
                        array_push($arrData,$det);
                    }
                }

                array_push($arrData,[
                    "documento"=>$tercero,
                    "type"=>"total",
                    "total"=>[
                        "total_aporte_ccf"=>$totalAporteCcf,
                        "total_aporte_esap"=>$totalAporteEsap,
                        "total_aporte_icbf"=>$totalAporteIcbf,
                        "total_aporte_inst"=>$totalAporteInst,
                        "total_aporte_sena"=>$totalAporteSena,
                        "total_arl"=>$totalArl,
                        "total_fondo"=>$totalFondo,
                        "total_pension_empresa"=>$totalPensionEmpresa,
                        "total_salud_empresa"=>$totalSaludEmpresa,
                        "total_pension_empleado"=>$totalPensionEmpleado,
                        "total_salud_empleado"=>$totalSaludEmpleado,
                        "total_salud"=>$totalSaludEmpresa+$totalSaludEmpleado,
                        "total_pension"=>$totalPensionEmpresa+$totalPensionEmpleado,
                        "total_neto"=>$totalPago,
                        "total_valor"=>$totalValor,
                        "total_base_ibc"=>0,
                        "total_base_para"=>0,
                        "total_base_arl"=>0,
                        "total_empleado"=>$totalEmpleado,
                        "total_resultado"=>$totalResultado,
                    ]
                ]);
            }

            $data['liquidacion'] = $arrData;
            $data['descuentos'] = [];
            $data['retenciones'] = [];
            $arrData = $data;

            return $arrData;
        }
    }
?>
