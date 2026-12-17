<?php
namespace App\Http\Controllers\Planeacion\Procesos;

use App\Http\Controllers\Controller;
use HelperPaginacion;
use HelperVarios;

    class SolicitudProyectoController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:planeacion/procesos/solicitud-proyecto/buscar');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function crear(){
            if(checkPermiso("w","planeacion/procesos/solicitud-proyecto/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Solicitud de proyecto";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/solicitud_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/SolicitudProyecto/solicitud-proyecto-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver(string $consecutivo = ''){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/solicitud-proyecto/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/ver/$consecutivo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                    "pdf" => ["mostrar"=>true,"evento"=>"onclick","funcion"=>"mypop=window.open('".URL.'/planeacion/procesos/solicitud-proyecto/pdf/'.$consecutivo."','',''); mypop.focus();"],
                ];
                $data['titulo_pagina'] = "Solicitud de proyecto";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $consecutivo;
                $data['js'] = "/Planeacion/Procesos/solicitud_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/SolicitudProyecto/solicitud-proyecto-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/solicitud-proyecto/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Solicitudes de proyecto";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/solicitud_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/SolicitudProyecto/solicitud-proyecto-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf(string $id = ''){
           if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                $intId = intval($id);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "SOLICITUD DE PROYECTO BPIN";
                    $data['modulo'] = "PLANEACIÓN ESTRATÉGICA";
                    $data['nombre_archivo'] ="solicitud_proyecto_bpin_".random_int(0, mt_getrandmax())*1000;
                    $data['data'] = $request;
                    $this->view->getView($this,"Planeacion/Procesos/SolicitudProyecto/solicitud-proyecto-pdf",$data,true);
                }else{
                    header("location: ".URL);
                    die();
                }
            }else{
                header("location: ".URL);
                die();
            } 
        }

        

        public function guardar(){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    $arrDetalle = $arrData['detalle'];
                    $arrErrores = [];
                    $arrValid = [
                        "detalle"=>$arrData['detalle'],
                        "fecha_solicitud"=>$arrData['fecha_solicitud'],
                        "solicitante"=>$arrData['solicita'],
                        "objeto"=>$arrData['objeto'],
                    ];

                    $errores = validator()->validate([ 
                        "detalle"=>"required|min:1;detalle bpin",
                        "fecha_solicitud"=>"required;fecha solicitud",
                        "solicitante"=>"required",
                        "objeto"=>"required"
                    ], $arrValid)->getErrors();

                    $arrData['errores'] = $errores;
                    if(!empty($errores)){ array_push($arrErrores,$errores); }

                    foreach ($arrDetalle as &$det) {
                        $indicadores = $det['indicadores_seleccionados'];
                        $errores = validator()->validate(["indicador"=>"required|min:1",],["indicador"=>$indicadores])->getErrors();
                        $det['errores'] = $errores;
                        if(!empty($errores)){ array_push($arrErrores,$errores);}

                        foreach ($indicadores as &$indicador) {
                            $metas = $indicador['metas_seleccionadas'];
                            $actividades = $indicador['actividades'];
                            $errores = validator()->validate(["meta"=>"required|min:1","actividades"=>"required|min:1"],["meta"=>$metas,"actividades"=>$actividades])->getErrors();
                            $indicador['errores'] = $errores;
                            if(!empty($errores)){ array_push($arrErrores,$errores);}

                            foreach ($metas as &$meta) {
                                $fuentes = $meta['fuentes_seleccionadas'];
                                $errores = validator()->validate(["fuente"=>"required|min:1",],["fuente"=>$fuentes])->getErrors();
                                $meta['errores'] = $errores;
                                if(!empty($errores)){ array_push($arrErrores,$errores);}

                                foreach ($fuentes as &$fuente) {
                                    $errores = validator()->validate( ["valor"=>"required",],["valor"=>$fuente['valor']])->getErrors();
                                    $fuente['errores'] = $errores;
                                    if(!empty($errores)){ array_push($arrErrores,$errores);}
                                }
                                $meta['fuentes_seleccionadas'] = $fuentes;
                            }

                            foreach ($actividades as &$actividad) {
                                $errores = validator()->validate(["actividad"=>"required",],["actividad"=>$actividad['descripcion']])->getErrors();
                                $actividad['errores'] = $errores;
                                if(!empty($errores)){ array_push($arrErrores,$errores);}
                            }

                            $indicador['metas_seleccionadas'] = $metas;
                            $indicador['actividades'] = $actividades;
                        }
                        $det['indicadores_seleccionados'] = $indicadores;
                    }

                    $arrData['detalle'] = $arrDetalle;
                    if(empty($arrErrores)){
                        $intConsecutivo = intval($arrData['consecutivo']);
                        $opcion="";

                        if($intConsecutivo == 0){
                            if(checkPermiso("w")){
                                $opcion = 1;
                                $request = $this->model->insertDatos($arrData);
                            }
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;
                                $request = $this->model->updateDatos($intConsecutivo,$arrData);
                            }
                        }

                        if($request !== "existe" && $request > 0){
                            if($opcion == 1){
                                HelperVarios::auditoria($request, 'crear');
                                $arrResponse = ["status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request];
                            }else{
                                HelperVarios::auditoria($intConsecutivo, 'editar');
                                $arrResponse = ["status"=>true,"msg"=>"Datos actualizados correctamente."];
                            }
                        }else if($request =="existe"){
                            $arrResponse = ["status"=>false,"msg"=>"Este código bpin ya se encuentra inscrito."];
                        }else{
                            $arrResponse = ["status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo."];
                        }
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$arrData];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true, 
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("plan_solicitud_proyectos_cab","id"),
                            "areas"=>getAreasPlaneacion(),
                        ];
                    }else{
                        $arrResponse = ["status"=>false,"consecutivo"=>searchConsec("plan_solicitud_proyectos_cab ","id")-1];
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $intBpin = intval($_POST['bpin']);
                $strIndicador = strClean($_POST['indicador']);
                $strMeta = strClean($_POST['meta']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                $strSector = strClean($_POST['sector']);
                $strPrograma = strClean($_POST['programa']);

                if($strTipoBusqueda == "banco_proyectos"){ 
                    $request = HelperPaginacion::bancoProyectos($intPaginas,$intPaginaNow,$strSector,$strPrograma,$strBuscar);
                }else if($strTipoBusqueda == "indicadores"){
                    $request = HelperPaginacion::bancoProyectoIndicadores($intBpin,$intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipoBusqueda == "metas"){
                    $request = HelperPaginacion::bancoProyectoMetas($intBpin,$strIndicador,$intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipoBusqueda == "fuentes"){
                    $request = HelperPaginacion::bancoProyectoFuentes($intBpin,$strIndicador,$strMeta,$intPaginas,$intPaginaNow,$strBuscar);
                }else{
                    $request = $this->model->selectBuscar([
                        "fecha_inicial"=>strClean($_POST["fecha_inicial"]),
                        "fecha_final"=>strClean($_POST["fecha_final"]),
                        "paginas"=>$intPaginas,
                        "pagina"=>$intPaginaNow,
                        "codigo"=>$intCodigo,
                        "buscar"=>$strBuscar,
                        "sector"=>$strSector,
                        "programa"=>$strPrograma
                    ]);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","planeacion/procesos/solicitud-proyecto/buscar")){
                $arrResponse = [
                    "areas"=>getAreasPlaneacion(),
                    "sectores"=>getSectoresBancoProyectos(),
                    "programas"=>getProgramasBancoProyectos(),
                ];

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function changeEstado(){
            if(checkPermiso("d","planeacion/procesos/solicitud-proyecto/buscar")){
                $intId = intval($_POST['id']);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $request = $this->model->deleteDatos($intId);
                    if($request == 1){
                        HelperVarios::auditoria($intId, 'anular');
                        $arrResponse = ["status"=>true,"msg"=>"Se ha anulado correctamente."];
                    }else{
                        $arrResponse = ["status"=>false,"msg"=>"No se ha podido anular, intente de nuevo."];
                    }
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"El código que intenta eliminar no existe."];
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>