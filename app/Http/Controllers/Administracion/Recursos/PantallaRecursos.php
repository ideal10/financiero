<?php

namespace App\Http\Controllers\Administracion\Recursos;

use App\Http\Controllers\Administracion\Sistema\PantallaSistema;
use App\Stylebook\Toolbar;

/**
 * Lo que tienen en común las pantallas de Administración > Recursos: lo mismo
 * que las de Sistema, con sus scripts en su carpeta.
 */
trait PantallaRecursos
{
    use PantallaSistema;

    /**
     * @param  array<string, mixed>  $screen  lo que lee el script de la pantalla
     */
    private function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Administracion/Recursos/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => $screen,
            'menu_option' => self::OPTION,
        ], true);
    }

    private function requireLogin(): void
    {
        if (! isset($_SESSION['login'])) {
            header('Location: '.URL);
            die();
        }
    }
}
