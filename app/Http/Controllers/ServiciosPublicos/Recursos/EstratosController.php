<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class EstratosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/estratos/buscar');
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
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/estratos/buscar"],
            ];
            $data['titulo_pagina'] = "Estratos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/estratos.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Estratos/estratos-buscar", $data, true);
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
            $arrResponse = ["data_estratos" => $this->model->getEstratos()];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function actualizaEstadoEstrato()
    {
        if (!empty($_SESSION)) {
            var_dump($_POST);
            $id = (int) $_POST['id'];
            $estado = $_POST['estado'] == "true" ? "S" : "N";
            $requestCambio = $this->model->actualizaEstadoEstrato($id, $estado);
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
