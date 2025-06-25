<?php
    class RetroActivos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/hum-nomina-menu"],
                ];
                $data['titulo_pagina'] = "Retroactivos";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retroactivos.js";
                $this->view->getView($this,"nomina-retroactivos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
