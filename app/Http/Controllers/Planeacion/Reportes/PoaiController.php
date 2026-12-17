<?php

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Http\Controllers\Controller;

class PoaiController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/reportes/poai/buscar');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function buscar()
    {
        if (checkPermiso("r", )) {
            $data['botones'] = [
                "ventana" => ["mostrar" => true],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/reportes/poai/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "POAI";
            $data['nombre_tipo_pagina'] = "";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "plan";
            $data['vue'] = true;
            $data['js'] = "/Planeacion/Reportes/poai.js";
            $this->view->getView($this, "Planeacion/Reportes/Poai/poai-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r")) {
            $data['titulo_pagina'] = "INFORME POAI $_POST[vigencia]";
            $data['modulo'] = "PLANEACIÓN";
            $data['nombre_archivo'] = "poai_$_POST[vigencia]_";
            $data['data'] = [
                "data_poai" => $_POST['data']
            ];

            $this->view->getView($this, "Planeacion/Reportes/Poai/poai-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* METODOS BUSCAR */
    public function getDatosInicialBuscar()
    {
        if (checkPermiso("r")) {
            $pdts = $this->model->getAllPdtActivos();
            $arrResponse = ["pdts" => $pdts];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getInformeSgp()
    {
        if (checkPermiso("r")) {
            $pdtId = $_POST['pdt_id'];
            $vigencia = $_POST['vigencia'];
            $request = $this->model->getDataInforme($pdtId, $vigencia);
            $arrResponse = ["datos_reporte" => $request];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        } else {
            header("location: ".URL);
            die();
        }
    }
}
