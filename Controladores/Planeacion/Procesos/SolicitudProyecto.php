<?php
    class SolicitudProyecto extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function crear(){
            if(checkPermiso("w","planeacion/procesos/banco-proyectos/buscar")){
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

        public function ver($params){
            if(checkPermiso("r","planeacion/procesos/banco-proyectos/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/solicitud-proyecto/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/ver/$params"],
                    "pdf" => ["mostrar"=>true,"evento"=>"onclick","funcion"=>"mypop=window.open('".URL.'/planeacion/procesos/solicitud-proyecto/pdf/'.$params."','',''); mypop.focus();"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Solicitud de proyecto";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Planeacion/Procesos/solicitud_proyecto.js";
                $this->view->getView($this,"Planeacion/Procesos/SolicitudProyecto/solicitud-proyecto-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function pdf($params){
           if(checkPermiso("r","planeacion/procesos/banco-proyectos/buscar")){
                $intId = intval($params);
                $request = $this->model->selectDatos($intId);
                if(!empty($request)){
                    $data['titulo_pagina'] = "INSCRIPCIÓN DE PROYECTO BPIN";
                    $data['modulo'] = "PLANEACIÓN ESTRATÉGICA";
                    $data['nombre_archivo'] ="inscripcion_proyecto_bpin_".rand()*1000;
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

        public function buscar(){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/solicitud-proyecto/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/solicitud-proyecto/buscar"],
                ];
                $data['titulo_pagina'] = "Inscripción de proyecto";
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

        public function guardar(){
            if(checkPermiso("r","planeacion/procesos/banco-proyectos/buscar")){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    $arrValid = [
                        "detalle"=>$arrData['detalle'],
                        "fecha_solicitud"=>$arrData['fecha_solicitud'],
                        "solicitante"=>$arrData['solicitante'],
                        "objeto"=>$arrData['objeto'],
                    ];

                    $errores = validator()->validate([ 
                        "detalle"=>"required|min:1",
                        "fecha_solicitud"=>"required;fecha solicitud",
                        "solicitante"=>"required",
                        "objeto"=>"required"
                    ], $arrValid)->getErrors();

                    if(empty($errores)){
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

                        if($request > 0){
                            if($opcion == 1){
                                //insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Crear",$request,"Dependencias","ccpet_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                //insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Editar",$intConsecutivo,"Dependencias","ccpet_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"Este código bpin ya se encuentra inscrito.");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, inténte de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r","planeacion/procesos/banco-proyectos/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true, 
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("contrasolicitudproyecto","codigo"),
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("contrasolicitudproyecto ","codigo")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","planeacion/procesos/banco-proyectos/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strSector = strClean($_POST['sector']);
                $strPrograma = strClean($_POST['programa']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                if($strTipoBusqueda == "sectores"){
                    $request = getPaginacionSectoresPlanIndicativo($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipoBusqueda == "programas"){
                    $request = getPaginacionProgramasPlanIndicativo($intPaginas,$intPaginaNow,$strSector,$strBuscar);
                }else if($strTipoBusqueda == "productos"){
                    $request = getPaginacionProductosPlanIndicativo($intPaginas,$intPaginaNow,$strPrograma,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r")){
                $arrResponse = array(
                    "areas"=>getAreasPlaneacion(),
                );

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getProgramas(){
            if(checkPermiso("r")){
                $strSector = strClean($_POST['sector']);
                echo json_encode(getProgramasBancoProyectos($strSector),JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>