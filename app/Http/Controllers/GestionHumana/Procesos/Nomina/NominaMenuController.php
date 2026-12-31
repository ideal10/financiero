<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina;

use App\Database;
use App\Http\Controllers\Controller;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\GestionHumana\Recorrido\PendientesNomina;

/** El menú de nómina, en el orden en que se hace una (docs/es/gestion-humana/menu-nomina.md). */
class NominaMenuController extends Controller
{
    private const string OPCION = 'gestion-humana/procesos/nomina/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPCION);
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function menu(): void
    {
        if (!checkPermiso("r", self::OPCION)) {
            header("location: ".URL);
            die();
        }
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => 'Nómina',
            'js' => 'GestionHumana/Procesos/Nomina/menu.js',
            'acciones' => (new Toolbar(URL.'/gestion-humana/procesos/nomina/'))->windows(URL.'/principal/modulo/gestion-humana')->toArray(),
            'pantalla' => ['pendientes' => (new PendientesNomina(Database::connection()))->contar(new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))],
        ], true);
    }
}
