<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Retroactivos;

use App\Http\Controllers\Controller;

class RetroactivosController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:gestion-humana/procesos/nomina/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function crear()
    {
        if (checkPermiso("w", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "guardar" => ["mostrar" => true,"funcion" => "save()"],
                "buscar" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/pagos/buscar"],
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/retroactivos"],
                "atras" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['vue'] = true;
            $data['titulo_pagina'] = "Retroactivos";
            $data['nombre_tipo_pagina'] = "Crear";
            $data['tipo_pagina'] = 1;
            $data['modulo'] = "hum";
            $data['js'] = "/GestionHumana/Procesos/Nomina/liquidacion.js";
            $this->view->getView($this, "retroactivos-crear", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
}
