<?php
    class Principal extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        public function inicio(){
            if(isset($_SESSION['login'])){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['publicaciones'] = $this->model->selectPublicaciones();
                $data['tareas'] = $this->model->selectTareas();
                $data['js'] = "inicio.js";
                $data['menu']= false;
                $this->view->getView($this,"inicio",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function modulo($params){
            $params = strClean($params);
            $arrNavegacion = $_SESSION['navegacion'];
            $arrModulo = array_values(array_filter($arrNavegacion,function($e) use($params){
                return $e['ruta'] == $params;
            }))[0];
            if(isset($_SESSION['login'])){
                $_SESSION['modulo'] = $arrModulo;
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/modulo/$params"],
                ];
                $data['js'] = "modulo.js";
                $this->view->getView($this,"modulo",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
