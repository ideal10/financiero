<?php
class RecaudoAnticipo extends Controllers{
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
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-anticipo/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-anticipo/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo anticipo";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-anticipo/crear"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-anticipo/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Recaudo anticipo";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/usuarios-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-anticipo/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/recaudo-anticipo/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Recaudo anticipo";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this,"ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-ver",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(!empty($_SESSION)){
            $data['titulo_pagina'] = "USUARIOS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] ="listado_usuarios";
            $data['data'] = [
                "data_usuarios" => $_POST['data_usuarios']
            ];
            
            $this->view->getView($this,"ServiciosPublicos/Procesos/Usuarios/usuarios-excel-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataCrear() {
        if(!empty($_SESSION)) {
            $arrResponse = array(
                "bancos" => getCuentasBanco(),
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataUsuarios() {
        if(!empty($_SESSION)) {
            $paramsSearch = [
                "searchUsuario" => $_POST['search_usuario'],
                "searchTercero" => $_POST['search_tercero'],
                "searchDireccion" => $_POST['search_direccion'],
            ];
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getUsuariosSinDeuda($paramsSearch, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas+1);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$paginaInicial,"limit_page"=>$limitePaginas,"total_pages"=>$totalPaginas
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getTarifaMensual() {
        if(!empty($_SESSION)) {
            $clienteId = $_POST['cliente_id'];
            $estratoId = $this->model->getEstratoUsuario($clienteId);
            $tarifaCargoFijo = $this->model->getTarifaCargoFijo(1, $estratoId);
            $tarifaCostoEstandar = $this->model->getTarifaCostoEstandar(1, $estratoId);
            $tarifaMensual = $tarifaCargoFijo + $tarifaCostoEstandar;
            
            $arrResponse = array("tarifa_mensual" => $tarifaMensual);
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save() {
        if(!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "fecha_recaudo"=>"required|string; fecha de recaudo",
                "codigo_usuario"=>"required|string; codigo de usuario",
                "tarifa_mensual"=>"required|numeric|min:0; tarifa mensual",
                "meses_abonar"=>"required|numeric|min:0; meses abonar",
                "total_abono"=>"required|numeric|min:0; valor total abonar",
                "medio_pago"=>"required|; medio de pago",
            ],$data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            $requestId = $this->model->insertRecaudoAnticipo($data);

            $arrResponse = ["status" => true, "msg" => "Recaudo por anticipo guardado con éxito"];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}