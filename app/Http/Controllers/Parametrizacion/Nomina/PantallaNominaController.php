<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use App\Stylebook\Toolbar;

/**
 * Las pantallas de Parametrización > Nómina hechas con el stylebook
 * (docs/stylebook.md): los permisos y las respuestas de siempre, sin vistas
 * propias. Los archivos de cada una están en
 * assets/js/Parametrizacion/Nomina/<SCRIPT>/.
 */
abstract class PantallaNominaController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    /**
     * @param  array<string, array<string, mixed>>  $buttons  los de la barra anterior, que aquí no se usan
     * @param  array{consecutivo?: string, editable?: bool}  $extra
     */
    protected function page(string $name, int $type, string $view, array $buttons, array $extra): void
    {
        $id = (int) ($extra['consecutivo'] ?? 0);
        $editable = $extra['editable'] ?? false;
        $barra = (new Toolbar($this->base().'/'))->link('new', 'crear', $this->can('w'))->action('save', $editable);
        if ($view !== 'buscar') {
            $barra = $barra->link('search', 'buscar');
        }
        $barra = $barra->windows(self::MODULO);
        if ($view !== 'buscar') {
            $barra = $barra->link('back', $id > 0 ? 'buscar?documento='.$id : 'buscar');
        }

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => ($view === 'ver' && $editable ? 'Editar' : $name).' '.mb_strtolower(static::TITULO),
            'js' => 'Parametrizacion/'.static::CARPETA.'/'.static::SCRIPT."/{$view}.js",
            'acciones' => $barra->toArray(),
            'pantalla' => ['id' => $id],
        ], true);
    }
}
