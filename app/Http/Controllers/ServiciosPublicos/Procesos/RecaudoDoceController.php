<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;

class RecaudoDoceController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/procesos/recaudo-doce/buscar');
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (checkPermiso("w", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/recaudo-doce/buscar"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/recaudo-doce/crear"],
            ];
            $data['titulo_pagina'] = "Recaudo de factura";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_doce.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/recaudo-doce/crear"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/recaudo-doce/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Recaudo de factura";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_doce.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/recaudo-doce/crear"],
                "guardar" => ["mostrar" => false, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/recaudo-doce/buscar"],
                "ventana" => ["mostrar" => true],
                "pdf" => ["mostrar" => true, "funcion" => "exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Recaudo de factura";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Procesos/recaudo_doce.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function pdfVer()
    {
        if (checkPermiso("r")) {
            $dataRecaudo = json_decode($_POST['data'], true);
            $data['titulo_pagina'] = "RECAUDO DE FACTURA";
            $data['modulo'] = "SERVICIOS PÚBLICOS";
            $data['nombre_archivo'] = "recaudo_factura_" . $dataRecaudo['consecutivo'];
            $data['data'] = $dataRecaudo;
            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-pdf", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r")) {
            $data['titulo_pagina'] = "RECAUDO DE FACTURAS";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "recaudos_facturas";
            $data['filtros'] = [
                "filtro_busqueda" => $_POST['filtro_busqueda'],
                "limite_pagina" => $_POST['limite_pagina'],
                "pagina_actual" => $_POST['pagina_actual']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/RecaudoDoce/recaudo-doce-excel", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /* Metodos */
    public function getDataFactura()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $numeroFactura = $this->request['numero_factura'];
            $requestEstado = $this->model->getEstadoFactura($numeroFactura);

            if ($requestEstado == false) {
                error("Factura no ha sido encontrada");
            }

            if ($requestEstado['estado_pago'] != "S") {
                error("Factura no se encuentra pendiente de pago");
            }

            $dataCliente = $this->model->getDataCliente($requestEstado['id_cliente']);
            $valorFactura = $this->model->getValorFactura($numeroFactura);

            $arrResponse = [
                "status" => true,
                "data_cliente" => $dataCliente,
                "valor_factura" => $valorFactura
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (checkPermiso("w", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $errores = validator()->validate([
                "numero_factura" => "required|number; numero de factura",
                "cliente_id" => "required|number; usuario id",
                "medio_pago" => "required; medio de pago",
                "concepto" => "required|string; concepto de pago",
                "fecha" => "required|string; fecha de recaudo",
                "valor_pago" => "required|number; valor de pago",
                "documento" => "required|string; documento de tercero",
                "nombre" => "required|string; nombre de tercero",
                "codigo_usuario" => "required; codigo de usuario",
            ], $this->request)->getErrors();

            $cuentaCaja = $this->model->getCuentaCaja();
            $this->request['numero_cuenta'] =  $this->request['numero_cuenta'] != "" ? $this->request['numero_cuenta'] : $cuentaCaja;

            if (!empty($errores)) {
                error("Por favor, revise los campos", $errores);
            }

            $requestId = $this->model->insertReciboCaja($this->request);

            if ($requestId <= 0) {
                error("Error al guardar recaudo de factura");
            }

            $requestUpdateRow = $this->model->updateEstadoFactura($this->request['numero_factura'], 'P');

            if ($requestUpdateRow <= 0) {
                error("Error al actualizar estado de pago de la factura");
            }

            $arrResponse = ["status" => true, "msg" => "Recaudo de factura realizado con exito", "id" => $requestId];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getRecaudosFacturas()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $dataRecaudos = $this->model->getAllRecaudosFacturas($this->request['filtro_busqueda'], $this->request['limite_pagina'], $this->request['pagina_actual']);
            echo json_encode($dataRecaudos, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getDatosInicialesVer()
    {
        if (checkPermiso("r", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $consecutivo = $this->request['consecutivo'];
            $datosRecaudo = $this->model->getDatosRecaudoByConsecutivo($consecutivo);
            $arrResponse = [
                "status" => true,
                "data_recaudo" => $datosRecaudo,
                "consecutivos" => getConsecutivos('srvrecibo_caja', 'consecutivo')
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function anularRecaudo()
    {
        if (checkPermiso("u", "servicios-publicos/procesos/recaudo-doce/buscar")) {
            $consecutivo = $this->request['consecutivo'];
            $numeroFactura = $this->request['numero_factura'];

            $result = $this->model->updateAnularRecaudo($consecutivo, $numeroFactura, (string) $_SESSION['cedulausu']);
            $arrResponse = [
                "status" => $result['status'],
                "msg" => $result['msg']
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
