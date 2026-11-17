<?php
    class Retroactivos extends Controllers{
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

        public function crear(){
            if(checkPermiso("w","gestion-humana/procesos/nomina/menu")){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/retroactivos"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Retroactivos";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retroactivos.js";
                $this->view->getView($this,"retroactivos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
