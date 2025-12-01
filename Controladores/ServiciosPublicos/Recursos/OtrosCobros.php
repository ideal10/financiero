<?php
class OtrosCobros extends Controllers{
    public function __construct(){
        session_start();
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
        if(!empty($_SESSION)){
            $data['botones'] = [
                "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/recursos/otros-cobros/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/recursos/otros-cobros/crear"],
            ];
            $data['titulo_pagina'] = "Otros cobros";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/otros_cobros.js";
            $this->view->getView($this,"ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-crear",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function buscar(){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/recursos/otros-cobros/crear"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/recursos/otros-cobros/buscar"],
                "excel" => ["mostrar"=>true,"funcion"=>"exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Otros cobros";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/otros_cobros.js";
            $this->view->getView($this,"ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function ver($params){
        if(!empty($_SESSION)){
            $data['botones'] = [
                "nuevo" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/recursos/otros-cobros/crear"],
                "guardar" => ["mostrar"=>true,"funcion"=>"update()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar"=>true,"url"=>URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Otros cobros";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $params;
            $data['js'] = "/ServiciosPublicos/Recursos/otros_cobros.js";
            $this->view->getView($this,"ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-ver",$data,true);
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
        $arrResponse = array(
            "conceptos_otros_cobros" => getConceptoContable(10, 'SO'),
            "cuentas_presupuestales" => $this->model->cuentasPresupuestales(),
            "servicios" => getServicios()
        );
        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
    }

    public function save() {
        $data = json_decode($_POST['data'], true);
        
        $errores = validator()->validate([
            "nombre"=>"required|string; nombre o descripción",
            "servicio">"required|;servicio",
            "estado"=>"required|;estado",
            "concepto_contable"=>"required|;concepto contable",
            "cuenta_presupuestal"=>"required|string; cuenta presupuestal",
            "fuente"=>"required|string;fuente presupuestal"
        ],$data)->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $requestId = $this->model->insertOtroCobro($data);
        if ($requestId < 0) {
            error("Error al guardar otro cobro");
        }
        $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Otros Cobros');
        insertAuditoria("srv_auditoria","id_srv_funciones",$idFuncion,"Crear",$requestId);

        $arrResponse = ["status" => true, "msg" => "Datos de usuario guardados con éxito", "id" => $requestId];
        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
    }

    public function getDataVer() {
        $clienteId = $_POST['clienteId'];
        $arrResponse = array(
            "data_cliente" => $this->model->getDataCliente($clienteId),
            "estratos" => selectAllEstratos(),
            "clases" => selectAllClasesUso(),
            "barrios" => selectAllBarrios(),
            "rutas" => selectAllRutas(),
            "servicios" => $this->model->getDataAsignacionServicios($clienteId),
            "consecutivos" => getConsecutivos("srvclientes", "id")
        );

        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
    }

    public function update() {
        $clienteId = intval($_POST['cliente_id']);
        $data = json_decode($_POST['data'], true);
        $dataServicios = json_decode($_POST['data_servicios'], true);

        $errores = validator()->validate([
            "codigo_usuario"=>"required|string; codigo de usuario",
            "tipo_predial"=>"required|numeric; tipo predial",
            "codigo_catastral"=>"string|; codigo catastral",
            "fecha_creacion"=>"required; fecha de creacion",
            "estado_servicio"=>"required|; estado de servicio",
            "estrato"=>"required|numeric; estrato",
            "barrio"=>"required|numeric; barrio",
            "ruta"=>"required|numeric; ruta",
            "hogar_comunitario"=>"numeric|min:0; hogar comunitario",
            "tercero"=>"required|numeric; tercero",
            "direccion"=>"required|string; direccion"

        ],$data)->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        foreach ($dataServicios as $servicio) {
            $erroresServicios = validator()->validate([
                "clase_uso"=>"required|; Clase de uso",
                "estado_medidor"=>"required|; Estado medidor",
            ],$servicio)->getErrors();
        }

        if (!empty($erroresServicios)) {
            error("Por favor, revise los campos", $erroresServicios);
        }

        if ($this->model->updateCliente($clienteId, $data) <= 0) {
            error("Error al actualizar usuario");
        }

        if ($this->model->updateDireccion($clienteId, $data['direccion']) <= 0) {
            error("Error al actualizar la dirección");
        }

        if ($this->model->updateServiciosAsignados($clienteId, $dataServicios) == false) {
            error("Error al actualizar los servicios asignados");
        }
        
        $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Usuarios');
        insertAuditoria("srv_auditoria","id_srv_funciones",$idFuncion,"Editar",$clienteId);

        $arrResponse = ["status" => true, "msg" => "Datos de usuario actualizados con éxito", "id" => $clienteId];
        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);  
    }

    public function getInitialDataSearch() {
        $arrResponse = array(
            "servicios" => getServicios()
        );
        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
    }

    public function getDataBuscar() {
        $limitePagina = intval($_POST['limite_pagina']);
        $paginaActual = intval($_POST['pagina_actual']);
        $filtros = [
            "filtroBusqueda" => strClean($_POST['filtro_busqueda']),
            "filtroServicio" => strClean($_POST['filtro_servicio']),
            "filtroEstado" => strClean($_POST['filtro_estado'])
        ];

        $request = $this->model->getAllOtrosCobros($filtros, $limitePagina, $paginaActual);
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

    public function desactivaUsuario() {
        $clienteId = $_POST['cliente_id'];

        /* Valida si tiene facturas generadas o si esta al día en sus pagos */
        $dataFactura = $this->model->validaEstadoFacturaUsuario($clienteId);
        if (!$dataFactura || $dataFactura == 'P') {
            $request = $this->model->desactivaUsuario($clienteId);
            if ($request > 0) {
                $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Usuarios');
                insertAuditoria("srv_auditoria","id_srv_funciones",$idFuncion,"Anular",$clienteId);
                $arrResponse = ["status" => true, "msg" => "Usuario desactivado con exito"];
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);  
            } else {
                error("Error en actualizar estado del usuario");
            }
        } else {
            error("El usuario seleccionado no cumple con los requisitos para ser desactivado");
        }
    }
}