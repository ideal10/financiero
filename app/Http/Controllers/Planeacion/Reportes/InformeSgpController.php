<?php

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Http\Controllers\Controller;

class InformeSgpController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/reportes/informe-sgp/buscar');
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
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/reportes/informe-sgp/buscar"],
                "excel" => ["mostrar" => false,"funcion" => "cuentasSeleccionadas()"],
            ];
            $data['titulo_pagina'] = "Informe de SGP";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "plan";
            $data['vue'] = true;
            $data['js'] = "/Planeacion/Reportes/informe_sgp.js";
            $this->view->getView($this, "Planeacion/Reportes/InformeSgp/informe-sgp", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (checkPermiso("r")) {
            $data['titulo_pagina'] = "CATALOGO CUENTAS DE GASTOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] = "catalogo_cuentas_gastos_entidad";
            $data['data'] = [
                "data_cuentas" => $_POST['data_cuentas']
            ];

            $this->view->getView($this, "Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-gastos-excel-buscar", $data, true);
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

    public function getLineasEstrategicas()
    {
        if (checkPermiso("r")) {
            $pdtId = $_POST['pdt_id'];
            $lineaEstrategicaId = $_POST['linea_estrategica_id'];
            $arrResponse = ["lineas_estrategicas" => $this->model->getLineasEstrategicasEnUso($pdtId)];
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
            $request = $this->model->getDataInforme($pdtId);
            $arrResponse = ["datos_reporte" => $request];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        } else {
            header("location: ".URL);
            die();
        }
    }
}
