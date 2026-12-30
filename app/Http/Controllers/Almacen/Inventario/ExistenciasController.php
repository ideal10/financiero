<?php

namespace App\Http\Controllers\Almacen\Inventario;

use App\Database;
use App\Pagination;
use App\Search\SearchInput;
use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\ExportacionInventario;
use Modules\Almacen\Inventario\KardexReport;

/**
 * Almacén > Inventario permanente > Existencias: lo que había al terminar un día.
 */
class ExistenciasController extends PantallaInventarioController
{
    protected const string BASE = 'almacen/inventario/existencias';

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->page('Existencias del Inventario', 'existencias.js', $this->toolbar()->windows(URL.self::MODULO)->menu('export', ['pdf', 'excel']), [
            'bodegas' => $this->catalog()->buscar(Catalogo::Bodegas, '')['filas'],
            'grupos' => $this->catalog()->buscar(Catalogo::Grupos, '')['filas'],
        ]);
    }

    /**
     * POST fecha_final (la de corte), texto, bodega, grupo, control, pagina y por_pagina.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $input = new SearchInput($_POST);
        ['filas' => $rows, 'paginacion' => $pagination, 'costo' => $cost] = $this->report($input->perPage(), $input->page());
        $this->respond(['status' => true, 'data' => $rows, 'total' => $pagination->total, 'paginas' => $pagination->totalPages(), 'estados' => ['existencias' => ['count' => $pagination->total, 'amount' => $cost]]]);
    }

    public function excel(): void
    {
        $this->exportAs('excel');
    }

    public function pdf(): void
    {
        $this->exportAs('pdf');
    }

    private function exportAs(string $format): never
    {
        $this->requirePermission('r');

        ['filas' => $rows, 'costo' => $cost] = $this->report(null, 1);
        $this->export(ExportacionInventario::existencias(self::date(), self::control(), $rows, $cost), $format);
    }

    /**
     * @return array{filas: list<array<string, mixed>>, paginacion: Pagination, costo: float}
     */
    private function report(?int $perPage, int $page): array
    {
        $input = new SearchInput($_POST);

        return (new KardexReport(Database::connection()))->existencias(self::date(), $input->text('texto'), $input->number('bodega'), $input->number('grupo'), self::control(), $perPage, $page);
    }

    private static function date(): string
    {
        return (new SearchInput($_POST))->date('fecha_final') ?: self::today();
    }
}
