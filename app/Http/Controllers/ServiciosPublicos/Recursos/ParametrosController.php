<?php

namespace App\Http\Controllers\ServiciosPublicos\Recursos;

use App\Http\Controllers\Controller;

class ParametrosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:servicios-publicos/recursos/parametros/crear');
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function crear()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "ventana" => ["mostrar" => true,"url" => URL."/serv-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/servicios-publicos/recursos/parametros/crear"],
            ];
            $data['titulo_pagina'] = "Parametros";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "serv";
            $data['vue'] = true;
            $data['js'] = "/ServiciosPublicos/Recursos/parametros.js";
            $this->view->getView($this, "ServiciosPublicos/Recursos/Parametros/parametros-crear", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                METODOS
    --------------------------- */
    public function getData()
    {
        if (!empty($_SESSION)) {
            $arrResponse = ["parametros" => $this->model->selectParametros()];
            echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function save()
    {
        if (!empty($_SESSION)) {
            if ($_POST) {
                $data = json_decode($_POST['data'], true);
                $errores = validator()->validate([
                    "rango_consumo" => "required|string;rango de consumo",
                    "periodo_facturacion" => "required|string;periodo facturado",
                    "porcentaje_interes" => "numeric|min:0; porcentaje de interes",
                    "porcentaje_acuerdo" => "required|numeric|min:0;porcentaje de acuerdo"
                ], $data)->getErrors();

                if (!empty($errores)) {
                    $arrResponse = ["status" => false,"msg" => "Por favor, revise los campos.","errores" => $errores];
                } else {
                    $request = $this->model->insertParametros($data);
                    if (!($request > 0)) {
                        $arrResponse = ["status" => false,"msg" => "No se ha podido guardar, intente de nuevo."];
                    } else {
                        $arrResponse = ["status" => true,"msg" => "Datos actualizados correctamente."];
                    }
                }

                echo json_encode($arrResponse, JSON_UNESCAPED_UNICODE);
            }
        }
        die();
    }
}
