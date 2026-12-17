<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;
use Exception;

class CargosAdicionalesController extends Controller
{
    protected $request; // Propiedad para guardar los datos que viene de Axios

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/procesos/cargo-adicional/buscar');
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/buscar"],
                "ventana" => ["mostrar" => true, "url" => URL . "/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/crear"],
            ];
            $data['titulo_pagina'] = "Cargos adicionales";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/cargos_adicionales.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/CargosAdicionales/cargos-adicionales-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/crear"],
                "ventana" => ["mostrar" => true, "url" => URL . "/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Cargos adicionales";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/cargos_adicionales.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/CargosAdicionales/cargos-adicionales-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("u", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/crear"],
                "guardar" => ["mostrar" => true, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/cargo-adicional/buscar"],
                "ventana" => ["mostrar" => true, "url" => URL . "/serv-principal"],
            ];
            $data['titulo_pagina'] = "Cargos adicionales";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Procesos/cargos_adicionales.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/CargosAdicionales/cargos-adicionales-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $data['titulo_pagina'] = "Cargos adicionales";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "listado_otros_cobros";
            $data['data'] = [
                "data_otros_cobros" => $_POST['data_otros_cobros']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/CargosAdicionales/cargos-adicionales-excel", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function datosInicialesCrear()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $servicios = getServicios();
            echo json_encode($servicios, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataUsuarios()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $campoBusqueda = $this->request['search'];
            $limitePagina = $this->request['limite_pagina'];
            $paginaActual = $this->request['pagina_actual'];

            $request = getAllClientesPaginacion($campoBusqueda, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,
                "limit_page" => $limitePaginas,
                "total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDataOtrosCobros()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $campoBusqueda = $this->request['search'];
            $servicioId = $this->request['servicio_id'];
            $limitePagina = $this->request['limite_pagina'];
            $paginaActual = $this->request['pagina_actual'];

            $request = $this->model->getAllOtrosCobrosByEstado('A', $campoBusqueda, $servicioId, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,
                "limit_page" => $limitePaginas,
                "total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getEstadoFactura()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $clienteId = $this->request['cliente_id'];
            $periodo = $this->model->getUlimoPeriodoLiquidado();
            $periodoLiquidado = $periodo['periodo_liquidado'];
            $estado = $this->model->getEstadoFactura($clienteId, $periodoLiquidado);

            if ($estado == null) {
                error("Factura de usuario no ha sido encontrada");
            }

            echo json_encode(['status' => true, 'estado_pago' => $estado], JSON_UNESCAPED_UNICODE);
        }
    }

    public function save()
    {
        if (checkPermiso("w", "servicios-publicos/procesos/cargo-adicional/buscar")) {
            $errores = validator()->validate([
                "fecha" => "required|string; fecha",
                "codigo_usuario" => "required|string ; codigo de usuario",
                "nombre_usuario" => "required|string ; nombre de usuario",
                "usuario_id" => "required; id de usuario",
                "valor_total" => "required|numeric; valor total",
                "listado_cargos_adicionales" => "required|array|array_min:1; listado de cargos adicionales",
            ], $this->request)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            try {
                $datosCabecera = [
                    "fecha" => $this->request['fecha'],
                    "usuario_id" => $this->request['usuario_id'],
                    "valor_total" => $this->request['valor_total'],
                    "estado" => "A"
                ];

                $result = $this->model->insertCargosAdicionales($datosCabecera, $this->request['listado_cargos_adicionales']);

                if ($result['status'] == false) {
                    error("$result[msg]");
                }

                $arrResponse = ["status" => true, "msg" => "Guardado con exito", "id" => $result['id']];
            } catch (Exception $e) {
                error("Error al guardar: " . $e->getMessage());
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
