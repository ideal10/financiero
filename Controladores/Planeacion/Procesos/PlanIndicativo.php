<?php
    class PlanIndicativo extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function crear(){
            if(checkPermiso("w","parametrizacion/presupuesto/dependencias/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>checkPermiso("w"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/buscar"],
                ];
                $data['titulo_pagina'] = "Plan indicativo";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/plan_indicativo.js";
                $this->view->getView($this,"Planeacion/Procesos/PlanIndicativo/plan-indicativo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/plan-indicativo/crear"],
                    "guardar" => ["mostrar"=>checkPermiso("u"),"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/buscar"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/ver/$params"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/buscar"],
                ];
                $data['titulo_pagina'] = "Plan indicativo";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['consecutivo'] = $params;
                $data['js'] = "/Planeacion/Procesos/plan_indicativo.js";
                $this->view->getView($this,"Planeacion/Procesos/PlanIndicativo/plan-indicativo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/planeacion/procesos/plan-indicativo/crear"],
                    "ventana" => ["mostrar"=>true],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/planeacion/procesos/plan-indicativo/buscar"],
                ];
                $data['titulo_pagina'] = "Plan indicativo";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "para";
                $data['vue'] = 1;
                $data['js'] = "/Planeacion/Procesos/plan_indicativo.js";
                $this->view->getView($this,"Planeacion/Procesos/PlanIndicativo/plan-indicativo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    dep($arrData);exit;
                    $errores = validator()->validate([
                        "vigencia"=>"required|numeric|min:4|max:4;Vigencia",
                        "nombre"=>"required;Nombre",
                        "estado"=>"required;Estado",
                        "seccion"=>"required;Sección",
                        "codigo"=>"required|min:1|max:2;Código",
                    ])->getErrors();

                    if(empty($errores)){
                        $strNombre = strtoupper(strClean($_POST['nombre']));
                        $strEstado = strtoupper(strClean($_POST['estado']));
                        $intSeccion = intval($_POST['seccion']);
                        $strEntidad = strClean($_POST['entidad']);
                        $strCodigo = strtoupper(strClean($_POST['codigo']));
                        $intVigencia = intval($_POST['vigencia']);
                        $intConsecutivo = intval($_POST['consecutivo']);
                        $opcion="";
                        if($intConsecutivo == 0){
                            if(checkPermiso("w")){
                                $opcion = 1;
                                $request = $this->model->insertDatos($strCodigo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado);
                            }
                        }else{
                            if(checkPermiso("u")){
                                $opcion = 2;
                                $request = $this->model->updateDatos($intConsecutivo,$strNombre,$intSeccion,$intVigencia,$strEntidad,$strEstado);
                            }
                        }
                        if($request > 0){
                            if($opcion == 1){
                                insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Crear",$request,"Dependencias","ccpet_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados correctamente.","id"=>$request);
                            }else{
                                insertAuditoria("ccpet_auditoria","ccpet_funciones_id",8,"Editar",$intConsecutivo,"Dependencias","ccpet_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados correctamente.");
                            }
                        }else if($request =="existe"){
                            $arrResponse = array("status"=>false,"msg"=>"La dependencia con este código y vigencia ya existe, pruebe con otro.");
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
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectDatos($intId);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("pptoseccion_presupuestal","id"),
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("pptoseccion_presupuestal ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatosIniciales(){
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                $arrResponse = array(
                    "planes"=>$this->model->selectPlanes(),
                );

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getLineasEstrategicas(){
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                $id = intval($_POST['id_plan']);
                $request = $this->model->selectLineasEstrategicas($id);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","parametrizacion/presupuesto/dependencias/buscar")){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $intCodigo = strClean($_POST['codigo']);
                $intVigencia = strClean($_POST['vigencia']);
                $strSeccion = strClean($_POST['seccion']);
                $strBuscar = strClean($_POST['buscar']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);

                $intSector = intval($_POST['sector']);
                $strPrograma = strClean($_POST['programa']);
                $strProducto = strClean($_POST['producto']);

                if($strTipoBusqueda == "sectores"){
                    $request = getPaginacionSectores($intPaginas,$intPaginaNow,$strBuscar);
                }else if($strTipoBusqueda == "programas"){
                    $request = getPaginacionProgramas($intPaginas,$intPaginaNow,$intSector,$strBuscar);
                }else if($strTipoBusqueda == "productos"){
                    $request = getPaginacionProductos($intPaginas,$intPaginaNow,$strPrograma,$strBuscar);
                }else if($strTipoBusqueda == "indicadores"){
                    $request = getPaginacionIndicadores($intPaginas,$intPaginaNow,$strProducto,$strBuscar);
                }else{
                    $request = $this->model->selectBuscar($intPaginas,$intPaginaNow,$intCodigo,$strSeccion,$intVigencia,$strBuscar);
                }

                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>