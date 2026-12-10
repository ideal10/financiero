<?php

/**
 * Tesorería > Herramientas > Cambio de banco: the menu of the bank change
 * screens (disbursements, payroll disbursements, cash receipts, transfer
 * collections and internal income). Replaces teso-modificabancos.php, whose
 * menu option still carries the permissions of all of them.
 */
class CambioBancoMenu extends Controllers
{
    /** The menu option the screens hang from. */
    private const string OPTION = 'teso-modificabancos';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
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
