<?php
    class FormatoFut extends Controllers{
        private $data;

        public function __construct(){
            $this->data = json_decode(file_get_contents("php://input"),true);

            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }
        
        public function formato5(){
            if(true){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/informes/presupuesto/fut/formato-05"],
                ];
                $data['titulo_pagina'] = "Formato FUT 05";
                $data['tipo_pagina'] = 1;
                $data['vue'] = 1;
                $data['js'] = "/Informes/Presupuesto/formato_fut_05.js";
                $this->view->getView($this,"Informes/Presupuesto/formato-fut-05",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getFormato05(){
            $request = $this->model->selectRp($this->data);
            echo json_encode($request,JSON_UNESCAPED_UNICODE);
            die();
        }
    }
?>
