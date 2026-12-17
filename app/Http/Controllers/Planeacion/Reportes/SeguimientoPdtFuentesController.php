<?php

namespace App\Http\Controllers\Planeacion\Reportes;

use App\Http\Controllers\Controller;
use HelperPlaneacion;

class SeguimientoPdtFuentesController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:planeacion/reportes/seguimiento-pdt-fuentes/buscar');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }


    public function buscar()
    {
        if (checkPermiso("r", "planeacion/reportes/seguimiento-pdt/buscar")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/planeacion/reportes/seguimiento-pdt/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Seguimiento al PDT por fuentes";
            $data['vue'] = true;
            $data['js'] = "/Planeacion/Reportes/seguimiento_pdt_fuentes.js";
            $this->view->getView($this, "Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-fuentes-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excel()
    {
        if (checkPermiso("r", "planeacion/reportes/seguimiento-pdt/buscar")) {
            $filtros = json_decode($_POST['data'], true);
            $entidad = configBasica();
            $request = $this->model->selectDatos($filtros);

            $data['vigencias'] = $filtros['vigencias'];
            $data['vigencias_seleccionadas'] = $filtros['vigencias_seleccionadas'];
            $data['vue'] = true;
            $data['titulo_pagina'] = "SEGUIMIENTO PLAN DE DESARROLLO TERRITORIAL";
            $data['modulo'] = "PLANEACIÓN - $entidad[razonsocial]";
            $data['nombre_archivo'] = "seguimiento_pdt_fuentes_$entidad[razonsocial]_$entidad[nit]_".random_int(0, mt_getrandmax()) * 1000;
            $data['objeto'] = $this;
            $data['data'] = $request;
            $this->view->getView($this, "Planeacion/Reportes/SeguimientoPdt/seguimiento-pdt-fuentes-excel", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function generar()
    {
        if (checkPermiso("r", "planeacion/reportes/seguimiento-pdt/buscar")) {
            if ($_POST) {
                $filtros = json_decode($_POST['data'], true);
                $data = $this->model->selectDatos($filtros);
                echo json_encode($data, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }

    public function getLineas()
    {
        if (checkPermiso("r", "planeacion/reportes/seguimiento-pdt/buscar")) {
            $id = intval($_POST['id']);
            $arrResponse = ["lineas_estrategicas" => $this->model->selectLineas($id)];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getDatosIniciales()
    {
        if (checkPermiso("r", "planeacion/reportes/seguimiento-pdt/buscar")) {
            $data = [
                "pdts" => $this->model->selectPDTs(),
                "sectores" => HelperPlaneacion::getSectoresBancoProyectos(),
                "programas" => HelperPlaneacion::getProgramasBancoProyectos(),
                "productos" => HelperPlaneacion::getProductosBancoProyectos(),
                "indicadores" => HelperPlaneacion::getIndicadoresBancoProyectos(),
                "metas" => HelperPlaneacion::getMetasBancoProyectos(),
            ];
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
