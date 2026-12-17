<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Http\Controllers\Controller;

class ReporteLegalizacionesController extends Controller
{
    private $request;
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/informes/reporte-legalizaciones/reporte');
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
    public function reporte()
    {
        if (checkPermiso("r", "tesoreria/informes/reporte-legalizaciones/reporte")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . '/tesoreria/informes/reporte-legalizaciones/reporte'],
                "excel" => ["mostrar" => true, "funcion" => "exportData('excel')"]
            ];
            $data['titulo_pagina'] = 'Legalizaciones';
            $data['nombre_tipo_pagina'] = 'Reporte';
            $data['tipo_pagina'] = 3;
            $data['modulo'] = 'teso';
            $data['vue'] = true;
            $data['js'] = '/Tesoreria/Informes/reporte_legalizaciones.js';
            $this->view->getView($this, "Tesoreria/Informes/ReporteLegalizaciones/reporte", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    public function excel()
    {
        if (checkPermiso("r", "tesoreria/informes/reporte-legalizaciones/reporte")) {
            $filtros = json_decode($_POST['filtros'], true);
            $fechaInicial = $filtros['fecha_inicial'];
            $fechaFinal = $filtros['fecha_final'];
            $data['titulo_pagina'] = "REPORTE DE LEGALIZACIONES $fechaInicial - $fechaFinal";
            $data['modulo'] = "TESORERIA";
            $data['nombre_archivo'] = "reporte_legalizaciones_$fechaInicial" . "_" . "$fechaFinal";
            $data['listado_general'] = $_POST['data'];

            $this->view->getView($this, "Tesoreria/Informes/ReporteLegalizaciones/reporte-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }
    /* Métodos API: añade aquí setData(), getData(), etc. */

    public function generaReporte()
    {
        if (checkPermiso("r", "tesoreria/informes/reporte-legalizaciones/reporte")) {
            $fechaIni = $this->request['fecha_inicial'];
            $fechaFin = $this->request['fecha_final'];
            $searchTercero = $this->request['search_tercero'];
            $estadoLegalizacion = $this->request['estado_legalizacion'];

            $requestData = $this->model->getDataLegalizaciones($fechaIni, $fechaFin, $searchTercero, $estadoLegalizacion);
            echo json_encode($requestData, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
