<?php
    class Inicio extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function inicio(){
            if(isset($_SESSION['login'])){
                if (empty($_SESSION['navegacion'])) {
                    getPermisos();
                }
                unset($_SESSION['modulo']);
                unset($_SESSION['permisos']['modulo']);
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['publicaciones'] = $this->model->selectPublicaciones();
                $data['tareas'] = $this->model->selectTareas();
                $data['js'] = "inicio.js";
                $data['menu']= false;
                $this->view->getView($this,"inicio",$data);
            }else{
                header("location: ".URL."/principal/inicio");
                die();
            }
        }

        public function modulo($params){
            $params = strClean($params);
            getPermisos();
            if(isset($_SESSION['login'])){
                $arrModulo = $this->model->selectModulo($params);
                if(!empty($arrModulo)){
                    $id = $arrModulo['id_modulo'];
                    $arrModulo = array_values(array_filter(is_array($_SESSION['navegacion'] ?? null) ? $_SESSION['navegacion'] : [],function($e)use($id){
                        return $id == $e['id'];
                    }))[0] ;

                    $_SESSION['permisos']['modulo'] = $id;
                    $_SESSION['modulo'] = $arrModulo;

                    $data['botones'] = [
                        "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                        "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/principal/modulo/$params"],
                    ];
                    $data['js'] = "modulo.js";
                    $this->view->getView($this,"modulo",$data);
                }else{
                    header("location: ".URL."/principal/inicio");
                    die();
                }
            }else{
                header("location: ".URL."/principal/inicio");
                die();
            }
        }

        public function atajo(){
            if(isset($_SESSION['login'])){
                if($_POST){
                    if(!empty($_POST['shortcut'])){
                        
                        $strComando = strtoupper(strClean($_POST['shortcut']));
                        $arrOpciones = $_SESSION['opciones'];
                        $arrOpcion = array_values(array_filter(is_array($arrOpciones ?? null) ? $arrOpciones : [],function($e)use($strComando){
                            return $strComando == $e['comando'];
                        }))[0];

                        if(!empty($arrOpcion) && $arrOpcion['r']){
                            $arrResponse = array("login"=>$_SESSION['login'],"status"=>true,"route"=>$arrOpcion['url']);
                        }else{
                            $arrResponse = array("login"=>$_SESSION['login'],"status"=>false,"msg"=>"Ruta no encontrada");
                        }
                        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    }
                }
            }
            die();
        }

        public function validarPermisos(){
            $url = $_SERVER['HTTP_REFERER'];
            $flag = $_SESSION['url_permisos'][$url]['r'];
            echo json_encode($flag,JSON_UNESCAPED_UNICODE);
        }

        public function getPublicacion(){
            if($_POST){
                $id = intval($_POST['id']);
                $request = $this->model->selectPublicacion($id);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
