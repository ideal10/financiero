<?php

namespace App\Http\Controllers\Tesoreria\Ingresos;

use App\Http\Controllers\Controller;

/**
 * Tesorería > Recursos > Menú de ingresos: the menu of the income searches
 * (property tax, ICA, other taxes and sales of goods and services). Replaces
 * teso-menuIngresos.php; the screens it opens keep their own permissions.
 */
class IngresosMenuController extends Controller
{
    /** The menu option the menu hangs from. */
    private const string OPTION = 'tesoreria/ingresos/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/ingresos/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function menu(): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
        ];
        $data['titulo_pagina'] = 'Menú ingresos';
        $data['nombre_tipo_pagina'] = 'Menú';
        $data['modulo'] = 'teso';
        $data['js'] = 'menu.js';
        $this->view->getView($this, 'Tesoreria/Ingresos/menu', $data, true);
    }
}
