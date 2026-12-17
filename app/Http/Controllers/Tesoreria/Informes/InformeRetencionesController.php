<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Http\Controllers\Controller;

class InformeRetencionesController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/informes/retenciones/menu');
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
    public function menu()
    {
        if (checkPermiso("r", "tesoreria/informes/retenciones/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => false, "url" => URL . '/tesoreria/informes/informe-retenciones/menu'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/tesoreria/informes/informe-retenciones/menu'],
                "excel" => ["mostrar" => false, "funcion" => "exportData('excel')"]
            ];
            $data['titulo_pagina'] = 'Informe de retenciones';
            $data['nombre_tipo_pagina'] = 'Menu';
            $data['tipo_pagina'] = 1;
            $data['modulo'] = 'teso';
            $data['vue'] = true;
            $data['js'] = '/Tesoreria/Informes/informe_retenciones.js';
            $this->view->getView($this, "Tesoreria/Informes/InformeRetenciones/menu", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function general()
    {
        if (checkPermiso("r", "tesoreria/informes/retenciones/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => false, "url" => URL . '/tesoreria/informes/informe-retenciones/menu'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/tesoreria/informes/informe-retenciones/general'],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excelGeneral')"],
                "atras" => ["mostrar" => true, "url" => URL . '/tesoreria/informes/retenciones/menu'],
            ];
            $data['titulo_pagina'] = 'General';
            $data['nombre_tipo_pagina'] = 'Informe';
            $data['tipo_pagina'] = 4;
            $data['modulo'] = 'teso';
            $data['vue'] = true;
            $data['js'] = '/Tesoreria/Informes/informe_retenciones.js';
            $this->view->getView($this, "Tesoreria/Informes/InformeRetenciones/general", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excelGeneral()
    {
        if (checkPermiso("r", "tesoreria/informes/retenciones/menu")) {
            $filtros = json_decode($_POST['filtros'], true);
            $fechaInicial = $filtros['fecha_inicial'];
            $fechaFinal = $filtros['fecha_final'];
            $data['titulo_pagina'] = "INFORME GENERAL DE RETENCIONES $fechaInicial - $fechaFinal";
            $data['modulo'] = "TESORERIA";
            $data['nombre_archivo'] = "informe_general_retenciones_$fechaInicial" . "_" . "$fechaFinal";
            $data['listado_general'] = $_POST['data'];

            $this->view->getView($this, "Tesoreria/Informes/InformeRetenciones/general-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function detallado(string $consecutivo = '')
    {
        if (checkPermiso("r", "tesoreria/informes/retenciones/menu")) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => false, "url" => URL . '/tesoreria/informes/informe-retenciones/menu'],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/tesoreria/informes/informe-retenciones/detallado'],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excelDetallado')"],
                "atras" => ["mostrar" => true, "url" => URL . '/tesoreria/informes/retenciones/menu'],
            ];
            $data['titulo_pagina'] = 'Detallado';
            $data['nombre_tipo_pagina'] = 'Informe';
            $data['tipo_pagina'] = 2;
            $data['modulo'] = 'teso';
            $data['vue'] = true;
            $data['consecutivo'] = $consecutivo;
            $data['js'] = '/Tesoreria/Informes/informe_retenciones.js';
            $this->view->getView($this, "Tesoreria/Informes/InformeRetenciones/detallado", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excelDetallado()
    {
        if (checkPermiso("r", "tesoreria/informes/retenciones/menu")) {
            $filtros = json_decode($_POST['filtros'], true);
            $fechaInicial = $filtros['fecha_inicial'];
            $fechaFinal = $filtros['fecha_final'];
            $nombreRetencion = $filtros['retencion'];
            $data['titulo_pagina'] = "INFORME DETALLADO DE LA RETENCION $nombreRetencion $fechaInicial - $fechaFinal";
            $data['modulo'] = "TESORERIA";
            $data['nombre_archivo'] = "informe_$nombreRetencion" . "_" . "$fechaInicial" . "_" . "$fechaFinal";
            $data['listado_general'] = $_POST['data'];

            $this->view->getView($this, "Tesoreria/Informes/InformeRetenciones/detallado-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }
    /* Métodos API: añade aquí setData(), getData(), etc. */

    public function getRetenciones()
    {
        $request = $this->model->getAllRetenciones("S");
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function getDataGeneral()
    {
        $fechaInicial = (string) $this->request['fecha_inicial'];
        $fechaFinal = (string) $this->request['fecha_final'];

        $request = $this->model->getRetencionesGeneral($fechaInicial, $fechaFinal);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function getDataDetallada()
    {
        $fechaInicial = (string) $this->request['fecha_inicial'];
        $fechaFinal = (string) $this->request['fecha_final'];
        $retencionId = (int) $this->request['retencion']['id'];

        $request = $this->model->getRetencionesDetallado($fechaInicial, $fechaFinal, $retencionId);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }

    public function getRetencionById()
    {
        $retencionId = $this->request['retencion_id'];
        $request = $this->model->getRetencionById($retencionId);
        echo json_encode($request, JSON_UNESCAPED_UNICODE);
    }
}
