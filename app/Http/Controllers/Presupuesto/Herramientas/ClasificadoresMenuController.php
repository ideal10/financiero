<?php

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Http\Controllers\Controller;

/**
 * Presupuesto > Herramientas > Clasificadores presupuestales: el menú de los
 * clasificadores de la entidad, sus cuentas en uso y los catálogos del CPC.
 * Reemplaza ccp-visualizarclasificadorpresupuestal.php; su opción lleva los
 * permisos de las pantallas que abre.
 */
class ClasificadoresMenuController extends Controller
{
    private const string OPTION = 'presupuesto/herramientas/clasificadores/menu';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/herramientas/clasificadores/menu');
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
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
        ];
        $data['titulo_pagina'] = 'Clasificadores presupuestales';
        $data['nombre_tipo_pagina'] = 'Menú';
        // Las cuentas en uso solo abren con permiso de escritura.
        $data['puede_elegir_cuentas'] = (bool) checkPermiso('w', self::OPTION);
        $data['js'] = 'menu.js';
        $this->view->getView($this, 'Presupuesto/Herramientas/Clasificadores/menu', $data, true);
    }
}
