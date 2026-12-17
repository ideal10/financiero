<?php
namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;
use Exception;
use HelperPaginacion;
use HelperPresupuesto;
use HelperVarios;

    class ModificacionesController extends Controller{
        private $tipoModificacion = [
            1=>"Adicion",
            2=>"Reduccion",
            3=>"Traslados"
        ];

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:planeacion/procesos/modificacion-proyecto/crear')->only(['crearModificacion', 'buscarModificacion']);
            $this->middleware('menu:presupuesto/procesos/modificacion-programacion-presupuestal/crear')->only(['crear', 'buscar']);
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        public function crear(string $modificacionUrl = '', string $actoUrl = '', string $tipoModificacionUrl = ''){
            if(checkPermiso("w","presupuesto/procesos/modificacion-programacion-presupuestal/crear")){
                $modificacion ="";
                $acto ="";
                if(!empty($modificacionUrl))[$modificacion, $acto] = [$modificacionUrl, $actoUrl];
                
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("r"),"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/crear"],
                ];
                $data['titulo_pagina'] = "Modificación a la programación presupuestal";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['tipo_modificacion'] = 1;
                $data['vue'] =true;
                $data['modificacion'] = $modificacion;
                $data['acto'] = $acto;
                $data['js'] = "Presupuesto/Procesos/modificaciones.js";
                $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        } 

        public function buscar(string $modificacionUrl = '', string $actoUrl = '', string $tipoModificacionUrl = ''){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear")){

                $modificacion ="";
                $acto ="";
                if(!empty($modificacionUrl))[$modificacion, $acto] = [$modificacionUrl, $actoUrl];

                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/crear"],
                    "pdf" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"exportData(1)"],
                    "excel" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"exportData(2)"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/modificacion-programacion-presupuestal/buscar"],
                ];
                $data['titulo_pagina'] = "Modificación a la programación presupuestal";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modificacion'] = $modificacion;
                $data['acto'] = $acto;
                $data['tipo_pagina'] = 3;
                $data['tipo_modificacion'] = 1;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Procesos/modificaciones.js";
                $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function crearModificacion(string $modificacionUrl = '', string $actoUrl = '', string $tipoModificacionUrl = ''){
            if(checkPermiso("w","planeacion/procesos/modificacion-proyecto/crear")){
                $modificacion ="";
                $acto ="";
                if(!empty($modificacionUrl))[$modificacion, $acto] = [$modificacionUrl, $actoUrl];
                
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("r"),"url"=>URL."/planeacion/procesos/modificacion-proyecto/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/modificacion-proyecto/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/modificacion-proyecto/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/modificacion-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Modificación al proyecto";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] =true;
                $data['tipo_modificacion'] = 2;
                $data['modificacion'] = $modificacion;
                $data['acto'] = $acto;
                $data['js'] = "Presupuesto/Procesos/modificaciones.js";
                $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscarModificacion(string $modificacionUrl = '', string $actoUrl = '', string $tipoModificacionUrl = ''){
            if(checkPermiso("r","planeacion/procesos/modificacion-proyecto/crear")){

                $modificacion ="";
                $acto ="";
                if(!empty($modificacionUrl))[$modificacion, $acto] = [$modificacionUrl, $actoUrl];

                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/modificacion-proyecto/crear"],
                    "pdf" => ["mostrar"=>false,"evento"=>"@click","funcion"=>"exportData(1)"],
                    "excel" => ["mostrar"=>false,"evento"=>"@click","funcion"=>"exportData(2)"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/modificacion-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Modificación al proyecto";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modificacion'] = $modificacion;
                $data['acto'] = $acto;
                $data['tipo_pagina'] = 3;
                $data['tipo_modificacion'] = 2;
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Procesos/modificaciones.js";
                $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(string $modificacionUrl = '', string $actoUrl = '', string $tipoModificacionUrl = ''){
           if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear")){
                [$modificacion, $acto, $tipoModificacion] = [$modificacionUrl, $actoUrl, $tipoModificacionUrl];
                $request = $this->model->selectActoDetalle($modificacion,$acto,$tipoModificacion);
                if(!empty($request)){
                    if($modificacion == 1){
                        $data['titulo_pagina'] = "CERTIFICADO DE ADICIÓN PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_adicion_presupuestal_".random_int(0, mt_getrandmax())*1000;
                    }else if($modificacion == 2){
                        $data['titulo_pagina'] = "CERTIFICADO DE REDUCCIÓN PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_reducción_presupuestal_".random_int(0, mt_getrandmax())*1000;
                    }else{
                        $data['titulo_pagina'] = "CERTIFICADO DE TRASLADO PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_traslado_presupuestal_".random_int(0, mt_getrandmax())*1000;
                    }

                    $data['modulo'] = "PRESUPUESTO";
                    $data['modificacion'] = $modificacion;
                    $data['data'] = $request;
                    $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-pdf",$data,true);
                }else{
                    header("location: ".URL);
                    die();
                }
            }else{
                header("location: ".URL);
                die();
            } 
        }

        public function excel(string $modificacionUrl = '', string $actoUrl = '', string $tipoModificacionUrl = ''){
           if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear")){
                [$modificacion, $acto, $tipoModificacion] = [$modificacionUrl, $actoUrl, $tipoModificacionUrl];
                $request = $this->model->selectActoDetalle($modificacion,$acto,$tipoModificacion);
                if(!empty($request)){
                    if($modificacion == 1){
                        $data['titulo_pagina'] = "CERTIFICADO DE ADICIÓN PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_adicion_presupuestal_".random_int(0, mt_getrandmax())*1000;
                    }else if($modificacion == 2){
                        $data['titulo_pagina'] = "CERTIFICADO DE REDUCCIÓN PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_reducción_presupuestal_".random_int(0, mt_getrandmax())*1000;
                    }else{
                        $data['titulo_pagina'] = "CERTIFICADO DE TRASLADO PRESUPUESTAL";
                        $data['nombre_archivo'] ="certificado_traslado_presupuestal_".random_int(0, mt_getrandmax())*1000;
                    }

                    $data['modulo'] = "PRESUPUESTO";
                    $data['data'] = $request;
                    $this->view->getView($this,"Presupuesto/Procesos/Modificaciones/modificaciones-excel",$data,true);
                }else{
                    header("location: ".URL);
                    die();
                }
            }else{
                header("location: ".URL);
                die();
            } 
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear")
                || checkPermiso("r","planeacion/procesos/modificacion-proyecto/crear")){
                $arrResponse = [
                    "bases"=>getBases(),
                    "dependencias"=>getSeccionesPresupuestales("",""),
                    "vigencias"=>getVigenciasGasto(),
                    "areas"=>getAreasPlaneacion(),
                    "funcionamiento"=>HelperPresupuesto::getParametroRubro('funcionamiento'),
                    "inversion"=>HelperPresupuesto::getParametroRubro('inversion')
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getActos(){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear")||
            checkPermiso("r","planeacion/procesos/modificacion-proyecto/crear")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intEstadoActo = intval($_POST['acto']);
                    $intTipoModificacion = intval($_POST['tipo_modificacion']);

                    if($intTipoModificacion == 1){
                        $arrResponse = [
                            "actos"=>$this->model->selectActosAdministrativos($intTipo,$intEstadoActo,$intTipoModificacion),
                            "actos_planeacion"=>$this->model->selectActosAdministrativos($intTipo,$intEstadoActo,2),
                        ];
                    }else{
                        $arrResponse = [
                            "actos"=>$this->model->selectActosAdministrativos($intTipo,$intEstadoActo,$intTipoModificacion),
                            "actos_planeacion"=>[],
                        ];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getActoDetalle(){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear") || 
            checkPermiso("r","planeacion/procesos/modificacion-proyecto/crear")){
                if($_POST){
                    $intTipo = intval($_POST['tipo']);
                    $intActo = intval($_POST['acto']);
                    $intActoPlaneacion = intval($_POST['acto_planeacion']);
                    $intTipoModificacion = intval($_POST['tipo_modificacion']);
                    $intActualizar = intval($_POST['actualizar']);

                    if($intTipoModificacion == 1){
                        $this->model->updateActoPlaneacion(["acto"=>$intActo,"actualizar"=>$intActualizar,"flag"=>false]);

                        $request = $this->model->selectActoDetalle($intTipo,$intActo,$intTipoModificacion);
                        $detalle = $request['detalle'];
                        
                        $planDetalle = [];
                        if($intActoPlaneacion > 0){
                            $planDetalle = $this->model->selectActoDetalle($intTipo,$intActoPlaneacion,2,false)['detalle'];
                        }

                        foreach ($planDetalle as $plan) {
                            $det = array_values(is_array($detalle) ? array_filter($detalle,fn($e) => $e['dependencia'] == $plan['dependencia'] &&
                            $e['vigencia'] == $plan['vigencia'] && 
                            $e['medio_pago'] == $plan['medio_pago'] &&
                            $e['fuente']['codigo'] == $plan['fuente']['codigo'] &&
                            $e['bpin'] == $plan['bpin'] &&
                            $e['indicador'] == $plan['indicador'] && 
                            $e['meta'] == $plan['meta']  &&
                            $e['cuenta']['codigo'] == $plan['cuenta']['codigo']) : []);

                            if(empty($det)){
                                $plan['tipo_gasto'] = $plan['tipo_gasto'] == 3 ? "Inversion" : $plan['tipo_gasto'];
                                $detalle[] = $plan;
                            }
                        }

                        $request['actos_planeacion'] = $this->model->selectActosAdministrativos($intTipo,1,2);
                        $request['detalle'] = $detalle;

                        $this->model->updateActoPlaneacion(["acto"=>$intActo,"actualizar"=>$intActualizar,"flag"=>true]);
                    }else{
                        $request = $this->model->selectActoDetalle($intTipo,$intActo,$intTipoModificacion);
                    }

                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear") ||
            checkPermiso("r","planeacion/procesos/modificacion-proyecto/crear")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strTipo = strtolower(replaceChar(strClean($_POST['tipo'])));
                $strSector = strClean($_POST['buscar_sector']);
                $strPrograma = strClean($_POST['buscar_programa']);
                $strProducto = strClean($_POST['buscar_producto']);
                $strRubro = strClean($_POST['rubro']);
                $tipoModificacion = intval($_POST['tipo_modificacion']);
                $strSeccion = strClean($_POST['seccion']);
                $arrBases = getBases();
                $base = array_first(is_array($arrBases) ? array_filter($arrBases,fn($e) => $e['codigo'] == $strSeccion) : []);

                $con = connectBase($base['base'],$base['usuario']);
                $filtros['con'] = $con;

                if($strTipo=="rubro_ingreso"){
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['cuenta'] = $arrRubro[0];
                        $filtros['fuente'] = $arrRubro[1];
                        $filtros['dependencia'] = $arrRubro[2];
                        $filtros['vigencia'] = $arrRubro[3];
                        $filtros['medio_pago'] = $arrRubro[4];
                        $strBuscar ="";
                    }
                    $request = HelperPaginacion::rubrosIngresos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                }else if($strTipo=="rubro_gasto"){
                    $arrTipoGasto = [1=>"2.1",2=>"2.2",4=>"2.4"];
                    $filtros["tipo_gasto"] = $arrTipoGasto[$_POST["tipo_gasto"]];
                    
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['cuenta'] = $arrRubro[0];
                        $filtros['fuente'] = $arrRubro[1];
                        $filtros['dependencia'] = $arrRubro[2];
                        $filtros['vigencia'] = $arrRubro[3];
                        $filtros['medio_pago'] = $arrRubro[4];
                        $strBuscar ="";
                    }
                    $request = HelperPaginacion::rubrosGastos($intPaginas,$intPaginaNow,$strBuscar,$filtros);
                }else if($strTipo=="proyecto_bpin"){
                    if($strRubro != ""){
                        $arrRubro = explode("-",$strRubro);
                        $filtros['indicador'] = $arrRubro[0];
                        $filtros['bpin'] = $arrRubro[1];
                        $filtros['meta'] = $arrRubro[2];
                        $filtros['fuente'] = $arrRubro[3];
                        $filtros['dependencia'] = $arrRubro[4];
                        $filtros['vigencia'] = $arrRubro[5];
                        $filtros['medio_pago'] = $arrRubro[6];
                        $strBuscar ="";
                    }
                    if($tipoModificacion == 1){
                        $request = HelperPaginacion::rubrosInversion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros);
                    }else{
                        $request = HelperPaginacion::rubrosPlaneacion($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strProducto,$strBuscar,$filtros);
                    }
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDependencias(){
            if(checkPermiso("r","presupuesto/procesos/modificacion-programacion-presupuestal/crear") ||
            checkPermiso("r","planeacion/procesos/modificacion-proyecto/crear")){
                $strSeccion = strClean($_POST['seccion']);
                $arrBases = getBases();
                $base = array_first(is_array($arrBases) ? array_filter($arrBases,fn($e) => $e['codigo'] == $strSeccion) : []);
                $con = connectBase($base['base'],$base['usuario']);
                $dependencias = getSeccionesPresupuestales("","",$con);
                echo json_encode($dependencias,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function guardar(){
            if(checkPermiso("w","presupuesto/procesos/modificacion-programacion-presupuestal/crear") || 
                checkPermiso("u","presupuesto/procesos/modificacion-programacion-presupuestal/crear") ||
                checkPermiso("w","planeacion/procesos/modificacion-proyecto/crear") || 
                checkPermiso("u","planeacion/procesos/modificacion-proyecto/crear")){
                $data = json_decode(file_get_contents("php://input"),true);
                $diferenciaFuente = boolval($data['diferencia_fuente']);
                $diferenciaDetalle = boolval($data['diferencia_detalle']);
                $modificacion = intval($data['modificacion']);
                $tipoModificacion = intval($data['tipo_modificacion']);
                $arrDetalle = $data['detalle'];
                $arrValid = [
                    "acto_id"=>$data['acto_id'],
                    "modificacion"=>$data['modificacion'],
                    "fecha"=>$data['fecha'],
                    "detalle"=>$arrDetalle
                ];
    
                $arrCampos = [
                    "acto_id"=>"required;acto administrativo",
                    "modificacion"=>"required;tipo de modificación",
                    "fecha"=>"required",
                    "detalle"=>"required;detalle de modificación"
                ];

                $arrErrores = [];
                $errores = validator()->validate($arrCampos,$arrValid)->getErrors();
                $infoDetalle = [];
                if($tipoModificacion == 1){
                    if($diferenciaFuente){
                        $errores['diferencia_fuente'][] = "No puede haber diferencias en las fuentes";
                        $arrErrores[] = $errores;
                    }
        
                    if($diferenciaDetalle){
                        $errores['detalle'][] = "No puede haber diferencias en los rubros";
                        $arrErrores[] = $errores;
                    }
    
                    foreach ($arrDetalle as &$det) {
                        $det['errores'] = [];
                        $tipoCuenta = $det['tipo_cuenta'];
                        $saldo = doubleval($det['saldo']);
                        $ingreso = $det['ingreso']['valor'];
                        $gasto = $det['gasto']['valor'];
                        if($modificacion !=  1){
                            if($tipoCuenta == "I" && $ingreso > $saldo || ($tipoCuenta == "G" || $tipoCuenta == "R") && $gasto > $saldo){
                                $det['errores'][] = "El valor no puede ser mayor al saldo";
                                $arrErrores[] = "El valor no puede ser mayor al saldo";
                            }
                        }

                        $infoDetalle[] = $det["indicador"]."-".$det["nombre_indicador"].
                        "|".$det["meta"]."-".$det["nombre_meta"].
                        "|".$det["bpin"]."-".$det["nombre_bpin"].
                        "|".$det["cuenta"]["codigo"]."-".$det["cuenta"]["nombre"].
                        "|".$det["fuente"]["codigo"]."-".$det["fuente"]["nombre"].
                        "|".$det["seccion"]."-".$det["nombre_seccion"].
                        "|".$det["dependencia"]."-".$det["nombre_dependencia"].
                        "|".$det["vigencia"]."-".$det["nombre_vigencia"].
                        "|".$det["medio_pago"].
                        "|".formatNum($det["ingreso"]["valor"],2).
                        "|".formatNum($det["gasto"]["valor"],2);
                    } 
                }
    
                if(!empty($arrErrores)){
                    $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores,"detalle"=>$arrDetalle];
                }else{
                    try {
                        $this->model->beginTransaction();

                        $this->model->insertDatos($data);
                        $arrResponse = ["status"=>true,"msg"=>"Datos guardados."];

                        if($tipoModificacion == 1){
                            $info = [
                                "cabecera"=>[
                                    "Tipo de modificacion|".$this->tipoModificacion[$data["modificacion"]],
                                    "Acto administrativo|".$data['nombre_acto']["consecutivo"]."-".$data['nombre_acto']["descripcion"],
                                    "Fecha|".HelperVarios::setFecha(["formato"=>"d/m/Y","fecha"=>$data["fecha"]]),
                                ],
                                "detalle"=>[
                                    "columnas"=>[
                                        "Indicador",
                                        "Meta",
                                        "Bpin",
                                        "CCPET",
                                        "Fuente",
                                        "Seccion",
                                        "Dependencia",
                                        "Vig. Gasto",
                                        "Medio pago",
                                        "Ingreso/Credito",
                                        "Gasto/Contracredito"
                                    ],
                                    "contenido"=>$infoDetalle,
                                ]
                            ];
                            
                            HelperVarios::auditoria($data['nombre_acto']["consecutivo"], 'crear',"",$info);
                        }

                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        error_log("Error al guardar modificaciones presupuestales: " . $e->getMessage() . "\nTrace: " . $e->getTraceAsString());
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo."];
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
