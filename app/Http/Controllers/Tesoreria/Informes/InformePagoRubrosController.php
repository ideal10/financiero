<?php

namespace App\Http\Controllers\Tesoreria\Informes;

use App\Http\Controllers\Controller;

class InformePagoRubrosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:informes/tesoreria/egresos');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }


    public function informe()
    {
        if (checkPermiso("r", "informes/tesoreria/pagos-por-rubro")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/informes/tesoreria/pagos-por-rubro"],
                "excel" => ["mostrar" => true,"funcion" => "exportData(1)"],
                "pdf" => ["mostrar" => true,"funcion" => "exportData(2)"],
            ];
            $data['titulo_pagina'] = "Informe de pagos - rubros por banco";
            $data['vue'] = true;
            $data['js'] = "/Tesoreria/Informes/informe_pago_rubros.js";
            $this->view->getView($this, "Tesoreria/Informes/informe-pago-rubros", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function exportar()
    {
        if (checkPermiso("r", "informes/tesoreria/pagos-por-rubro")) {
            $strFechaInicial = strClean($_POST['fecha_inicial']);
            $strFechaFinal = strClean($_POST['fecha_final']);
            $strFuente = strClean($_POST['fuente']);
            $strRubro = strClean($_POST['rubro']);
            $intTipo = intval($_POST['tipo']);
            $entidad = configBasica();

            $request = $this->model->selectDatos([
                "fecha_inicial" => $strFechaInicial,
                "fecha_final" => $strFechaFinal,
                "fuente" => $strFuente,
                "rubro" => $strRubro
            ]);

            $strTitulo = "INFORME DE PAGOS - RUBROS POR BANCO";
            $strNombreArchivo = "informe_pagos_rubros_por_banco_$entidad[razonsocial]_$entidad[nit]_".random_int(0, mt_getrandmax()) * 1000;
            $data['titulo_pagina'] = $strTitulo;
            $data['modulo'] = "INFORMES - $entidad[razonsocial]";
            $data['nombre_archivo'] = $strNombreArchivo;
            $data['data'] = $request;
            $data['fecha_inicial'] = $strFechaInicial;
            $data['fecha_final'] = $strFechaFinal;

            if ($intTipo == 1) {
                $this->view->getView($this, "Tesoreria/Informes/informe-pagos-rubros-banco-excel", $data, true);
            } else {
                $this->view->getView($this, "Tesoreria/Informes/informe-pagos-rubros-banco-pdf", $data, true);
            }

        } else {
            header("location: ".URL);
            die();
        }
    }

    public function generar()
    {
        if (checkPermiso("r", "informes/tesoreria/pagos-por-rubro")) {
            if ($_POST) {
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strFuente = strClean($_POST['fuente']);
                $strRubro = strClean($_POST['rubro']);

                $request = $this->model->selectDatos([
                    "fecha_inicial" => $strFechaInicial,
                    "fecha_final" => $strFechaFinal,
                    "fuente" => $strFuente,
                    "rubro" => $strRubro
                ]);

                echo json_encode($request, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}
