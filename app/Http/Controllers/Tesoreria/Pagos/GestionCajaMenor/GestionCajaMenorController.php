<?php

namespace App\Http\Controllers\Tesoreria\Pagos\GestionCajaMenor;

use App\Http\Controllers\Controller;

class GestionCajaMenorController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
    }


    public function menu()
    {
        if (checkPermiso("w", "tesoreria/pagos/gestion-caja-menor/menu")) {
            $data['botones'] = [
                "duplicar_ventana" => ["mostrar" => true,"url" => URL."/tesoreria/pagos/gestion-caja-menor/menu"],
            ];
            $data['titulo_pagina'] = "Gestion Caja Menor";
            $data['nombre_tipo_pagina'] = "Menu";
            $data['js'] = "Tesoreria/Pagos/gestion_caja_menor_menu.js";
            $this->view->getView($this, "Tesoreria/Pagos/GestionCajaMenor/gestion-caja-menor-menu", $data, true);

        } else {
            header("location: ".URL);
            die();
        }
    }



}
