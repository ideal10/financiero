<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use App\Stylebook\Toolbar;

/**
 * Contabilidad > Reportes > Libros oficiales: the menu of the Libro mayor y
 * balances and the Libro diario. Replaces cont-librosoficiales.php, which
 * now forwards here and stays the route of the menu option that carries
 * the permissions of both books.
 */
class LibrosOficialesController extends Controller
{
    /** The menu option the books hang from. */
    public const string OPTION = 'contabilidad/reportes/libros-oficiales/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/libros-oficiales/menu');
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

        $toolbar = (new Toolbar(URL.'/contabilidad/reportes/'))->windows(URL.'/cont-principal');

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => 'Libros Oficiales',
            'js' => 'Contabilidad/Reportes/LibrosOficiales/menu.js',
            'acciones' => $toolbar->toArray(),
        ], true);
    }
}
