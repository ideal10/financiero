<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use App\Pdf\Issuer;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicial;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicialPdf;
use Modules\Presupuesto\PresupuestoInicial\ReporteInversionInicialSpreadsheet;
use PHPUnit\Framework\TestCase;

/**
 * Las filas, el PDF y el Excel de Inicial de inversión.
 */
final class ReporteInversionInicialTest extends TestCase
{
    private static function reporte(): ReporteInversionInicial
    {
        $nodo = fn (string $nivel, string $codigo, string $nombre, float $valor, array $hijos = []): array => [
            'nivel' => $nivel, 'codigo' => $codigo, 'nombre' => $nombre, 'valor' => $valor, 'hijos' => $hijos,
        ];

        return new ReporteInversionInicial('Plan 2024-2027', '2026', 'Todas', ['1 - VIGENCIA ACTUAL'], [[
            'codigo' => '16',
            'nombre' => 'Unidad central',
            'total' => 1500.0,
            'dependencias' => [[
                'codigo' => '16',
                'nombre' => 'Administración',
                'total' => 1500.0,
                'sectores' => ['45' => $nodo('sector', '45', 'Gobierno', 1500, [
                    '4599' => $nodo('programa', '4599', 'Fortalecimiento', 1500, [
                        '1000' => $nodo('subprograma', '1000', 'Sub gobierno', 1500, [
                            '4599031' => $nodo('producto', '4599031', 'Archivo', 1500, [
                                '459903100' => $nodo('indicador', '459903100', 'Archivos', 1500, [
                                    $nodo('rubro', '45.99.1000.031.00-B2-1.2.1-16-1-CSF', 'Proyecto  -1.2.1-ICLD', 1500),
                                ]),
                            ]),
                        ]),
                    ]),
                ])],
            ]],
        ]]);
    }

    public function test_las_filas_llevan_los_niveles_con_su_codigo_en_tramos(): void
    {
        $this->assertSame([
            ['unidad', 'Sección 16', 'Unidad central'],
            ['dependencia', 'Dependencia 16', 'Administración'],
            ['nivel', '45', 'Sector: Gobierno'],
            ['nivel', '45.99', 'Programa: Fortalecimiento'],
            ['nivel', '1000', 'Subprograma: Sub gobierno'],
            ['nivel', '45.99.031', 'Producto: Archivo'],
            ['nivel', '45.99.031.00', 'Indicador: Archivos'],
            ['rubro', '45.99.1000.031.00-B2-1.2.1-16-1-CSF', 'Proyecto  -1.2.1-ICLD'],
        ], array_map(fn (array $f): array => [$f['tipo'], $f['rubro'], $f['nombre']], self::reporte()->filas()));
        $this->assertSame(1500.0, self::reporte()->total());
        $this->assertSame('presupuesto_inicial_inversion.pdf', self::reporte()->nombreArchivo('pdf'));
    }

    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $pdf = (new ReporteInversionInicialPdf($issuer, self::reporte()))->build()->render()->Output('', 'S');
        $this->assertStringStartsWith('%PDF', $pdf);

        $hoja = (new ReporteInversionInicialSpreadsheet($issuer, self::reporte(), '20/12/2026 10:00'))->build()->getActiveSheet();
        $this->assertSame('Inversión', $hoja->getTitle());
        $valores = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $valores[] = $hoja->getCell('A'.$fila->getRowIndex())->getValue();
        }
        $this->assertContains('45.99.1000.031.00-B2-1.2.1-16-1-CSF', $valores);
    }
}
