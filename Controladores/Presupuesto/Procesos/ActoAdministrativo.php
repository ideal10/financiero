<?php
    class ActoAdministrativo extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function crear(){
            if(checkPermiso("w","presupuesto/procesos/acto-administrativo/buscar")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/crear"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] ="Crear";
                $data['tipo_pagina'] = 1;
                $data['vue'] = true;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function ver($params){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/buscar")){
                list($id,$vigencia) = explode(",",$params);
                $request = $this->model->selectDato($id,$vigencia);
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/presupuesto/procesos/acto-administrativo/crear"],
                    "guardar" => ["mostrar"=>$request['estado'] != "N" ? checkPermiso("u") : false,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/ver/$id/$vigencia"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['vue'] = 1;
                $data['consecutivo'] = $id;
                $data['vigencia'] = $vigencia;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/buscar")){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermiso("w"),"url"=>URL."/presupuesto/procesos/acto-administrativo/crear"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/acto-administrativo/buscar"],
                ];
                $data['titulo_pagina'] = "Acto administrativo";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['vue'] = 1;
                $data['js'] = "/Presupuesto/Procesos/acto_administrativo.js";
                $this->view->getView($this,"Presupuesto/Procesos/ActoAdministrativo/acto-administrativo-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function guardar(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/buscar")){
                if(!empty($_POST)){
                    $data = json_decode($_POST['data'],true);
                    $arrValid = [
                        "tipo_acto"=>$data['tipo_acto'],
                        "tipo_acuerdo"=>$data['tipo_acuerdo'],
                        "numero"=>$data['numero'],
                        "fecha"=>$data['fecha'],
                    ];

                    $arrCampos = [
                        "tipo_acto"=>"required;tipo de acto",
                        "tipo_acuerdo"=>"required;tipo de acuerdo",
                        "numero"=>"required;descripcion",
                        "fecha"=>"required",
                    ];

                    $errores = validator()->validate($arrCampos,$arrValid)->getErrors();
                    if(empty($errores)){
                        try {
                            $intId = intval($data['id']);
                            $opcion = "";
    
                            $strArchivo =  "";
                            $arrArchivo = [];
                            $opcion = "";
                            if(isset($_FILES['archivo'])){
                                $arrArchivo = $_FILES['archivo'];
                                $tipo = explode(".",$arrArchivo['name'])[1];
                                $strArchivo = "ptto_acto_administrativo_".bin2hex(random_bytes(12)).".$tipo";
                            }
                            $data['archivo'] = $strArchivo;
                            $this->model->beginTransaction();
                            if($intId == 0){
                                if(checkPermiso("w","presupuesto/procesos/acto-administrativo/buscar")){
                                    $request = $this->model->insertDatos($data);
                                    $opcion = 1;
                                }
                            }else{
                                if(checkPermiso("u","presupuesto/procesos/acto-administrativo/buscar")){
                                    $request = $this->model->updateDatos($data);
                                    $opcion = 2;
                                }
                            }
    
                            if($request > 0){
                                if(!empty($arrArchivo)){uploadFile($arrArchivo,$strArchivo,"/assets/files/");}
                                if($opcion == 1){
                                    $id = getConsecutivoVigencia("ccpetacuerdos","consecutivo");
                                    $arrResponse = array( 
                                        "status"=>true, 
                                        "msg"=>"Datos guardados.", 
                                        "id"=>$id-1,
                                        "vigencia"=>getVigenciaActual(),
                                    );
                                    insertAuditoria("ccpet_auditoria","ccpet_funciones_id",9,"Crear",$id,"Acto administrativo","ccpet_funciones");
                                }else{
                                    $arrResponse = array( "status"=>true, "msg"=>"Datos actualizados.");
                                    insertAuditoria("ccpet_auditoria","ccpet_funciones_id",9,"Editar",$intId,"Acto administrativo","ccpet_funciones");
                                }
                            }
                            $this->model->commit();
                        } catch (Exception $e) {
                            $this->model->rollback();
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getMessage());
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getBuscar(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/buscar")){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strFechaInicial = strClean($_POST['fecha_inicial']);
                    $strFechaFinal = strClean($_POST['fecha_final']);
                    $strBuscar = replaceChar(strClean($_POST['buscar']));
                    $request = $this->model->selectDatos($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$strBuscar);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getDatos(){
            if(checkPermiso("r","presupuesto/procesos/acto-administrativo/buscar")){
                if($_POST){
                    $id = intval($_POST['codigo']);
                    $vigencia = intval($_POST['vigencia']);
                    $request = $this->model->selectDato($id,$vigencia);
                    if(!empty($request)){
                        $arrResponse = [
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivosVigencia("ccpetacuerdos","consecutivo","vigencia",$vigencia),
                        ];
                    }else{
                        $consecutivos = getConsecutivosVigencia("ccpetacuerdos","consecutivo","vigencia",$vigencia);
                        $consecutivo = $consecutivos[count($consecutivos)-1]['id'];
                        $arrResponse = array("status"=>false,"consecutivo"=>$consecutivo);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function anular(){
            if(checkPermiso("d","gestion-humana/procesos/contratos/menu")){
                if($_POST){
                    $id = intval($_POST['id']);
                    $vigencia = intval($_POST['vigencia']);
                    $request = $this->model->selectDato($id,$vigencia);
                    if(!empty($request)){
                        $request = $this->model->deleteDatos($id,$vigencia);
                        if($request == 1){
                            $arrResponse = array("status"=>true,"msg"=>"Se ha anulado correctamente.");
                            insertAuditoria("ccpet_auditoria","ccpet_funciones_id",9,"Anular",$id,"Acto administrativo","ccpet_funciones");
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"No se ha podido anular, intente de nuevo.");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"El acto administrativo que intenta anular no existe.");
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                } 
            }
            die();
        }
    }
?>
