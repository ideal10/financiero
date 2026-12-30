<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina;

use App\Http\Controllers\Controller;

class NominaMenuController extends Controller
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
    public function menu()
    {
        if (checkPermiso("r", "gestion-humana/procesos/nomina/menu")) {
            $data['botones'] = [
                "ventana" => ["mostrar" => true,"url" => URL."/hum-principal"],
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/gestion-humana/procesos/nomina/menu"],
            ];
            $data['titulo_pagina'] = "Trámites de nómina";
            $data['nombre_tipo_pagina'] = "Menú";
            $data['modulo'] = "hum";
            $data['aprobar'] = !empty($_SESSION['opciones_permisos']['gestion-humana/procesos/nomina/aprobar/buscar']['r']);
            $data['js'] = "menu.js";
            $this->view->getView($this, "nomina-menu", $data);
        } else {
            header("location: ".URL);
            die();
        }
    }
}
