<?php
class Comprobante extends Controllers{
    public function __construct(){
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
                "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "atras" => ["mostrar"=>false,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "cont";
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Procesos/comprobante.js";
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }
    public function ver($params){
        if(!empty($_SESSION)){  
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>false,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "pdf" => ["mostrar"=>false,"funcion"=>"exportData('pdf')"],
                "atras" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar/"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "cont";
            $data['consecutivo'] = $params;
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Procesos/comprobante.js";
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }
    public function buscar($params){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/cont-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/contabilidad/procesos/comprobantes/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
                "pdf" => ["mostrar"=>true,"funcion"=>"exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Comprobante Contable";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "cont";
            $data['consecutivo'] = $params;
            $data['vue'] = true;
            $data['js'] = "/Contabilidad/Procesos/comprobante.js";
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelFormato(){
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "FORMATO CARGUE DE COMPROBANTE CONTABLE";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] ="formato_comprobante_manual_".rand()*1000;;
            $data['data'] = $_POST['data'];
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-formato-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "COMPROBANTE CONTABLE";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] ="comprobante_contable_".$_POST['consecutivo'];
            $data['data'] = [
                "tipo_comprobante" => $_POST['tipo_comprobante'],
                "consecutivo" => $_POST['consecutivo'],
                "fecha" => $_POST['fecha'],
                "items" => $_POST['items']
            ];
            
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-excel-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdfBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "COMPROBANTE CONTABLE";
            $data['modulo'] = "CONTABILIDAD";
            $data['nombre_archivo'] ="comprobante_contable_";
            $data['data'] = [
                "categoria" => $_POST['categoria'],
                "tipo_comprobante" => $_POST['tipo_comprobante'],
                "consecutivo" => $_POST['consecutivo'],
                "fecha" => $_POST['fecha'],
                "concepto" => $_POST['concepto'],
                "estado" => $_POST['estado'],
                "items" => $_POST['items']
            ];
            $this->view->getView($this,"Contabilidad/Procesos/Comprobante/comprobante-pdf-buscar",$data,true);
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
            $arrResponse = array("tipo_comprobantes" => getAllTipoComprobantes('', 'N'), "centro_costos" => getAllCentroCostos(), "fecha_bloqueo" => getFechaBlock($_SESSION['cedulausu']));
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getConsecutivo() {
        if(!empty($_SESSION)) {
            $tipoComprobante = strClean($_POST['tipo_comprobante']);
            $consecutivo = $this->model->getConsecutivoComprobante($tipoComprobante);
            $arrResponse = array("consecutivo" => $consecutivo);    
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();   
    }

    public function cuentasContables() {
        if(!empty($_SESSION)) {
            $campoBusqueda = $_POST['search'];
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];
            $request = $this->model->getAllCuentas($campoBusqueda, $limitePagina, $paginaActual);
            $total_paginas = $request['total'];
            $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function nombreCuentaContable() {
        if(!empty($_SESSION)) {
            $cuenta = replaceChar(strClean($_POST['cuenta']));
            $arrResponse = $this->model->getNameCuentaContable($cuenta);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function terceros() {
        if(!empty($_SESSION)) {
            $campoBusqueda = $_POST['search'];
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];
            $request = $this->model->getAllTerceros($campoBusqueda, $limitePagina, $paginaActual);
            $total_paginas = $request['total'];
            $startPage = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($startPage + CANT_BTNS - 1 > $total_paginas) {
                $startPage = max(1, $total_paginas - CANT_BTNS + 1);
            }
            $limitPages = min($startPage + CANT_BTNS, $total_paginas+1);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$total_paginas
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function nombreTercero() {
        if(!empty($_SESSION)) {
            $documento = replaceChar(strClean($_POST['documento']));
            $dataTercero = getTercero($documento);
    
            if (!empty($dataTercero)) {
                $arrResponse = array("status" => true, "nombre" => $dataTercero['nombre']);
            } else {
                $arrResponse = array("status" => false, "msg" => "Este tercero no esta creado en el sistema");
            }
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function cargueFormato() {
        if (!empty($_SESSION)) {
            $data = [];
            $error = false;
            $tmpfname = $_FILES['file']['tmp_name'];
            $excelReader = PHPExcel_IOFactory::createReaderForFile($tmpfname);
            $excelObj = $excelReader->load($tmpfname);
            $hojaDatos = $excelObj->getSheet(0);
            $lastRowFormatos = $hojaDatos->getHighestRow();

            for ($i=4; $i <= $lastRowFormatos ; $i++) {
                $cuenta = (int) $hojaDatos->getCell("A$i")->getValue();
                $tercero = (int) $hojaDatos->getCell("B$i")->getValue();
                $centroCosto = str_pad($hojaDatos->getCell("C$i")->getValue(), 2, "0", STR_PAD_LEFT); //Agregar un cero por delante
                $detalle = replaceChar(strClean($hojaDatos->getCell("D$i")->getValue())); //Limpiar
                $valorDebito = round($hojaDatos->getCell("E$i")->getValue(), 2); //redondear a dos cifras
                $valorCredito = round($hojaDatos->getCell("F$i")->getValue(), 2); //redondear a dos cifras

                $requestCuenta = $this->model->existeCuentaContable($cuenta);
                if (empty($requestCuenta)) {
                    $error = true;
                    $arrResponse = array("status" => false, "msg" => "La cuenta $cuenta en la fila $i no existe en el catálogo de cuentas o no corresponde a una cuenta auxiliar. Por favor, verifique la información e intente nuevamente.");
                    goto salir;
                }

                $requestTercero = getTercero($tercero);
                if (empty($requestTercero)) {
                    $error = true;
                    $arrResponse = array("status" => false, "msg" => "El tercero $tercero en la fila $i no existe en la base de datos de terceros del sistema. Por favor, verifique la información e intente nuevamente.");
                    goto salir;
                }

                $requestCentroCosto = $this->model->existeCentroCosto($centroCosto);
                if (empty($requestCentroCosto)) {
                    $error = true;
                    $arrResponse = array("status" => false, "msg" => "El centro de costo $centroCosto en la fila $i no esta creado en el sistema. Por favor, verifique la información e intente nuevamente.");
                    goto salir;
                }

                $nombreCuenta = $requestCuenta['nombre'];
                $nombreTercero = $requestTercero['nombre'];
                $nombreCentroCosto = $requestCentroCosto['nombre'];

                $arrTemp = [
                    "numero_cuenta" => $cuenta,
                    "cuenta" => $cuenta . " - " . $nombreCuenta,
                    "documento" => $tercero,
                    "tercero" => $tercero . " - " . $nombreTercero,
                    "nombre_centro_costo" => $nombreCentroCosto,
                    "centro_costo" => $centroCosto,
                    "detalle" => $detalle,
                    "valor_debito" => $valorDebito,
                    "valor_debito_format" => number_format($valorDebito, 2),
                    "valor_credito" => $valorCredito,
                    "valor_credito_format" => number_format($valorCredito, 2)
                ];
                
                array_push($data, $arrTemp);
            }

            if ($error == false) {
                //Se genera un error en las validaciones
                $arrResponse = array("status" => true, "data" => $data);
            }

            salir:

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save() {
        if (!empty($_SESSION)) {
            $arrCab = [
                "tipo_comprobante" => $_POST['tipo_comprobante'],
                "fecha" => $_POST['fecha'],
                "concepto" => replaceChar(strClean($_POST['concepto']))
            ];
            if (checkBlock($_SESSION['cedulausu'], $arrCab['fecha'])) {
                $arrItems = json_decode($_POST['items'], true);
    
                $requestSave = $this->model->insertComprobante($arrCab, $arrItems);
    
                if ($requestSave['status']) {
                    $categoria = $this->model->getCategoriaComprobante($arrCab['tipo_comprobante']);
                    $arrResponse = array("status" => true, "msg" => "Comprobante contable guardado con exito!", "categoria" => $categoria, "consecutivo" => $requestSave['consecutivo']);
                } else {
                    $arrResponse = array("status" => false, "msg" => "Error al guardar el comprobante");
                }
            } else {
                $arrResponse = array("status" => false, "msg" => "La fecha seleccionada se encuentra bloqueada por el administrador");
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getInitialSearch() {
        if (!empty($_SESSION)) {
            $arrResponse = array("categorias" => $this->model->getAllCategorias(), "centro_costos" => getAllCentroCostos());
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function tipoComprobantes() {
        if (!empty($_SESSION)) {
            $categoria = $_POST['categoria'];
            $arrResponse = array("tipo_comprobantes" => getAllTipoComprobantes($categoria));
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function dataComprobante() {
        if (!empty($_SESSION)) {
            $tipoComprobante = $_POST['tipo_comprobante'];
            $consecutivo = $_POST['consecutivo'];

            $arrCabecera = $this->model->getCabeceraComprobanteContable($tipoComprobante, $consecutivo);
            $bloqueEditar = $this->model->getFijo($tipoComprobante);
            if (!empty($arrCabecera)) {
                $revComprobante = $this->model->existeRevComprobante($tipoComprobante, $arrCabecera['numerotipo']);
                $arrItems = $this->model->getDetalleComprobante($tipoComprobante, $arrCabecera['numerotipo']);
                $consecutivos = $this->model->getAllConsecs($tipoComprobante);
                $arrResponse = array("status" => true, "arr_cabecera" => $arrCabecera, "arr_items" => $arrItems, "consecutivos" => $consecutivos, "rev_comprobante" => $revComprobante, "fijo" => $bloqueEditar);
            }
            else {
                $arrResponse = array("status" => false);
            }
            
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update() {
        if (!empty($_SESSION)) {
            $tipoComprobante = $_POST['tipo_comprobante'];
            $consecutivo = $_POST['consecutivo'];
            $fecha = $_POST['fecha'];
            $concepto = replaceChar(strClean($_POST['concepto']));
            $items = json_decode($_POST['items'], true);

            if (checkBlock($_SESSION['cedulausu'], $fecha)) {
                if ($this->model->deleteComprobanteDet($tipoComprobante, $consecutivo)) {
                    if ($this->model->insertComprobanteDet($tipoComprobante, $consecutivo, $fecha, $items)) {
                        $this->model->updateComprobanteCab($tipoComprobante, $consecutivo, $fecha, $concepto);
                        $arrResponse = array("status" => true, "msg" => "Comprobante actualizado con exito!");    
                    } else {
                        $arrResponse = array("status" => false, "msg" => "Error al actualizar comprobante");    
                    }
                } else {
                    $arrResponse = array("status" => false, "msg" => "Error al actualizar comprobante");
                }
            } else {
                $arrResponse = array("status" => false, "msg" => "Fecha de comprobante se encuentra bloqueada!");
            }
            
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function anular() {
        if (!empty($_SESSION)) {
            $tipoComprobante = $_POST['tipo_comprobante'];
            $consecutivo = $_POST['consecutivo'];
            $fecha = $_POST['fecha'];

            if (checkBlock($_SESSION['cedulausu'], $fecha)) {
                if ($this->model->anulaComprobante($tipoComprobante, $consecutivo)) {
                    $arrResponse = array("status" => true, "msg" => "Comprobante anulado con exito!");    
                } else {
                    $arrResponse = array("status" => false, "msg" => "Error al anular comprobante");    
                }
            } else {
                $arrResponse = array("status" => false, "msg" => "Fecha de comprobante se encuentra bloqueada!");
            }

            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}