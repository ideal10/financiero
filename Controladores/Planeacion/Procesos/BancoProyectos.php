<?php
    class BancoProyectos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function crear(){
            if(checkPermiso("w","planeacion/procesos/plan-indicativo/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/buscar"],
                ];
                $data['titulo_pagina'] = "Banco de proyectos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/banco_proyectos.js";
                $this->view->getView($this,"Planeacion/Procesos/BancoProyectos/banco-proyectos-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","planeacion/procesos/plan-indicativo/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/banco-proyectos/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/ver/$params"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/buscar"],
                ];
                $data['titulo_pagina'] = "Banco de proyectos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Planeacion/Procesos/banco_proyectos.js";
                $this->view->getView($this,"Planeacion/Procesos/BancoProyectos/banco-proyectos-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/banco-proyectos/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/banco-proyectos/buscar"],
                ];
                $data['titulo_pagina'] = "Banco de proyectos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/banco_proyectos.js";
                $this->view->getView($this,"Planeacion/Procesos/BancoProyectos/banco-proyectos-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r","planeacion/procesos/plan-indicativo/buscar")){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    $arrValid = [
                        "sector"=>$arrData['sector'],
                        "programa"=>$arrData['programa'],
                        "bpin"=>$arrData['bpin'],
                        "seccion"=>$arrData['seccion'],
                        "dependencia"=>$arrData['dependencia'],
                        "estado_proyecto"=>$arrData['estado_proyecto'],
                        "objeto"=>$arrData['objeto'],
                        "rubros"=>$arrData['rubros'],
                    ];

                    $totalRubros = count($arrData['indicadores']);
                    $errores = validator()->validate([
                        "sector"=>"required",
                        "programa"=>"required",
                        "bpin"=>"required|min:13",
                        "seccion"=>"required",
                        "dependencia"=>"required",
                        "objeto"=>"required",
                        "estado_proyecto"=>"required;estado del proyecto",
                        "rubros"=>"array|min:$totalRubros;estructura presupuestal no puede estar sin fuentes y"
                    ],$arrValid)->getErrors();

                    if(empty($errores)){
                        $intConsecutivo = intval($arrData['consecutivo']);
                        $opcion="";

                        if($intConsecutivo == 0){
                            if(checkPermiso("w","planeacion/procesos/plan-indicativo/buscar")){
                                $opcion = 1;
                                $request = $this->model->insertDatos($arrData);
                            }
                        }else{
                            if(checkPermiso("u","planeacion/procesos/plan-indicativo/buscar")){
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
                            $arrResponse = array("status"=>false,"msg"=>"Este código bpin ya existe, por favor cámbielo.");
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
            if(checkPermiso("r","planeacion/procesos/plan-indicativo/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $intVigencia = explode("-",$request['fecha_actualizacion'])[0];
                        $arrDependencias = getSeccionesPresupuestales($request['seccion'],$intVigencia);

                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("plan_banco_proyectos","id"),
                            "secciones"=>getUnidadesPresupuestales(),
                            "dependencias"=>$arrDependencias
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("plan_banco_proyectos ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);

                $intSector = intval($_POST['sector']);
                if($strTipoBusqueda == "fuentes"){
                    $request = getPaginacionFuentes($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipoBusqueda == "sectores"){
                    $request = getPaginacionSectoresPlanIndicativo($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipoBusqueda == "programas"){
                    $request = getPaginacionProgramasPlanIndicativo($intPaginas,$intPaginaNow,$intSector,$strBuscar);
                }else{
                    $strBuscarSector = strClean($_POST['buscar_sector']);
                    $strBuscarPrograma = strClean($_POST['buscar_programa']);
                    $strBuscarSubprograma = strClean($_POST['buscar_subprograma']);
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strBuscarSector,$strBuscarPrograma,$strBuscarSubprograma,$strBuscar);
                }
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","planeacion/procesos/plan-indicativo/buscar")){
                $arrResponse = array(
                    "secciones"=>getUnidadesPresupuestales()
                );

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDependencias(){
            if(checkPermiso("r","planeacion/procesos/plan-indicativo/buscar")){
                $intVigencia = intval($_POST['vigencia']);
                $strSeccion = strClean($_POST['seccion']);
                echo json_encode(getSeccionesPresupuestales($strSeccion,$intVigencia),JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getIndicadores(){
            if(checkPermiso("r","planeacion/procesos/plan-indicativo/buscar")){
                $strPrograma = strClean($_POST['programa']);
                $request = $this->model->selectIndicadores($strPrograma);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
    }
?>