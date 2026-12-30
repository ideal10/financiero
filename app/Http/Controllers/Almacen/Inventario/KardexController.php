<?php

namespace App\Http\Controllers\Almacen\Inventario;

use App\Database;
use App\Search\SearchInput;
use Modules\Almacen\Inventario\Catalogo;
use Modules\Almacen\Inventario\ExportacionInventario;
use Modules\Almacen\Inventario\KardexReport;

/**
 * Almacén > Inventario permanente > Kardex por artículo.
 */
class KardexController extends PantallaInventarioController
{
    protected const string BASE = 'almacen/inventario/kardex';

    /**
     * GET articulo (su código), bodega, control, fecha_inicial y fecha_final
     * (opcionales): los que abre Existencias.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->page('Kardex por Artículo', 'kardex.js', $this->toolbar()->windows(URL.self::MODULO)->menu('export', ['pdf', 'excel']), [
            'articulo' => is_scalar($_GET['articulo'] ?? null) ? $this->catalog()->articulo((string) $_GET['articulo']) : null,
            'bodegas' => $this->catalog()->buscar(Catalogo::Bodegas, '')['filas'],
        ]);
    }

    /**
     * POST search, limite_pagina y pagina_actual.
     */
    public function getArticulos(): void
    {
        $this->requirePermission('r', json: true);

        [$text, $perPage, $page] = self::picker();
        ['filas' => $rows, 'paginacion' => $pagination] = $this->catalog()->buscar(Catalogo::Articulos, $text, $perPage, $page);
        $this->respondPicker($rows, $pagination);
    }

    /**
     * POST articulo (su código), bodega, control, fecha_inicial y fecha_final.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true] + $this->report($this->item()));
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

        [$from, $to] = self::period();
        $item = $this->item();
        $warehouses = array_column($this->catalog()->buscar(Catalogo::Bodegas, '')['filas'], 'nombre', 'id');
        $this->export(ExportacionInventario::kardex("{$item['codigo']} {$item['nombre']} ({$item['unidad']})", $warehouses[(int) self::text('bodega')] ?? '', self::control(), $from, $to, $this->report($item)), $format);
    }

    /**
     * @return array<string, mixed>
     */
    private function item(): array
    {
        return $this->catalog()->articulo(self::text('articulo')) ?? $this->respond(['status' => false, 'msg' => 'El artículo no existe.']);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function report(array $item): array
    {
        return (new KardexReport(Database::connection()))->articulo((int) $item['id'], (int) self::text('bodega'), self::control(), ...self::period());
    }

    /**
     * @return array{string, string} sin fechas, todo hasta hoy
     */
    private static function period(): array
    {
        $input = new SearchInput($_POST);

        return [$input->date('fecha_inicial') ?: '1900-01-01', $input->date('fecha_final') ?: self::today()];
    }
}
