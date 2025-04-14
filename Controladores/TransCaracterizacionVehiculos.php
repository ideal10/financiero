<?php
    class TransCaracterizacionVehiculos extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
        }
        //Vistas
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/crear"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites ".$params;
                $data['nombre_tipo_pagina'] = "Ver";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 2;
                $data['consecutivo'] = $params;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransLiquidacionTramite/buscar"],
                ];
                $data['titulo_pagina'] = "liquidación de trámites";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 1;
                $data['js'] = "trans_liquidacion_tramite.js";
                $this->view->getView($this,"trans-liquidacion-tramite-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransCaracterizacionVehiculos/menu"],
                ];
                $data['titulo_pagina'] = "caracterización de vehículos";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['js'] = "trans_caracterizacion_vehiculos.js";
                $this->view->getView($this,"trans-caracterizacion-vehiculos-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
    }
?>
