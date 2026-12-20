<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use App\Database;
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

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes';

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
        $this->render('menu', 'Estado comprobantes', null);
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
        $this->render('comparacion', 'Comparación frente a documento origen', '/menu', [
            'pagos_por_cxp' => ParametrosContables::paysThroughPayables(Database::mysqli()),
        ]);
    }

    public function trazabilidad(): void
    {
        $this->render('trazabilidad', 'Trazabilidad');
    }

    /**
     * @param  ?string  $back  the path of the Atrás button under URL_PATH, null for none
     * @param  array<string, mixed>  $extra
     */
    private function render(string $view, string $title, ?string $back = '/menu', array $extra = []): void
    {
        if (! checkPermiso('r', self::OPTION)) {
            header('location: '.URL);
            die();
        }

        $path = self::URL_PATH.'/'.$view;
        $data = $extra;
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.$path],
        ];
        if ($back !== null) {
            $data['botones']['atras'] = ['mostrar' => true, 'url' => URL.self::URL_PATH.$back];
        }
        $data['titulo_pagina'] = $title;
        $data['nombre_tipo_pagina'] = 'Menú';
        $data['modulo'] = 'cont';
        $data['js'] = 'menu.js';
        $this->view->getView($this, "Contabilidad/Herramientas/EstadoComprobantes/Menu/{$view}", $data, true);
    }
}
