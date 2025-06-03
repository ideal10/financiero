<?php
    class DesprendibleNomina extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        public function reporte(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/teso-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TesoEgresoNomina/menu"],
                ];
                $data['titulo_pagina'] = "Egreso de nómina";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Reportes/desprendible_nomina.js";
                $this->view->getView($this,"desprendible-nomina",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
