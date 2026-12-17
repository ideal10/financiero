<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class ClasesUsoController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/clases-uso/buscar');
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
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/clases-uso/buscar"],
            ];
            $data['titulo_pagina'] = "Clase de uso";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/clases_uso.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/ClasesUso/clases-uso-buscar", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */

    public function getDataBuscar()
    {
        if (!empty($_SESSION)) {
            $arrResponse = ["data_clases" => $this->model->getClases()];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function actualizaEstadoClase()
    {
        if (!empty($_SESSION)) {
            $id = (int) $_POST['id'];
            $estado = $_POST['estado'] == "true" ? "S" : "N";
            $requestCambio = $this->model->actualizaEstadoClaseUso($id, $estado);
            if (!($requestCambio > 0)) {
                $arrResponse = ["status" => false,"msg" => "Error al actualizar el estado"];
            } else {
                $arrResponse = ["status" => true];
            }

            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}
