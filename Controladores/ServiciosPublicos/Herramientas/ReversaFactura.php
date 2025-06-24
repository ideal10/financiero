<?php
    class ReversaFactura extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }

        /* --------------------------
                    VISTAS
        --------------------------- */
        public function crear(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/crear/"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/buscar/"],
                ];
                $data['titulo_pagina'] = "Reversa Factura";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "serv";
                $data['js'] = "/ServiciosPublicos/Herramientas/reversa_factura.js";
                $this->view->getView($this,"ServiciosPublicos/Herramientas/ReversaFactura/reversa-factura-crear",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function ver($params){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/crear/"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/buscar/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/buscar/"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/buscar/"],
                ];
                $data['titulo_pagina'] = "Reversa Factura";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "serv";
                $data['consecutivo'] = $params;
                $data['js'] = "/ServiciosPublicos/Herramientas/reversa_factura.js";
                $this->view->getView($this,"ServiciosPublicos/Herramientas/ReversaFactura/reversa-factura-ver",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscar(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/crear/"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios_publicos/herramientas/reversa_factura/buscar/"],
                    "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('buscar')"],
                ];
                $data['titulo_pagina'] = "Reversa Factura";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "serv";
                $data['js'] = "/ServiciosPublicos/Herramientas/reversa_factura.js";
                $this->view->getView($this,"ServiciosPublicos/Herramientas/ReversaFactura/reversa-factura-buscar",$data,true);
            }else{
                header("location: ".URL);
                die();
            }
        }

        /* --------------------------
                    METODOS
        --------------------------- */
        public function getInitialData() {
            if(!empty($_SESSION)) {
                $request = $this->model->getNovedades();
                $arrResponse = array("status"=>true, "novedades" => $request);    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function validaFecha() {
            if(!empty($_SESSION)) {
                $fecha = $_POST["fecha_reversion"];
                if (checkBlock($_SESSION['cedulausu'], $fecha)) {
                    if ($fecha >= $this->model->getFechaImpresion()) {
                        $arrResponse = array("status"=>true);    
                    } else {
                        $arrResponse = array("status"=>false,"msg"=>"La fecha que ingresaste no puede ser menor a la fecha de impresión de la facturación");    
                    }
                } else {
                    $arrResponse = array("status"=>false,"msg"=>"La fecha que ingresaste se encuentra bloqueada");
                }
    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function factura() {
            if(!empty($_SESSION)) {
                $numeroFactura = (int) $_POST["numero_factura"];
                $requestDatos = $this->model->getDatosUsuario($numeroFactura);
                $requestConceptos = $this->model->getConceptosFactura($numeroFactura);
    
                if ($requestDatos["estado_pago"] == 'S') {
                    $arrResponse = array("status"=>true, "data" => $requestDatos, "conceptos" => $requestConceptos);    
                } else {
                    $arrResponse = array("status"=>false,"msg"=>"La factura que ingresaste debe estar pendiente de pago");
                }
    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>
