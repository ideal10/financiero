<?php
    class Principal extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function inicio(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['publicaciones'] = $this->model->selectPublicaciones();
                $data['tareas'] = $this->model->selectTareas();
                $data['js'] = "inicio.js";
                $this->view->getView($this,"inicio",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
