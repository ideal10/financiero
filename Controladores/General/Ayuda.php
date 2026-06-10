<?php
    class Ayuda extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function index(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"isModalAyudaBuscar=true"],
                    "nuevo" => ["mostrar"=>$_SESSION['id'] == 1,"evento"=>"@click","funcion"=>"openModal()"],
                ];

                $data['titulo'] = "AYUDA";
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

        public function guardar(){
            if($_SESSION['id'] == 1){
                $data = json_decode(file_get_contents("php://input"),true);
                $arrValidaciones = [
                    "titulo"=>"required;Título",
                    "modulo"=>"required;Módulo",
                    "descripcion"=>"required;Descripción",
                ];

                $errores = validator()->validate($arrValidaciones,$data)->getErrors();
                if(!empty($errores)){
                    $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);
                }else{
                    try {
                        $this->model->beginTransaction();
                        $this->model->insertDatos($data);
                        $arrResponse = [
                            "status"=>true,
                            "msg"=>"Datos guardados",
                            "modulos"=>$this->model->selectDatos()
                        ];
                        
                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = array(
                            "status"=>false,
                            "msg"=>"Ha ocurrido un error, intentelo de nuevo.",
                            "error"=>$e->getTrace()
                        );
                    }
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
