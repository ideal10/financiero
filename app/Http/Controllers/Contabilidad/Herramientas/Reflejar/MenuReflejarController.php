<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use App\Http\Controllers\Controller;

class MenuReflejarController extends Controller
{
    private $request;
    public function __construct()
    {
        session_start();
        parent::__construct();
        $this->middleware('menu:contabilidad/herramientas/reflejar/menu');
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
        $raw = file_get_contents('php://input');
        $this->request = json_decode($raw, true);
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    public function menu()
    {
        if (checkPermiso("r", "contabilidad/herramientas/reflejar/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/contabilidad/herramientas/reflejar/menu"],
            ];
            $data['titulo_pagina'] = 'Reflejar documentos';
            $data['nombre_tipo_pagina'] = 'Menu';
            $data['tipo_pagina'] = 1;
            $data['vue'] = true;
            $data['js'] = '/Contabilidad/Herramientas/Reflejar/menu_reflejar.js';
            $this->view->getView($this, "Contabilidad/Herramientas/Reflejar/menu-reflejar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }
}
