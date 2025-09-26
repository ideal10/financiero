<?php
    class ContratosMenu extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/gestion-humana/procesos/contratos/menu"],
                ];
                $data['titulo_pagina'] = "Contratos laborales";
                $data['nombre_tipo_pagina'] ="Menú";
                $data['modulo'] = "hum";
                $data['js'] = "menu.js";
                $this->view->getView($this,"contratos-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
