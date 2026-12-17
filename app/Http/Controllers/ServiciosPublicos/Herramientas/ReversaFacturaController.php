<?php
namespace App\Http\Controllers\ServiciosPublicos\Herramientas;

use App\Http\Controllers\Controller;
use Exception;

    class ReversaFacturaController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:servicios-publicos/herramientas/reversa-factura/buscar');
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
                    "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/crear"],
                    "atras" => ["mostrar"=>false,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/buscar"],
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
        public function ver(string $consecutivo = ''){
            if(!empty($_SESSION)){  
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/crear"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/buscar"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/buscar"],
                    "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/buscar"],
                ];
                $data['titulo_pagina'] = "Reversa Factura";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "serv";
                $data['consecutivo'] = $consecutivo;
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
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/crear"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/herramientas/reversa-factura/buscar"],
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
                $arrResponse = ["status"=>true, "novedades" => $request];    
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function validaFecha() {
            if(!empty($_SESSION)) {
                $fecha = $_POST["fecha_reversion"];
                if (checkBlock($_SESSION['cedulausu'], $fecha)) {
                    if ($fecha >= $this->model->getFechaImpresion()) {
                        $arrResponse = ["status"=>true];    
                    } else {
                        $arrResponse = ["status"=>false,"msg"=>"La fecha que ingresaste no puede ser menor a la fecha de impresión de la facturación"];    
                    }
                } else {
                    $arrResponse = ["status"=>false,"msg"=>"La fecha que ingresaste se encuentra bloqueada"];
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
                    $arrResponse = ["status"=>false,"msg"=>"La factura que ingresaste debe estar pendiente de pago"];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    die();
                }
                
                $listadoFacturas = getFacturasPendientePago($requestDatos['id_cliente'], $numeroFactura);
                $requestConceptos = $this->model->getConceptosFactura($listadoFacturas, $numeroFactura);

                if ($requestConceptos["status"] == false) {
                    $arrResponse = ["status"=>false,"msg"=>"No se encontraron conceptos para la factura ingresada"];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    die();
                }

                $arrResponse = ["status"=>true, "data" => $requestDatos, "conceptos" => $requestConceptos["data"]];    
    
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
                $itemsContabilidad = json_decode($_POST['items_contabilidad'], true);

                try {
                    /*
                     * The documents are saved in one transaction; the reversal voucher, written
                     * through VoucherStore, goes last so a refused voucher rolls them all back.
                     */
                    $this->model->beginTransaction();

                    // 1. Reversa factura actual
                    $requestReversa = $this->model->reversaFactura($formData['numeroFactura']);
                    if (!$requestReversa['status']) {
                        throw new Exception("Error al revertir la factura");
                    }

                    // 2. Registra nuevo número de factura
                    $requestInsert = $this->model->insertNumFactura($formData['clienteId'],$formData['corteId']);
                    if (!$requestInsert['status']) {
                        throw new Exception("Error al insertar el nuevo número de factura");
                    }
                    $formData['nuevoNumeroFactura'] = $requestInsert['num_factura'];

                    // 3. Inserción de datos detalle de la factura
                    $requestInsertDatos = $this->model->insertDatosFactura($formData, $items);
                    if (!$requestInsertDatos) {
                        throw new Exception("Error al insertar datos de factura");
                    }

                    // 5. Inserta documento de reversion en servicios publicos
                    $documentoId = $this->model->insertDocumentoRev($formData);
                    if ($documentoId < 0) {
                        throw new Exception("Error al insertar datos de documento de reversion");
                    }

                    // 4. Reversión contable de la factura
                    $requestReversaCont = $this->model->reversaContabilidad($formData['numeroFactura'], $formData['fechaReversion'], $formData['documentoCliente'], $itemsContabilidad, (string) $_SESSION['cedulausu']);
                    if (!$requestReversaCont) {
                        throw new Exception("Error al insertar reversion contable de factura");
                    }

                    $this->model->commit();

                    // 6. Inserta auditoria de movimiento
                    $this->model->auditoria($documentoId);
                    
                    $arrResponse = ["status"=>true,"msg"=>"Guardado ha sido exitoso","id" => $documentoId];   

                } catch (\App\Accounting\Voucher\InvalidVoucherWrite $e) {
                    $this->model->rollBack();
                    $arrResponse = ["status"=>false,"msg"=>"No se guardó la reversión: ".$e->getMessage()];
                } catch (Exception $e) {
                    if ($this->model->inTransaction()) {
                        $this->model->rollBack();
                    }
                    $this->model->reversaGuardado($formData);
                    $arrResponse = ["status"=>false,"msg"=>"Ocurrio un error al guardar","error" => $e->getMessage()];   
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getDataSearch() {
            if(!empty($_SESSION)) {
                $txtSearch = $_POST["search_text"];
                $limitePagina = $_POST["limite_pagina"];
                $paginaActual = $_POST["pagina_actual"];
                $request = $this->model->getDataFacturasReversadas($txtSearch, $limitePagina, $paginaActual);
                $total_paginas = $request['total'];
                $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                    $startPage = max(1, $total_paginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
                $arrResponse = [
                    "data" => $request["data"],
                    "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
                ];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

?>