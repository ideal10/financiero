<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class OtrosCobrosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/otros-cobros/buscar');
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/otros-cobros/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/otros-cobros/crear"],
            ];
            $data['titulo_pagina'] = "Otros cobros";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/otros_cobros.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/otros-cobros/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/otros-cobros/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Otros cobros";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/otros_cobros.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("u", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/otros-cobros/crear"],
                "guardar" => ["mostrar" => true,"funcion" => "update()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/otros-cobros/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
            ];
            $data['titulo_pagina'] = "Otros cobros";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Recursos/otros_cobros.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $data['titulo_pagina'] = "OTROS COBROS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "listado_otros_cobros";
            $data['data'] = [
                "data_otros_cobros" => $_POST['data_otros_cobros']
            ];

            $this->view->getView($this, "ServiciosPublicos/Recursos/OtrosCobros/otros-cobros-excel-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* METODOS CREAR */

    public function getDataCrear()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $arrResponse = [
                "conceptos_otros_cobros" => getConceptoContable(10, 'SO'),
                "servicios" => getServicios()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getCuentasPresupuestales()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $dependencia = $_POST['dependencia'];
            echo json_encode($this->model->cuentasPresupuestales($dependencia), JSON_UNESCAPED_UNICODE);
        }
    }

    public function save()
    {
        if (checkPermiso("w", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "nombre" => "required|string; nombre o descripción",
                "servicio" > "required|;servicio",
                "estado" => "required|;estado",
                "concepto_contable" => "required|;concepto contable",
                "cuenta_presupuestal" => "required|string; cuenta presupuestal",
                "fuente" => "required|string;fuente presupuestal"
            ], $data)->getErrors();

            $data['nombre'] = replaceChar(strClean($data['nombre']));
            $data['nombre'] = strtoupper($data['nombre']);

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            $requestId = $this->model->insertOtroCobro($data);
            if ($requestId < 0) {
                error("Error al guardar otro cobro");
            }
            $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Otros Cobros');
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Crear", $requestId);

            $arrResponse = ["status" => true, "msg" => "Datos de otro cobro guardado con éxito", "id" => $requestId];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    /* METODOS BUSCAR */

    public function getInitialDataSearch()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $arrResponse = [
                "servicios" => getServicios()
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataBuscar()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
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
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,"limit_page" => $limitePaginas,"total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function cambiaEstado()
    {
        if (checkPermiso("u", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $otroCobroId = $_POST['id'];
            $estado = $_POST['estado'] == 'A' ? 'I' : 'A';

            $requestUpdate = $this->model->updateEstadoOtroCobro($otroCobroId, $estado);
            if ($requestUpdate < 0) {
                error("Error al actualizar el estado");
            }

            $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Otros Cobros');
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Actualiza", $otroCobroId);

            $arrResponse = ["status" => true, "msg" => "Datos de otro cobro actualizados con éxito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    /* METODOS VER */
    public function getDataVer()
    {
        if (checkPermiso("r", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $otroCobroId = $_POST['id'];
            $request = $this->model->getOtroCobroById($otroCobroId);
            $arrResponse = [
                "conceptos_otros_cobros" => getConceptoContable(10, 'SO'),
                "servicios" => getServicios(),
                "otro_cobro" => $request,
                "consecutivos" => getConsecutivos('srv_otros_cobros', 'id')
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function update()
    {
        if (checkPermiso("u", "servicios-publicos/recursos/otros-cobros/buscar")) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "codigo" => "required|numerico; codigo",
                "nombre" => "required|string; nombre o descripción",
                "servicio" > "required|;servicio",
                "estado" => "required|;estado",
                "concepto_contable" => "required|;concepto contable",
                "cuenta_presupuestal" => "required|string; cuenta presupuestal",
                "fuente" => "required|string;fuente presupuestal"
            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            $request = $this->model->updateOtroCobro($data);
            if ($request < 0) {
                error("Error al actualizar otro cobro");
            }
            $idFuncion = getIdFuncionAuditoria('srv_funciones', 'Otros Cobros');
            insertAuditoria("srv_auditoria", "id_srv_funciones", $idFuncion, "Editar", $data['codigo']);

            $arrResponse = ["status" => true, "msg" => "Datos de otro cobro actualizados con éxito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
