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
                if ($requestDatos["estado_pago"] == false) {
                    $arrResponse = array("status"=>false,"msg"=>"La factura que ingresaste debe estar pendiente de pago");
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    die();
                }
                
                $listadoFacturas = getFacturasPendientePago($requestDatos['id_cliente'], $numeroFactura);
                $requestConceptos = $this->model->getConceptosFactura($listadoFacturas, $numeroFactura);

                if ($requestConceptos["status"] == false) {
                    $arrResponse = array("status"=>false,"msg"=>"No se encontraron conceptos para la factura ingresada");
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    die();
                }

                $arrResponse = array("status"=>true, "data" => $requestDatos, "conceptos" => $requestConceptos["data"]);    
    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function saveReversaFactura() {
            if (!empty($_SESSION)) {
                $dataCliente = $this->model->getDataCliente((int) $_POST['numero_factura']);
                // Sanitizar y guardar en $formData
                $formData = [
                    'fechaReversion' => strClean($_POST['fecha_reversion']),
                    'numeroFactura' => (int) $_POST['numero_factura'],
                    'codUsuario' => strClean($_POST['cod_usuario']),
                    'nombreCliente' => strClean($_POST['nombre_cliente']),
                    'documentoCliente' => strClean($_POST['documento_cliente']),
                    'motivo' => replaceChar(strClean($_POST['motivo'])),
                    'clienteId' => $dataCliente['data']['id_cliente'],
                    'corteId' => $dataCliente['data']['id_corte'],
                ];

                $items = json_decode($_POST['items'], true);

                try {
                    // // 1. Reversa factura actual
                    // $requestReversa = $this->model->reversaFactura($formData['numeroFactura']);
                    // if (!$requestReversa['status']) {
                    //     throw new Exception("Error al revertir la factura");
                    // }

                    // // 2. Registra nuevo número de factura
                    // $requestInsert = $this->model->insertNumFactura($formData['clienteId'],$formData['corteId']);
                    // if (!$requestInsert['status']) {
                    //     throw new Exception("Error al insertar el nuevo número de factura");
                    // }
                    // $formData['nuevoNumeroFactura'] = $requestInsert['data']['num_factura'];
                    $formData['nuevoNumeroFactura'] = 65878;

                    // 3. Inserción de datos detalle de la factura
                    $requestInsertDatos = $this->model->insertDatosFactura($formData, $items);
                    if (!$requestInsertDatos['status']) {
                        throw new Exception("Error al insertar datos de factura");
                    }

                } catch (Exception $e) {
                    $this->model->reversaGuardado($formData);
                    $arrResponse = array("status"=>false,"msg"=>"Ocurrio un error al guardar","error" => $e->getMessage());   
                }
            }
            die();
        }
    }

?>