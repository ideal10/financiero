<?php

namespace App\Http\Controllers\Almacen\Movimientos;

/**
 * Almacén > Movimientos > Kardex (prueba): las opciones del kardex, juntas.
 */
class KardexMenuController extends PantallaKardexController
{
    public function menu(): void
    {
        $this->authorizePage('r');

        $this->page('Kardex', 'menu.js', '', $this->toolbar('')->windows(self::module()), ['puede_crear' => $this->can('w')]);
    }
}
