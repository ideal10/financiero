<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;

class UsuariosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/procesos/usuarios/buscar');
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/usuarios/crear"],
            ];
            $data['titulo_pagina'] = "Usuarios";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/usuarios.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/Usuarios/usuarios-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/usuarios/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/usuarios/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Usuarios";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/usuarios.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/Usuarios/usuarios-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/usuarios/crear"],
                "guardar" => ["mostrar" => true,"funcion" => "update()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/usuarios/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Usuarios";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Procesos/usuarios.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/Usuarios/usuarios-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "USUARIOS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "listado_usuarios";
            $data['data'] = [
                "data_usuarios" => $_POST['data_usuarios']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/Usuarios/usuarios-excel-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getDataCrear()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "codigo_usuario" => $this->model->getCodigoUsuario(),
                "estratos" => selectAllEstratos(),
                "clases" => selectAllClasesUso(),
                "barrios" => selectAllBarrios(),
                "rutas" => selectAllRutas(),
                "servicios" => $this->model->getAsignacionServicios(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataTercero()
    {
        if (!empty($_SESSION)) {
            $search = strClean($_POST['search']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = getAllTercerosPaginacion($search, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,"limit_page" => $limitePaginas,"total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);
            $dataServicios = json_decode($_POST['data_servicios'], true);

            $errores = validator()->validate([
                "codigo_usuario" => "required|string; codigo de usuario",
                "tipo_predial" => "required|numeric; tipo predial",
                "codigo_catastral" => "string|; codigo catastral",
                "fecha_creacion" => "required; fecha de creacion",
                "estado_servicio" => "required|; estado de servicio",
                "estrato" => "required|numeric; estrato",
                "barrio" => "required|numeric; barrio",
                "ruta" => "required|numeric; ruta",
                "hogar_comunitario" => "numeric|min:0; hogar comunitario",
                "tercero" => "required|numeric; tercero",
                "direccion" => "required|string; direccion"

            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            foreach ($dataServicios as $servicio) {
                $erroresServicios = validator()->validate([
                    "clase_uso" => "required|; Clase de uso",
                    "estado_medidor" => "required|; Estado medidor",
                ], $servicio)->getErrors();
            }

            if (!empty($erroresServicios)) {
                error("Por favor, revise los campos", $erroresServicios);
            }

            if ($this->model->existeCodigoUsuario($data['codigo_usuario']) > 0) {
                error("El código de usuario ya está registrado en el sistema.");
            }

            $requestIdCliente = $this->model->insertCliente($data);
            if ($requestIdCliente <= 0) {
                error("Error al guardar el usuario.");
            }

            $requestIdDireccion = $this->model->insertDireccion($requestIdCliente, $data['direccion']);
            if ($requestIdDireccion <= 0) {
                error("Error al guardar la dirección.");
            }

            $requestServiciosAsignados = $this->model->insertServiciosAsignados($requestIdCliente, $dataServicios);
            if ($requestServiciosAsignados == false) {
                error("Error al guardar los servicios.");
            }

            $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Usuarios');
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Crear", $requestIdCliente);

            $arrResponse = ["status" => true, "msg" => "Datos de usuario guardados con éxito", "id" => $requestIdCliente];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataVer()
    {
        if (!empty($_SESSION)) {
            $clienteId = $_POST['clienteId'];
            $arrResponse = [
                "data_cliente" => $this->model->getDataCliente($clienteId),
                "estratos" => selectAllEstratos(),
                "clases" => selectAllClasesUso(),
                "barrios" => selectAllBarrios(),
                "rutas" => selectAllRutas(),
                "servicios" => $this->model->getDataAsignacionServicios($clienteId),
                "consecutivos" => getConsecutivos("srvclientes", "id")
            ];

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function update()
    {
        if (!empty($_SESSION)) {
            $clienteId = intval($_POST['cliente_id']);
            $data = json_decode($_POST['data'], true);
            $dataServicios = json_decode($_POST['data_servicios'], true);

            $errores = validator()->validate([
                "codigo_usuario" => "required|string; codigo de usuario",
                "tipo_predial" => "required|numeric; tipo predial",
                "codigo_catastral" => "string|; codigo catastral",
                "fecha_creacion" => "required; fecha de creacion",
                "estado_servicio" => "required|; estado de servicio",
                "estrato" => "required|numeric; estrato",
                "barrio" => "required|numeric; barrio",
                "ruta" => "required|numeric; ruta",
                "hogar_comunitario" => "numeric|min:0; hogar comunitario",
                "tercero" => "required|numeric; tercero",
                "direccion" => "required|string; direccion"

            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            foreach ($dataServicios as $servicio) {
                $erroresServicios = validator()->validate([
                    "clase_uso" => "required|; Clase de uso",
                    "estado_medidor" => "required|; Estado medidor",
                ], $servicio)->getErrors();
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
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Editar", $clienteId);

            $arrResponse = ["status" => true, "msg" => "Datos de usuario actualizados con éxito", "id" => $clienteId];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataEstratos()
    {
        if (!empty($_SESSION)) {
            $arrResponse = [
                "estratos" => selectAllEstratos(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataBuscar()
    {
        if (!empty($_SESSION)) {
            $limitePagina = intval($_POST['limite_pagina']);
            $paginaActual = intval($_POST['pagina_actual']);
            $dataSearch = [
                "searchUsuario" => strClean($_POST['search_usuario']),
                "searchTercero" => strClean($_POST['search_tercero']),
                "searchDireccion" => strClean($_POST['search_direccion']),
                "searchEstrato" => strClean($_POST['search_estrato']),
                "searchEstado" => strClean($_POST['search_estado'])
            ];

            $request = $this->model->getAllUsuarios($dataSearch, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,"limit_page" => $limitePaginas,"total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function desactivaUsuario()
    {
        if (!empty($_SESSION)) {
            $clienteId = $_POST['cliente_id'];

            /* Valida si tiene facturas generadas o si esta al día en sus pagos */
            $dataFactura = $this->model->validaEstadoFacturaUsuario($clienteId);
            if (!$dataFactura || $dataFactura == 'P' || $dataFactura == 'N') {
                $request = $this->model->desactivaUsuario($clienteId);
                if ($request > 0) {
                    $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Usuarios');
                    insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Anular", $clienteId);
                    $arrResponse = ["status" => true, "msg" => "Usuario desactivado con exito"];
                    echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
                } else {
                    error("Error en actualizar estado del usuario");
                }
            } else {
                error("El usuario seleccionado no cumple con los requisitos para ser desactivado");
            }
        }
        die();
    }
}
