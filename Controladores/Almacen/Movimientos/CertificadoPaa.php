<?php
class CertificadoPaa extends Controllers{
    public function __construct(){
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        parent::__construct();
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear(){
        if(checkPermiso("w", "almacen/movimientos/certificado-paa/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/almacen/movimientos/certificado-paa/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/almacen/movimientos/certificado-paa/crear"],
            ];
            $data['titulo_pagina'] = "Expedir certificado PAA";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['vue'] = true;
            $data['js'] = "/Almacen/Movimientos/certificado_paa.js";
            $this->view->getView($this,"Almacen/Movimientos/CertificadoPaa/certificado-paa-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(checkPermiso("r", "almacen/movimientos/certificado-paa/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/almacen/movimientos/certificado-paa/crear"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/almacen/movimientos/certificado-paa/buscar"],
                "excel" => ["mostrar"=>false,"funcion"=>"exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Expedir certificado PAA";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Almacen/Movimientos/certificado_paa.js";
            $this->view->getView($this,"Almacen/Movimientos/CertificadoPaa/certificado-paa-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(checkPermiso("u", "almacen/movimientos/certificado-paa/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/almacen/movimientos/certificado-paa/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/almacen/movimientos/certificado-paa/buscar"],
                "pdf" => ["mostrar" => true, "funcion" => "exportarPdf()"]
            ];
            $data['titulo_pagina'] = "Expedir certificado PAA";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/Almacen/Movimientos/certificado_paa.js";
            $this->view->getView($this,"Almacen/Movimientos/CertificadoPaa/certificado-paa-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function pdf() {
        if(checkPermiso("r", "almacen/movimientos/certificado-paa/buscar")) {
            $dataCab = json_decode($_POST['data_cab'], true);
            $data['titulo_pagina'] = "CERTIFICADO DE PLAN ANUAL DE ADQUISICIÓN";
            $data['modulo'] = "ALMACEN";
            $data['nombre_archivo'] ="certificado_plan_anual_adquisicion_" . $dataCab['codigo'];
            $data['data_cab'] = $dataCab;
            $data['data_productos'] = $_POST['data_productos'];
            $this->view->getView($this,"Almacen/Movimientos/CertificadoPaa/certificado-paa-pdf",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function getPlanAnulAdquisicion() {
        if(checkPermiso("r", "almacen/movimientos/certificado-paa/buscar")) {
            $campoBusqueda = $_POST['search'];
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getAllPaaPaginacion($campoBusqueda, $limitePagina, $paginaActual);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$request["start_page"],
                "limit_page"=>$request["limit_page"],
                "total_pages"=>$request["total_pages"]
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataPaa() {
        if(checkPermiso("r", "almacen/movimientos/certificado-paa/buscar")) {
            $productos = json_decode($_POST['productos'], true);
            $codigoPaa = $_POST['codigo_paa'];

            $productosNew = $this->model->getNombresUNSPSC($productos);
            $valorSolicitado = $this->model->getValorTotalSolicitadoPaa($codigoPaa);

            $arrResponse = array(
                "data" => $productosNew,
                "valor_solicitado" => $valorSolicitado
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function saveCertificado() {
        if(checkPermiso("w", "almacen/movimientos/certificado-paa/buscar")) {
            $data = json_decode($_POST['data'], true);
            $productos = json_decode($_POST['productos'], true);

            // Reglas de validación para variables escalares
            $errores = validator()->validate([
                'fecha' => 'required|date; Fecha del certificado',
                'codigo_paa' => 'required|numeric; Código PAA',
                'objeto' => 'required|string; Objeto',
                'valor_solicitado' => 'required|numeric; Valor solicitado'
            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            $requestId = $this->model->insertCertificado($data);
            if ($requestId < 0) {
                error("Error al guardar el certificado");
            }

            $request = $this->model->insertProductosCertificado($requestId, $productos);

            if ($request == false) {
                error("Error al guardar productos a certificar");
            }

            $arrResponse = ["status" => true, "msg" => "Certificado guardado con exito", "id" => $requestId];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function getCertificados() {
        if(checkPermiso("r", "almacen/movimientos/certificado-paa/buscar")) {
            $campoBusqueda = [
                "search_certificado" => $_POST['search_certificado'],
                "search_paa" => $_POST['search_paa'],
                "search_estado" => $_POST['search_estado']
            ];
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getAllCertificadosPaginacion($campoBusqueda, $limitePagina, $paginaActual);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$request["start_page"],
                "limit_page"=>$request["limit_page"],
                "total_pages"=>$request["total_pages"]
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function anularCertificado() {
        if(checkPermiso("u", "almacen/movimientos/certificado-paa/buscar")) {
            $id = $_POST['id'];

            $requestUpdate = $this->model->updateEstadoCertificado($id, "N");

            if ($requestUpdate < 0) {
                error("Error al anular certificado");
            }

            $arrResponse = array("status" => true, "msg" => "Certificado anulado con exito");
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataVisualizar() {
        if(checkPermiso("r", "almacen/movimientos/certificado-paa/buscar")) {
            $id = $_POST['id'];

            $requestCab = $this->model->getDataCertificadoById($id);
            $requestDet = $this->model->getDataDetalleCertificadoById($id);

            $arrResponse = array(
                "data_cab" => $requestCab,
                "data_det"=>$requestDet,
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }

    public function update() {
        if(checkPermiso("u", "almacen/movimientos/certificado-paa/buscar")) {
            $id = $_POST['id'];
            $fecha = $_POST['fecha'];
            $valor = $_POST['valor'];
            $valorPaa = $_POST['valor_paa'];
            $codigoPaa = $_POST['codigo_paa'];

            $totalSolicitado = $this->model->getTotalSolicitado($id, $codigoPaa);
            $totalSolicitado = $totalSolicitado == null ? 0 : $totalSolicitado;
            $saldoPaa = $valorPaa - $totalSolicitado;

            if ($valor > $saldoPaa) {
                error("No tiene saldo suficiente en este plan anual de adquisición");
            }

            $requestUpdate = $this->model->updateDataCertificado($id, $fecha, $valor);
             if ($requestUpdate < 0) {
                error("Error al actualizar certificado");
            }

            $arrResponse = array("status" => true, "msg" => "Certificado actualizado con exito");
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
    }
}