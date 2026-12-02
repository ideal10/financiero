<?php
    class Ayuda extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function index($params){
            if(isset($_SESSION['login'])){
                
                $duplicar="";
                if($params != ""){
                    $params = strClean($params);
                    $duplicar ="/".$params;
                    $params = $this->model->selectDato($params)['id'];
                }

                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/principal/ayuda$duplicar"],
                    "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"getSearch(1,'ayuda');isModalAyudaBuscar=true"],
                    "nuevo" => ["mostrar"=>$_SESSION['id'] == 1,"evento"=>"@click","funcion"=>"openModal()"],
                ];

                $data['titulo'] = "AYUDA";
                $data['id'] = $params;
                $data['js'] = "ayuda.js";
                $data['vue'] = true;
                $data['menu']= false;
                $this->view->getView($this,"ayuda",$data);
            }else{
                header("location: ".URL."/principal/inicio");
                die();
            }
        }

        public function getDatosIniciales(){
            $modulos = $this->model->selectDatos();
            echo json_encode($modulos,JSON_UNESCAPED_UNICODE);
        }

        public function getBuscar(){
            $intPaginas = intval($_POST['paginas']);
            $intPaginaNow = intval($_POST['pagina']);
            $strBuscar = replaceChar(strClean($_POST['buscar']));

            $request = $this->model->selectBuscar([
                "pagina_actual"=>$intPaginaNow,
                "por_pagina"=>$intPaginas,
                "buscar"=>$strBuscar
            ]);

            echo json_encode($request,JSON_UNESCAPED_UNICODE);
        }

        public function getDatos($id){
            if($_SESSION['id'] == 1){
                $id = intval($id);
                $request = $this->model->selectDato($id);
                if(!empty($request)){
                    $arrResponse = ["status"=>true,"data"=>$request,"modulos"=>$this->model->selectDatos()];
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Datos no encontrados"];
                }
            }else{
                $arrResponse = ["status"=>false,"msg"=>"No tiene permisos."];
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }

        public function eliminar($id){
            if($_SESSION['id'] == 1){
                $id = intval($id);
                $request = $this->model->selectDato($id);
                if(!empty($request)){
                    try {
                        $this->model->beginTransaction();
                        $this->model->deleteDato($id);
                        $this->model->commit();
                        
                        $arrResponse = ["status"=>true,"msg"=>"Datos eliminados","modulos"=>$this->model->selectDatos()];
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = [
                            "status"=>false,
                            "msg"=>"Ha ocurrido un error, intentelo de nuevo.",
                            "error"=>$e->getTrace()
                        ];
                    }
                    
                }else{
                    $arrResponse = ["status"=>false,"msg"=>"Datos no encontrados"];
                }
            }else{
                $arrResponse = ["status"=>false,"msg"=>"No tiene permisos."];
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            die();
        }

        public function guardar(){
            if($_SESSION['id'] == 1){
                $data = json_decode(file_get_contents("php://input"),true);
                $arrValidaciones = [
                    "titulo"=>"required;Título",
                    "descripcion"=>"required;Descripción",
                ];

                $errores = validator()->validate($arrValidaciones,$data)->getErrors();
                if(!empty($errores)){
                    $arrResponse = ["status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores];
                }else{
                    try {
                        $this->model->beginTransaction();

                        $id = intval($data['id']);
                        if($id == 0){
                            $request =$this->model->insertDatos($data);
                        }else{
                            $request =$this->model->updateDatos($id,$data);
                        }

                        if($request !== "existe" && $request > 0){
                            $arrResponse = [
                                "status"=>true,
                                "msg"=>"Datos guardados",
                                "modulos"=>$this->model->selectDatos()
                            ];
                        }else{
                            $arrResponse = [
                                "status"=>false,
                                "msg"=>"El título ya existe, pruebe con otro",
                            ];
                        }
                        
                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = [
                            "status"=>false,
                            "msg"=>"Ha ocurrido un error, intentelo de nuevo.",
                            "error"=>$e->getTrace()
                        ];
                    }
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
