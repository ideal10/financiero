<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use Modules\Almacen\Kardex\Catalogo;
use Modules\Almacen\Kardex\CatalogoRecorder;
use Modules\Almacen\Kardex\Metodo;

/**
 * Kardex > Bodegas, Artículos, Unidades, Categorías y Tipos de documento: una
 * lista que se busca y una ventana para crear, ver o cambiar uno.
 */
class KardexCatalogosController extends PantallaKardexController
{
    public function buscar(string $catalogo): void
    {
        $this->authorizePage('r');
        $case = Catalogo::tryFrom($catalogo) ?? $this->notFound();

        $this->page('Kardex', "{$case->value}.js", "catalogos/{$case->value}", $this->closing($this->toolbar('')->action('new', $this->can('w'))), ['editable' => $this->can('u')] + match ($case) {
            Catalogo::Bodegas => ['metodos' => array_values(array_filter(Metodo::options(), fn (array $metodo): bool => in_array($metodo['value'], array_column($this->registro()->parametros()->metodos, 'value'), true)))],
            Catalogo::Articulos => ['unidades' => $this->catalogos()->options(Catalogo::Unidades, false), 'categorias' => $this->catalogos()->options(Catalogo::Categorias, false)],
            default => [],
        });
    }

    /**
     * POST texto, estado, pagina y por_pagina.
     */
    public function getBusqueda(string $catalogo): void
    {
        $this->authorizeJson('r');

        $found = $this->catalogos()->search(Catalogo::from($catalogo), $_POST);
        $this->respond(['status' => true, 'data' => $found['filas'], 'total' => $found['total'], 'paginas' => $found['paginas'], 'estados' => $found['estados']]);
    }

    /**
     * POST id (vacío para crear) y los campos del catálogo.
     */
    public function guardar(string $catalogo): void
    {
        $id = (int) ($_POST['id'] ?? 0) ?: null;
        $this->authorizeJson($id === null ? 'w' : 'u');

        $this->attempt(fn (): array => ['id' => (new CatalogoRecorder($this->registro()))->save(Catalogo::from($catalogo), $id, $_POST), 'msg' => 'Guardado.']);
    }
}
