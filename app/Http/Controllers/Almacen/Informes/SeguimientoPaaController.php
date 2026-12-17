<?php

namespace App\Http\Controllers\Almacen\Informes;

use App\Http\Controllers\Controller;

class SeguimientoPaaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:almacen/informes/seguimiento/paa');
        if (empty($_SESSION['cedulausu'])) {
            header("location: " . URL);
            exit;
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function buscar()
    {
        if (checkPermiso("r", "almacen/informes/seguimiento/paa")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/almacen/informes/seguimiento/paa"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Seguimiento de plan anual de adquisiciones";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['js'] = "/Almacen/Informes/seguimiento_paa.js";
            $this->view->getView($this, "Almacen/Informes/SeguimientoPaa/seguimiento-paa", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excel()
    {
        if (checkPermiso("r", "almacen/informes/seguimiento/paa")) {
            $data['titulo_pagina'] = "SEGUIMIENTO DE PLAN ANUAL DE ADQUISICIONES";
            $data['modulo'] = "ALMACEN";
            $data['nombre_archivo'] = "seguimiento_plan_anual_adquisiciones";
            $data['data_paa'] = $_POST['data_paa'];
            $this->view->getView($this, "Almacen/Informes/SeguimientoPaa/seguimiento-paa-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function getDataVigencias()
    {
        if (checkPermiso("r", "almacen/informes/seguimiento/paa")) {
            $vigencias = getVigencias("N");

            $arrResponse = [
                "vigencias" => $vigencias
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }

    public function getSeguimientoPaa()
    {
        if (checkPermiso("r", "almacen/informes/seguimiento/paa")) {
            $vigencia = $_POST['vigencia'];
            $dataPlan = $this->model->getDataPlanAnualAdquisicion($vigencia);

            $arrResponse = [
                "data" => $dataPlan
            ];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
