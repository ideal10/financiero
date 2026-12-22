<?php

namespace App\Http\Controllers\Presupuesto\Procesos;

use App\Http\Controllers\Controller;

class RegistroPresupuestalController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/registro-presupuestal/menu');
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function menu()
    {
        if (checkPermiso("r", "presupuesto/procesos/registro-presupuestal/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/registro-presupuestal/menu"],
                "buscar" => ["mostrar" => true,"url" => URL."/presupuesto/procesos/registro-presupuestal/buscar"],
            ];
            $data['titulo_pagina'] = "Registro presupuestal";
            $data['nombre_tipo_pagina'] = "Menú";
            $data['js'] = "menu.js";
            $this->view->getView($this, "Presupuesto/Procesos/RegistroPresupuestal/registro-presupuestal-menu", $data, true);
        } else {
            header("location: ".URL);
            die();
        }
    }
}
