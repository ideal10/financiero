<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;

/**
 * Contabilidad > Reportes > Auxiliares: the menu of the auxiliary reports
 * (by account, by third party, by account and third party, by third party
 * and account, movements by period, several accounts and trial balance by
 * third party). Replaces cont-auxiliarescontabilidad.php, whose menu option
 * still carries the permissions of all of them.
 */
class AuxiliaresMenuController extends Controller
{
    /** The menu option the reports hang from. */
    private const string OPTION = 'contabilidad/reportes/auxiliares/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/auxiliares/menu');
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
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/contabilidad/reportes/auxiliares/menu'],
        ];
        $data['titulo_pagina'] = 'Auxiliares contabilidad';
        $data['nombre_tipo_pagina'] = 'Menú';
        $data['modulo'] = 'cont';
        $data['js'] = 'menu.js';
        $this->view->getView($this, 'Contabilidad/Reportes/Auxiliares/menu', $data, true);
    }
}
