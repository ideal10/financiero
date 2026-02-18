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
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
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

        public function guardar(){
            if(checkPermiso("r","gestion-humana/procesos/nomina/menu")){
                if(!empty($_POST)){
                    $data = json_decode($_POST['data'],true);
                    $arrValid = [
                        "tipo_acto"=>$data['tipo_acto'],
                        "tipo_acuerdo"=>$data['tipo_acuerdo'],
                        "numero"=>$data['numero'],
                        "fecha"=>$data['fecha'],
                        "descripcion"=>$data['descripcion'],
                    ];

                    $arrCampos = [
                        "tipo_acto"=>"required;tipo de acto",
                        "tipo_acuerdo"=>"required;tipo de acuerdo",
                        "numero"=>"required",
                        "fecha"=>"required",
                        "descripcion"=>"required",
                    ];

                    if($data['tipo_acuerdo'] =="I"){
                        $arrValid['inicial'] = $data['inicial'];
                        $arrCampos['inicial'] = "required";
                    }else{
                        $arrValid['adicion'] = $data['adicion'];
                        $arrValid['reduccion'] = $data['reduccion'];
                        $arrValid['traslado'] = $data['traslado'];
                        $arrCampos['adicion'] = "required";
                        $arrCampos['reduccion'] = "required";
                        $arrCampos['traslado'] = "required";
                    }   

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
                                list($nombre,$tipo) = explode(".",$arrArchivo['name']);
                                $strArchivo = "acto_administrativo_".bin2hex(random_bytes(6)).".$tipo";
                            }
                            $this->model->beginTransaction();
                            if($intId == 0){
                                if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                                    $request = $this->model->insertDatos($data);
                                    $opcion = 1;
                                }
                            }else{
                                if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){
                                    $request = $this->model->updateDatos($data);
                                    $opcion = 2;
                                }
                            }
    
                            if($request > 0){
                                if(!empty($arrArchivo)){uploadFile($arrArchivo,$strArchivo,"/assets/files/");}
                                if($opcion == 1){
                                    $arrResponse = array( "status"=>true, "msg"=>"Datos guardados.", "id"=>getConsecutivoVigencia("ccpetrp","consvigencia")-1);
                                }else{
                                    $arrResponse = array( "status"=>false, "msg"=>"Datos actualizados.");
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
    }
?>
