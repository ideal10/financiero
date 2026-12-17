<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;

class AcuerdoDoceController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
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
        if (checkPermiso("w")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true, "funcion" => "save()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/acuerdo-doce/buscar"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/acuerdo-doce/crear"],
            ];
            $data['titulo_pagina'] = "Acuerdo de pago";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/acuerdo_doce.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/AcuerdoDoce/acuerdo-doce-crear", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function buscar()
    {
        if (checkPermiso("r")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/acuerdo-doce/crear"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/acuerdo-doce/buscar"],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Acuerdo de pago";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/acuerdo_doce.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/AcuerdoDoce/acuerdo-doce-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function ver(string $consecutivo = '')
    {
        if (checkPermiso("r")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/acuerdo-doce/crear"],
                "guardar" => ["mostrar" => false, "funcion" => "update()"],
                "buscar" => ["mostrar" => true, "url" => URL . "/servicios-publicos/procesos/acuerdo-doce/buscar"],
                "ventana" => ["mostrar" => true],
                "pdf" => ["mostrar" => true, "funcion" => "exportData('pdf')"],
            ];
            $data['titulo_pagina'] = "Acuerdo de pago";
            $data['nombre_tipo_pagina'] = "Ver";
            $data['tipo_pagina'] = 2;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = "/ServiciosPublicos/Procesos/acuerdo_doce.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/AcuerdoDoce/acuerdo-doce-ver", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function pdfVer()
    {
        if (checkPermiso("r")) {
            $dataRecaudo = json_decode($_POST['data'], true);
            $data['titulo_pagina'] = "ACUERDO DE PAGO";
            $data['modulo'] = "SERVICIOS PÚBLICOS";
            $data['nombre_archivo'] = "acuerdo_pago_" . $dataRecaudo['consecutivo'];
            $data['data'] = $dataRecaudo;
            $this->view->getView($this, "ServiciosPublicos/Procesos/AcuerdoDoce/acuerdo-doce-pdf", $data, true);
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
    public function getMesFactura()
    {
        $factura = $this->request['numero_factura'];
        $mes = $this->model->getMesFactura($factura);
        echo json_encode($mes, JSON_UNESCAPED_UNICODE);
    }

    public function save()
    {
        $formAcuerdo = $this->request['form_acuerdo'];

        $errores = validator()->validate([
            "fechaAcuerdo" => "required|string; fecha de acuerdo",
            "numeroFactura" => "required|numeric; numero de factura",
        ], $formAcuerdo['busqueda'])->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $errores = validator()->validate([
            "codigo" => "required|string; codigo de usuario",
            "documento" => "required|string; documento de usuario",
        ], $formAcuerdo['suscriptor'])->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $errores = validator()->validate([
            "valorFactura" => "required|numeric; valor de factura",
            "valorAbono" => "required|string; valor de abono",
            "numeroCuotas" => "required|numeric; numero de cuotas",
            "valorCuota" => "required|numeric; valor de la cuota",
            "medioPago" => "required|string; medio de pago",
        ], $formAcuerdo['liquidacion'])->getErrors();

        if (!empty($errores)) {
            error("Por favor, revise los campos", $errores);
        }

        $result = $this->model->saveAcuerdo($formAcuerdo, (string) $_SESSION['cedulausu']);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
    }

    public function getAcuerdos()
    {
        $dataAcuerdos = $this->model->getAllAcuerdosPago($this->request['filtro_busqueda'], $this->request['limite_pagina'], $this->request['pagina_actual']);
        echo json_encode($dataAcuerdos, JSON_UNESCAPED_UNICODE);
    }

    public function anular()
    {
        $consecutivo = (int) $this->request['consecutivo'];
        $numeroFactura = (int) $this->request['numero_factura'];

        $result = $this->model->anulaAcuerdo($consecutivo, $numeroFactura, (string) $_SESSION['cedulausu']);
        $arrResponse = [
            "status" => $result['status'],
            "msg" => $result['msg']
        ];
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }

    public function getVerAcuerdo()
    {
        $consecutivo = (int) $this->request['consecutivo'];
        $datosAcuerdos = $this->model->getAcuerdoById($consecutivo);
        $mes = $this->model->getMesFactura($datosAcuerdos['numero_factura']);
        $arrResponse = [
            "status" => true,
            "data" => $datosAcuerdos,
            "mes" => $mes['mes'],
            "consecutivos" => getConsecutivos('srvacuerdos_pago', 'id')
        ];
        echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
    }
}
