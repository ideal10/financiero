<?php

namespace App\Http\Controllers\Tesoreria\Herramientas;

use App\Http\Controllers\Controller;

/**
 * Tesorería > Herramientas > Cambio de banco: the menu of the bank change
 * screens (disbursements, payroll disbursements, cash receipts, transfer
 * collections and internal income). Replaces teso-modificabancos.php, whose
 * menu option still carries the permissions of all of them.
 */
class CambioBancoMenuController extends Controller
{
    /** The menu option the screens hang from. */
    private const string OPTION = 'tesoreria/cambio-banco/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/cambio-banco/menu');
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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/tesoreria/cambio-banco/menu'],
        ];
        $data['titulo_pagina'] = 'Cambio de banco';
        $data['nombre_tipo_pagina'] = 'Menú';
        $data['modulo'] = 'teso';
        $data['js'] = 'menu.js';
        $this->view->getView($this, 'Tesoreria/Herramientas/CambioBanco/menu', $data, true);
    }
}
