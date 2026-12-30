<?php

namespace App\Http\Controllers\Almacen\Inventario;

use App\Database;
use App\Search\SearchInput;
use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\CatalogoRecorder;

/**
 * La pantalla de un catálogo del inventario: una lista que se busca, y una
 * ventana para crear o cambiar.
 */
abstract class CatalogoInventarioController extends PantallaInventarioController
{
    protected const Catalogo CATALOGO = Catalogo::Bodegas;

    /** "Buscar …", y el script de la pantalla. */
    protected const string TITULO = '';

    protected const string SCRIPT = '';

    /**
     * @param  array<string, mixed>  $input
     */
    abstract protected function guardarEn(CatalogoRecorder $recorder, ?int $id, array $input): int;

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->page(static::TITULO, static::SCRIPT, $this->toolbar()->action('new', $this->can('w')), ['editable' => $this->can('u')] + $this->formOptions());
    }

    /**
     * POST texto, pagina y por_pagina.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $input = new SearchInput($_POST);
        ['filas' => $rows, 'paginacion' => $pagination] = $this->catalog()->buscar(static::CATALOGO, $input->text('texto'), $input->perPage(), $input->page());
        $this->respond(['status' => true, 'data' => $rows, 'total' => $pagination->total, 'paginas' => $pagination->totalPages()]);
    }

    /**
     * POST id (vacío para crear) y los campos de CatalogoRecorder.
     */
    public function guardar(): void
    {
        $id = (int) self::text('id') ?: null;
        $this->requirePermission($id === null ? 'w' : 'u', json: true);

        $this->save(fn (): array => ['id' => $this->guardarEn(new CatalogoRecorder(Database::connection(), $this->audit()), $id, $_POST), 'msg' => 'Guardado.']);
    }

    /**
     * Lo que ofrece la ventana.
     *
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [];
    }
}
