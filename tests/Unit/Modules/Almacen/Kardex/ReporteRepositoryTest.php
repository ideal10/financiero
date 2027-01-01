<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Kardex;

use App\Pdf\Issuer;
use Modules\Almacen\Kardex\CatalogoRepository;
use Modules\Almacen\Kardex\FiltrosReporte;
use Modules\Almacen\Kardex\Reporte;
use Modules\Almacen\Kardex\ReporteArchivo;
use Modules\Almacen\Kardex\ReporteRepository;
use PHPUnit\Framework\TestCase;

/**
 * Los cuatro reportes, sobre el ejemplo del plan en la bodega PEPS.
 */
final class ReporteRepositoryTest extends TestCase
{
    use TablasKardex;

    public function test_el_kardex_lleva_el_saldo_y_cuadra(): void
    {
        $this->ejemplo();
        $kardex = $this->leer(Reporte::Kardex, ['articulo' => '1', 'bodega' => '2', 'flujo' => 'contable', 'desde' => '2026-02-10']);

        $this->assertSame(['Saldo inicial', 'Consumo 1', 'Reversión 1'], array_column($kardex['filas'], 'documento'));
        $this->assertSame([23000, 10400, 16000], array_map(intval(...), array_column($kardex['filas'], 'saldo_valor')));
        $this->assertSame('Revierte Consumo 1', $kardex['filas'][2]['detalle']);
        [$inicial, $totales] = [$kardex['filas'][0], $kardex['totales']];
        foreach (['cantidad', 'valor'] as $cifra) {
            $this->assertEqualsWithDelta($totales["saldo_{$cifra}"], $inicial["saldo_{$cifra}"] + $totales["entrada_{$cifra}"] - $totales["salida_{$cifra}"], 0.001);
        }
    }

    public function test_el_saldo_final_del_kardex_es_la_existencia(): void
    {
        $this->parametro('stock_negativo', 'advertir');
        foreach ([1, 2, 3] as $bodega) {
            $this->mover('COM', $bodega, 3, 100);
            $this->mover('CON', $bodega, 8, avisos: ['stock']);
            $this->mover('COM', $bodega, 20, 120);
            $kardex = $this->leer(Reporte::Kardex, ['articulo' => '1', 'bodega' => (string) $bodega, 'flujo' => 'contable']);
            $existencia = $this->leer(Reporte::Existencias, ['articulo' => '1', 'bodega' => (string) $bodega])['filas'][0];
            $this->assertEquals([15, 1800], [$existencia['cantidad'], $existencia['valor']]);
            $this->assertEquals([15, 1800], [$kardex['totales']['saldo_cantidad'], $kardex['totales']['saldo_valor']]);
            $this->assertStringContainsString('sin existencia', $kardex['filas'][4]['detalle']);
        }
    }

    public function test_las_existencias_son_las_de_la_fecha_de_corte(): void
    {
        $this->ejemplo();
        $this->assertEquals([20, 23000], $this->existencia('2026-02-05'));
        $this->assertEquals([8, 10400], $this->existencia('2026-02-28'));
        $this->assertEquals([13, 16000], $this->existencia(self::HOY));

        $this->assertCount(1, $this->leer(Reporte::Existencias, ['tipo' => (string) $this->tipos['CON']])['filas']);
        $this->assertSame([], $this->leer(Reporte::Existencias, ['tipo' => (string) $this->tipos['VEN']])['filas']);
        $this->assertSame([], $this->leer(Reporte::Existencias, ['flujo' => 'no_contable'])['filas']);
        $this->anular((int) $this->db->table('kardex_documentos')->where('tipo_id', $this->tipos['CON'])->value('id'));
        $this->mover('CON', 2, 20, fecha: self::HOY);
        $this->assertSame([], $this->leer(Reporte::Existencias, [])['filas']);
        $this->assertCount(1, $this->leer(Reporte::Existencias, ['con_ceros' => '1'])['filas']);
    }

    public function test_movimientos_y_correcciones(): void
    {
        $this->ejemplo();
        $this->assertCount(4, $this->leer(Reporte::Movimientos, [])['filas']);
        $this->assertCount(2, $this->leer(Reporte::Movimientos, ['tipo' => (string) $this->tipos['COM'], 'texto' => 'papel'])['filas']);

        $correccion = $this->leer(Reporte::Correcciones, [])['filas'][0];
        $this->assertSame(['Reversión 1', 'Consumo 1', 12.0, 5.0, 7.0, 5600.0, 'Error', 'JEFE'], [$correccion['documento'], $correccion['original'], $correccion['movido'], $correccion['cantidad'], $correccion['pendiente'], $correccion['valor'], $correccion['motivo'], $correccion['usuario']]);
    }

    public function test_pide_los_filtros_del_kardex(): void
    {
        $this->assertRechaza('Escoja el artículo y la bodega', fn () => $this->leer(Reporte::Kardex, []));
        $this->assertRechaza('fecha de corte', fn () => $this->leer(Reporte::Existencias, ['hasta' => '']));
        $this->assertRechaza('mayor que la final', fn () => $this->leer(Reporte::Movimientos, ['desde' => '2026-07-01']));
    }

    public function test_arma_el_excel_de_cada_reporte_y_el_pdf_del_kardex(): void
    {
        $this->ejemplo();
        $issuer = new Issuer('ENTIDAD', '900');
        foreach (Reporte::cases() as $reporte) {
            $input = ['articulo' => '1', 'bodega' => '2', 'flujo' => 'contable'];
            $filtros = FiltrosReporte::fromInput($reporte, $input + ['hasta' => self::HOY])->label(new CatalogoRepository($this->db));
            $this->assertStringContainsString('Artículo: A1 - CUADERNO', $filtros);
            $archivo = new ReporteArchivo($issuer, $reporte, $this->leer($reporte, $input), $filtros, '30/06/2026 08:00', '');
            $hoja = $archivo->excel()->getActiveSheet();
            $this->assertSame('TOTAL', $hoja->getCell('A'.$hoja->getHighestRow())->getValue());
        }
        $pdf = new ReporteArchivo($issuer, Reporte::Kardex, $this->leer(Reporte::Kardex, $input), $filtros, '30/06/2026 08:00', '');
        $this->assertStringStartsWith('%PDF', $pdf->pdf(['Bodega' => '02'], 'JEFE', '10.0.0.1')->Output('', 'S'));
    }

    /**
     * Entran 10 a 1.000 y 10 a 1.300, salen 12 y se revierten 5.
     */
    private function ejemplo(): void
    {
        $this->mover('COM', 2, 10, 1000, '2026-02-01');
        $this->mover('COM', 2, 10, 1300, '2026-02-05');
        $this->revertir($this->mover('CON', 2, 12, fecha: '2026-02-10'), 5, '2026-03-01');
    }

    /**
     * @return array{float, float}
     */
    private function existencia(string $corte): array
    {
        $fila = $this->leer(Reporte::Existencias, ['hasta' => $corte])['filas'][0];

        return [$fila['cantidad'], $fila['valor']];
    }

    /**
     * @param  array<string, string>  $input
     * @return array{filas: list<array<string, mixed>>, totales: array<string, float>}
     */
    private function leer(Reporte $reporte, array $input): array
    {
        return (new ReporteRepository($this->db))->read($reporte, FiltrosReporte::fromInput($reporte, $input + ['hasta' => self::HOY]));
    }
}
