<?php

namespace App\Http\Controllers\ServiciosPublicos\Procesos;

use App\Http\Controllers\Controller;

class CriticasController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/procesos/criticas/buscar');
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/procesos/criticas/buscar"],
                "excel" => ["mostrar" => true,"funcion" => "exportData('excel')"],
            ];
            $data['titulo_pagina'] = "Criticas";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Procesos/criticas.js";
            $this->view->getView($this, "ServiciosPublicos/Procesos/Criticas/criticas-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar()
    {
        if (!empty($_SESSION)) {
            $data['titulo_pagina'] = "CRITICAS DEL PROXIMO PERIODO";
            $data['modulo'] = "SERVICIOS PUBLICOS";
            $data['nombre_archivo'] = "criticas";
            $data['data'] = [
                "data_lecturas" => $_POST['data_lecturas']
            ];

            $this->view->getView($this, "ServiciosPublicos/Procesos/Criticas/criticas-excel-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getCriticas()
    {
        if (!empty($_SESSION)) {
            $tipoCritica = (int) $_POST['tipo_critica'];
            $requestCriticas = $this->model->getLecturasPorCritica($tipoCritica);

            $arrResponse = ["criticas" => $requestCriticas];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
    }
}
