<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\Reflejar;

use App\Http\Controllers\Controller;
use App\Stylebook\Toolbar;

/**
 * Contabilidad > Herramientas > Reflejar documentos: the menu of the screens
 * that post again the voucher of a document.
 */
class MenuReflejarController extends Controller
{
    private const string OPTION = 'contabilidad/herramientas/reflejar/menu';

    public function __construct()
    {
        session_start();
        parent::__construct();
        $this->middleware('menu:contabilidad/herramientas/reflejar/menu');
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
            'titulo_pagina' => 'Reflejar Documentos',
            'js' => 'Contabilidad/Herramientas/Reflejar/menu_reflejar.js',
            'acciones' => (new Toolbar(URL.'/contabilidad/herramientas/'))->windows(URL.'/cont-principal')->toArray(),
        ], true);
    }
}
