<?php

declare(strict_types=1);

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Stylebook\Toolbar;
use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The stylebook page of the screens under Contabilidad > Herramientas >
 * Estado comprobantes (docs/stylebook.md).
 */
trait EstadoComprobantesScreen
{
    /**
     * @param  string  $title  what the screen does, in its heading and in the tab
     * @param  string  $page  its address under estado-comprobantes/
     * @param  string  $menu  the menu that Atrás opens: estructura, comparacion or trazabilidad
     * @param  string  $script  under assets/js/Contabilidad/Herramientas/EstadoComprobantes/
     * @param  array<string, mixed>  $screen  what only this screen needs
     */
    private function screen(string $title, string $page, string $menu, string $script, array $screen = [], bool $hasExcel = true): void
    {
        $toolbar = (new Toolbar(URL.'/contabilidad/herramientas/estado-comprobantes/'))
            ->link('new', $page)
            ->windows(URL.'/cont-principal')
            ->action('excel', $hasExcel)
            ->link('back', $menu);

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'menu_option' => 'contabilidad/herramientas/estado-comprobantes/menu',
            'js' => 'Contabilidad/Herramientas/EstadoComprobantes/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => ['titulo' => $title, 'ruta' => $page, ...$screen],
        ], true);
    }

    /**
     * What the color of a row means, as the legend and the table take it.
     *
     * @param  list<ComparacionStatus>  $statuses
     * @return list<array{status: string, label: string, tone: string}>
     */
    private function legend(array $statuses): array
    {
        return array_map(static fn (ComparacionStatus $status): array => [
            'status' => (string) $status->value,
            'label' => $status->label(),
            'tone' => $status->tone(),
        ], $statuses);
    }
}
