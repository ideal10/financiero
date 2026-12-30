<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Inventario;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\ExportacionInventario;
use PHPUnit\Framework\TestCase;

final class ExportacionInventarioTest extends TestCase
{
    private const array LINEA = ['codigo' => '100100001', 'nombre' => 'RESMA', 'unidad' => 'UNIDAD', 'referencia' => '', 'cuenta' => '240101001', 'cantidad' => 2.5, 'unitario' => 40.0, 'costo' => 100.0];

    public function test_el_kardex_lleva_el_saldo_anterior_los_movimientos_y_los_totales(): void
    {
        $kardex = ExportacionInventario::kardex('100100001 RESMA', 'GENERAL', Control::Contable, '2026-01-01', '2026-01-31', [
            'inicial' => ['cantidad' => 10.0, 'unitario' => 100.0, 'costo' => 1000.0],
            'filas' => [[
                'fecha' => '2026-01-20', 'documento' => 'Salida para consumo 1', 'referencia' => '', 'unitario' => 100.0, 'entra_cantidad' => null, 'entra_costo' => null, 'sale_cantidad' => 2.5, 'sale_costo' => 250.0,
                'saldo_cantidad' => 7.5, 'saldo_unitario' => 100.0, 'saldo_costo' => 750.0,
            ]],
            'totales' => ['entra_cantidad' => 0.0, 'entra_costo' => 0.0, 'sale_cantidad' => 2.5, 'sale_costo' => 250.0],
        ]);
        $hoja = $kardex->spreadsheet(new Issuer('Municipio', '1'), '', '31/01/2026 10:00')->getActiveSheet();
        $fila = ListingSpreadsheet::HEADER_ROW + 1;

        $this->assertSame(['Saldo anterior', 1000.0], [$hoja->getCell("B{$fila}")->getValue(), (float) $hoja->getCell("K{$fila}")->getValue()]);
        $this->assertSame([2.5, 750.0], [(float) $hoja->getCell('G'.($fila + 1))->getValue(), (float) $hoja->getCell('K'.($fila + 1))->getValue()]);
        $this->assertSame(250.0, (float) $hoja->getCell('H'.($fila + 2))->getValue());
        $this->assertPdf($kardex);
    }

    public function test_las_existencias_y_los_documentos_salen_en_los_dos_formatos(): void
    {
        $documento = [
            'tipo' => 'compra', 'tipo_nombre' => 'Entrada por compra', 'numero' => 2, 'fecha' => '2026-01-05', 'control_nombre' => 'Contable', 'bodega' => 'GENERAL', 'destino' => '', 'tercero' => '123', 'tercero_nombre' => 'PAPELERIA SAS',
            'dependencia' => '', 'soporte' => 'F1', 'rp' => '7 de 2026', 'comprobante' => '50 - 1', 'descripcion' => 'Resmas', 'estado' => 'registrado', 'costo' => 100.0, 'lineas' => [self::LINEA],
        ];

        $this->assertPdf(ExportacionInventario::existencias('2026-01-31', Control::Contable, [['grupo' => 'PAPELERIA', 'bodega' => 'GENERAL', 'documento' => 'Entrada por compra 2', 'fecha' => '2026-01-05'] + self::LINEA], 100.0));
        $this->assertPdf(ExportacionInventario::documento($documento));

        $hoja = ExportacionInventario::documentos('Entradas de Almacén', 'Sin filtros', [$documento])->spreadsheet(new Issuer('Municipio', '1'), '', '')->getActiveSheet();
        $this->assertSame('Registrado', $hoja->getCell('J'.(ListingSpreadsheet::HEADER_ROW + 1))->getValue());
        $this->assertSame(100.0, (float) $hoja->getCell('K'.(ListingSpreadsheet::HEADER_ROW + 2))->getValue());
    }

    private function assertPdf(ExportacionInventario $exportacion): void
    {
        $pdf = $exportacion->pdf(new Issuer('Municipio', '1'), '', 'ana', '10.0.0.1', '31/01/2026 10:00')->render()->Output('', 'S');

        $this->assertStringStartsWith('%PDF-', $pdf);
    }
}
