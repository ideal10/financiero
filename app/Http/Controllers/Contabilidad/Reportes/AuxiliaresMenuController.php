<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use App\Stylebook\Toolbar;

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

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => 'Auxiliares de Contabilidad',
            'js' => 'Contabilidad/Reportes/Auxiliares/menu.js',
            'acciones' => (new Toolbar(URL.'/contabilidad/reportes/'))->windows(URL.'/cont-principal')->toArray(),
        ], true);
    }
}
