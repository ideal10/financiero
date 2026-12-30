<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use App\Database;
use App\Stylebook\Toolbar;
use Modules\Tesoreria\ParametrosContables;

/**
 * Contabilidad > Herramientas > Estado comprobantes: the menu and its three
 * submenus (Estructura, Comparación frente a documento origen and
 * Trazabilidad). Replaces cont-estadocomprobantes.php,
 * cont-estadoComprobantesEstructura.php, cont-estadoComprobantesComparacion.php
 * and cont-estadoComprobantesTrazabilidad.php, which forward here. Every
 * screen takes the permissions of the Estado comprobantes menu option.
 */
class EstadoComprobantesMenuController extends Controller
{
    /** The menu option the screens hang from. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/herramientas/estado-comprobantes/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function menu(): void
    {
        $this->render('menu', 'Estado de Comprobantes', hasBack: false);
    }

    public function estructura(): void
    {
        $this->render('estructura', 'Estructura');
    }

    /**
     * The withholdings comparison depends on how the entity accounts its
     * payments: through accounts payable or straight from the payment.
     */
    public function comparacion(): void
    {
        $this->render('comparacion', 'Comparación frente a Documento Origen', extra: [
            'pagos_por_cxp' => ParametrosContables::paysThroughPayables(Database::mysqli()),
        ]);
    }

    public function trazabilidad(): void
    {
        $this->render('trazabilidad', 'Trazabilidad');
    }

    /**
     * @param  string  $menu  the cards of the page (menu.js), and its address
     * @param  bool  $hasBack  whether Atrás returns to the first menu
     * @param  array<string, mixed>  $extra
     */
    private function render(string $menu, string $title, bool $hasBack = true, array $extra = []): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $toolbar = (new Toolbar(URL.'/contabilidad/herramientas/estado-comprobantes/'))
            ->windows(URL.'/cont-principal')
            ->link('back', 'menu', $hasBack);

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'menu_option' => self::OPTION,
            'js' => 'Contabilidad/Herramientas/EstadoComprobantes/menu.js',
            'acciones' => $toolbar->toArray(),
            'pantalla' => ['titulo' => $title, 'menu' => $menu, ...$extra],
        ], true);
    }
}
