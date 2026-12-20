<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Http\Controllers\Controller;

/**
 * Presupuesto > Gestión CDP: the menu of the CDP screens (CDP básico,
 * certificate from a request, payroll CDP). Replaces ccp-gestioncdp.php,
 * whose menu option keeps the route ccp-gestioncdp and still carries the
 * permissions of those screens.
 */
class CdpMenuController extends Controller
{
    /** The menu option the screens hang from. */
    private const string OPTION = 'presupuesto/procesos/cdp/menu';

    private const string MENU_URL = '/presupuesto/procesos/cdp/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/cdp/menu');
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
            'buscar' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::MENU_URL],
        ];
        $data['titulo_pagina'] = 'Gestión CDP';
        $data['nombre_tipo_pagina'] = 'Menú';
        $data['js'] = 'menu.js';
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/menu', $data, true);
    }
}
