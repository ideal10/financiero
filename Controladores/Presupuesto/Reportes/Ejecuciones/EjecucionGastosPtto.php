<?php
    class EjecucionGastosPtto extends Controllers{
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
                    "ventana" => ["mostrar"=>true,"url"=>URL."/ccp-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/gastos"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de gastos";
                $data['modulo'] = "ccpet";
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_ptto.js";
                $this->view->getView($this,"ejecucion-gastos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
