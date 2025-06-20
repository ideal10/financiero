<?php
    class Retroactivos extends Controllers{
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
                    "ventana" => ["mostrar"=>true,"url"=>URL."/hum-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/tesoreria/pagos/nomina/menu"],
                ];
                $data['titulo_pagina'] = "Retroactivos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "hum";
                $data['js'] = "/GestionHumana/Procesos/Nomina/retroactivos.js";
                $this->view->getView($this,"nomina-retroactivos-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request = $this->model->selectNovedades();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
        }
    }
?>
