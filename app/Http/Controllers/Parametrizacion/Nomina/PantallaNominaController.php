<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use App\Stylebook\Toolbar;
use Closure;

/**
 * Las pantallas de Parametrización > Nómina hechas con el stylebook
 * (docs/stylebook.md): los permisos y las respuestas de siempre, sin vistas
 * propias. Los archivos de cada una están en
 * assets/js/Parametrizacion/Nomina/<SCRIPT>/.
 */
abstract class PantallaNominaController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    /** Cómo se llama uno, para el título: "Crear periodo". Vacío si es como TITULO. */
    protected const string UNO = '';

    /** Es un solo registro: no se crea ni se busca. */
    protected const bool UNICA = false;

    /**
     * @param  array<string, array<string, mixed>>  $buttons  los de la barra anterior, que aquí no se usan
     * @param  array{consecutivo?: string, editable?: bool}  $extra
     */
    protected function page(string $name, int $type, string $view, array $buttons, array $extra): void
    {
        $id = (int) ($extra['consecutivo'] ?? 0);
        $editable = $extra['editable'] ?? false;
        $cambiaEstado = $view === 'ver' && static::PERMISO_ESTADO !== '' && $this->can(static::PERMISO_ESTADO);
        $conBuscar = $view !== 'buscar' && ! static::UNICA;
        $barra = (new Toolbar($this->base().'/'))
            ->link('new', 'crear', ! static::UNICA && $this->can('w'))
            ->action('save', $editable)
            ->custom('inactivar', 'Inactivar', 'power', $cambiaEstado)
            ->custom('reactivar', 'Reactivar', 'power', $cambiaEstado)
            ->link('search', 'buscar', $conBuscar)
            ->windows(self::MODULO)
            ->link('back', $id > 0 ? 'buscar?documento='.$id : 'buscar', $conBuscar);
        $titulo = ($view === 'ver' && $editable ? 'Editar' : $name).' '.mb_strtolower($view === 'buscar' || static::UNO === '' ? static::TITULO : static::UNO);

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $titulo,
            'js' => 'Parametrizacion/'.static::CARPETA.'/'.static::SCRIPT."/{$view}.js",
            'acciones' => $barra->toArray(),
            'pantalla' => ['id' => $id, 'titulo' => $titulo],
        ], true);
    }

    /**
     * Todas las filas del estado pedido (POST estado: S, N o vacío) y cuántas hay
     * en cada uno. Son pocas: van en una sola página.
     *
     * @param  Closure(string): list<array{estado: string, ...}>  $buscar  las de ese estado, o todas si va vacío
     */
    protected function responderFilas(Closure $buscar): never
    {
        $todas = $buscar('');
        $filas = $this->texto('estado') === '' ? $todas : $buscar($this->texto('estado'));
        $estados = array_map(static fn (int $cuantas): array => ['count' => $cuantas], array_count_values(array_column($todas, 'estado')));

        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1, 'estados' => $estados]]);
    }
}
