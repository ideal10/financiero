<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;

class RecaudoAnticipoController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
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
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/recaudo-anticipo/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/recaudo-anticipo/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo de anticipo";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/recaudo-anticipo/crear"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/recaudo-anticipo/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Recaudo de anticipo";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/recaudo-anticipo/crear"],
                "guardar" => ["mostrar" => false,"funcion" => "update()"],
                "buscar" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/recaudo-anticipo/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "pdf" => ["mostrar" => true,"funcion" => "exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Recaudo de anticipo";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_anticipo.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function pdfVer()
    {
        if (!empty($_SESSION)) {
            $dataAnticipo = json_decode($_POST['data'], true);
            $data['titulo_pagina'] = "RECAUDO POR ANTICIPO";
            $data['modulo'] = "SERVICIOS PÚBLICOS";
            $data['nombre_archivo'] = "recaudo_anticipo_" . $dataAnticipo['consecutivo'];
            $data['data'] = $dataAnticipo;
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-pdf-ver", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "RECAUDO DE ANTICIPOS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "listado_anticipos";
            $data['data'] = [
                "data_anticipos" => $_POST['data_anticipos']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoAnticipo/recaudo-anticipo-excel-buscar", $data, true);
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
                "bancos" => getCuentasBanco(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataUsuarios()
    {
        if (!empty($_SESSION)) {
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
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas + 1);
            $arrResponse = [
                "data" => $request["data"],
                "start_page" => $paginaInicial,"limit_page" => $limitePaginas,"total_pages" => $totalPaginas
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getTarifaMensual()
    {
        if (!empty($_SESSION)) {
            $clienteId = $_POST['cliente_id'];
            $estratoId = $this->model->getEstratoUsuario($clienteId);
            $tarifaCargoFijo = $this->model->getTarifaCargoFijo(1, $estratoId);
            $tarifaCostoEstandar = $this->model->getTarifaCostoEstandar(1, $estratoId);
            $tarifaMensual = $tarifaCargoFijo + $tarifaCostoEstandar;

            $arrResponse = ["tarifa_mensual" => $tarifaMensual];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            $data = json_decode($_POST['data'], true);

            $errores = validator()->validate([
                "fecha_recaudo" => "required|string; fecha de recaudo",
                "codigo_usuario" => "required|string; codigo de usuario",
                "tarifa_mensual" => "required|numeric|min:0; tarifa mensual",
                "meses_abonar" => "required|numeric|min:0; meses abonar",
                "total_abono" => "required|numeric|min:0; valor total abonar",
                "medio_pago" => "required|; medio de pago",
            ], $data)->getErrors();

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            $statusBlock = checkBlock($_SESSION['cedulausu'], $data['fecha_recaudo']);

            if ($statusBlock == false) {
                error("Fecha de recaudo se encuentra bloqueada en el sistema");
            }

            /* The payment and its voucher (through VoucherStore) are saved together: a refused voucher rolls the payment back. */
            $this->model->beginTransaction();
            $requestId = $this->model->insertRecaudoAnticipo($data);

            if ($requestId <= 0) {
                $this->model->rollBack();
                error("Error al guardar recaudo de anticipo");
            }

            try {
                $this->model->insertComprobante((int) $requestId, $data, (string) $_SESSION['cedulausu']);
            } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                $this->model->rollBack();
                error("No se guardó el recaudo: " . $e->getMessage());
            }
            $this->model->commit();

            $arrResponse = ["status" => true, "msg" => "Recaudo por anticipo guardado con éxito", "id" => $requestId];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataVer()
    {
        if (!empty($_SESSION)) {
            $anticipoId = $_POST['anticipo_id'];

            $arrResponse = [
                "data" => $this->model->getDataAnticipoPorId($anticipoId),
                "consecutivos" => getConsecutivos('srvrecaudo_anticipo', 'id'),
                "bancos" => getCuentasBanco(),
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDataBuscar()
    {
        if (!empty($_SESSION)) {
            $paramsSearch = [
                "searchId" => $_POST['search_id'],
                "searchUsuario" => $_POST['search_usuario'],
                "searchTercero" => $_POST['search_tercero'],
                "searchEstado" => $_POST['search_estado'],
            ];
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];

            $request = $this->model->getAllDataAnticipos($paramsSearch, $limitePagina, $paginaActual);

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

    public function anularAnticipo()
    {
        if (!empty($_SESSION)) {
            $id = $_POST['id'];

            /* The payment and its voucher (through VoucherStore) are annulled together. */
            $this->model->beginTransaction();
            $requestAnticipo = $this->model->setEstadoAnticipo($id);

            if ($requestAnticipo <= 0) {
                $this->model->rollBack();
                error("Error al anular el anticipo");
            }

            try {
                $this->model->setEstadoComprobante($id, (string) $_SESSION['cedulausu']);
            } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                $this->model->rollBack();
                error("No se anuló el anticipo: " . $e->getMessage());
            }
            $this->model->commit();

            $arrResponse = ["status" => true, "msg" => "Recaudo por anticipo anulado con exito"];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
