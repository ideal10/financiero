<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionCuipo;

use App\Pdf\Issuer;
use Modules\Presupuesto\EjecucionCuipo\ArbolCuipo;
use Modules\Presupuesto\EjecucionCuipo\EjecucionCuipo;
use Modules\Presupuesto\EjecucionCuipo\EjecucionCuipoPdf;
use Modules\Presupuesto\EjecucionCuipo\EjecucionCuipoSpreadsheet;
use Modules\Presupuesto\EjecucionCuipo\FilaCuipo;
use Modules\Presupuesto\EjecucionCuipo\FiltrosCuipo;
use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\InvalidEjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use PHPUnit\Framework\TestCase;

/**
 * El proyecto B1 (inicial 1.000) ejecuta la 2.3.2.02.02.008 con dos CPC y la
 * 2.3.1.01 sin CPC; el B2 (inicial 500), la 2.3.2.02.02.008 con uno.
 */
final class ArbolCuipoTest extends TestCase
{
    private const string SERVICIOS = '2.3.2.02.02.008';

    /**
     * @return list<Movimiento>
     */
    private static function movimientos(): array
    {
        $b1 = static fn (string $columna, float $valor, string $cuenta = '', string $cpc = ''): Movimiento => Movimiento::inversion($columna, $valor, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16', $cuenta, $cpc);

        return [
            Movimiento::inversion('inicial', 500, '459903200', 'B2', '1.3.2', '16', '1', 'SSF', '16'),
            Movimiento::inversion('cdp', 90, '459903200', 'B2', '1.3.2', '16', '1', 'SSF', '16', self::SERVICIOS, '83990'),
            $b1('inicial', 1000),
            $b1('cdp', 300, self::SERVICIOS, '83990'),
            $b1('rp', 300, self::SERVICIOS, '83990'),
            $b1('cdp', 200, self::SERVICIOS, '82120'),
            $b1('cdp', 50, '2.3.1.01'),
        ];
    }

    private static function ejecucion(string $agrupar, ?array $movimientos = null): EjecucionCuipo
    {
        $catalogo = new CatalogoEjecucion(
            [
                '2' => ['nombre' => 'Gastos', 'tipo' => 'A'],
                '2.3' => ['nombre' => 'Inversión', 'tipo' => 'A'],
                '2.3.1' => ['nombre' => 'Gastos de personal', 'tipo' => 'A'],
                '2.3.1.01' => ['nombre' => 'Sueldo', 'tipo' => 'C'],
                '2.3.2' => ['nombre' => 'Bienes y servicios', 'tipo' => 'A'],
                self::SERVICIOS => ['nombre' => 'Servicios a empresas', 'tipo' => 'C'],
            ],
            proyectos: ['B1' => ['nombre' => 'Archivo central', 'subprogramas' => []]],
            fuentes: ['1.2.1' => 'ICLD'],
        );
        $arbol = (new ArbolCuipo($catalogo, ['82120' => 'Asesoría', '83990' => 'Otros profesionales']))->construir($movimientos ?? self::movimientos(), $agrupar);

        return new EjecucionCuipo(FiltrosCuipo::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'agrupar' => $agrupar]), $arbol['filas'], $arbol['total'], ['21 - Fondo de salud']);
    }

    /**
     * @return list<string>
     */
    private static function resumen(EjecucionCuipo $ejecucion): array
    {
        return array_map(static function (FilaCuipo $fila): string {
            $columnas = $fila->columnas();

            return implode(' ', [$fila->tipo.$fila->profundidad, $fila->codigo(), $fila->tipo === FilaCuipo::CPC ? '' : '['.$fila->cpc.']', $columnas['definitivo'] ?? '—', $columnas['cdp'], $columnas['saldo'] ?? '—']);
        }, $ejecucion->filas);
    }

    public function test_por_proyecto_lleva_el_presupuesto_y_debajo_sus_cuentas_abiertas_por_cpc_si_hay_varios(): void
    {
        $ejecucion = self::ejecucion(FiltrosCuipo::POR_PROYECTO);

        $this->assertSame([
            'R0 459903100-B1 [] 1000 550 450',
            'C1 2.3.1.01 [] — 50 —',
            'C1 2.3.2.02.02.008 [] — 500 —',
            'P2 CPC 82120  — 200 —',
            'P2 CPC 83990  — 300 —',
            'R0 459903200-B2 [] 500 90 410',
            'C1 2.3.2.02.02.008 [83990] — 90 —',
        ], self::resumen($ejecucion));
        $this->assertSame([1500.0, 640.0, 300.0], [$ejecucion->total->inicial, $ejecucion->total->cdp, $ejecucion->total->rp]);
        $this->assertSame(['Archivo central', 'Sueldo', 'Servicios a empresas', 'Asesoría'], array_map(fn (FilaCuipo $f): string => $f->nombre(), array_slice($ejecucion->filas, 0, 4)));
        $this->assertSame('No está en el banco de proyectos', $ejecucion->filas[5]->nombre());
    }

    public function test_por_cuenta_lleva_los_mayores_y_solo_la_2_3_tiene_presupuesto(): void
    {
        $ejecucion = self::ejecucion(FiltrosCuipo::POR_CUENTA);

        $this->assertSame([
            'A0 2.3 [] 1500 640 860',
            'A1 2.3.1 [] — 50 —',
            'C2 2.3.1.01 [] — 50 —',
            'R3 459903100-B1 [] — 50 —',
            'A1 2.3.2 [] — 590 —',
            'C4 2.3.2.02.02.008 [] — 590 —',
            'R5 459903100-B1 [] — 500 —',
            'P6 CPC 82120  — 200 —',
            'P6 CPC 83990  — 300 —',
            'R5 459903200-B2 [83990] — 90 —',
        ], self::resumen($ejecucion));
        $this->assertEquals(self::ejecucion(FiltrosCuipo::POR_PROYECTO)->total, $ejecucion->total);
    }

    /**
     * Lo ejecutado con y sin CPC en una cuenta también son dos CPC distintos.
     */
    public function test_lo_que_no_tiene_cpc_sale_como_uno_mas(): void
    {
        $linea = static fn (string $cpc, float $valor): Movimiento => Movimiento::inversion('cdp', $valor, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16', self::SERVICIOS, $cpc);

        $this->assertSame(
            ['459903100-B1', self::SERVICIOS, 'Sin CPC', 'CPC 83990'],
            array_map(fn (FilaCuipo $f): string => $f->codigo(), self::ejecucion(FiltrosCuipo::POR_PROYECTO, [$linea('83990', 10), $linea('', 5)])->filas),
        );
    }

    /**
     * Un documento reversado del todo no deja una cuenta en cero.
     */
    public function test_una_cuenta_que_quedo_en_cero_no_sale(): void
    {
        $linea = static fn (float $valor): Movimiento => Movimiento::inversion('cdp', $valor, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16', self::SERVICIOS, '83990');

        $this->assertCount(1, self::ejecucion(FiltrosCuipo::POR_PROYECTO, [$linea(10), $linea(-10)])->filas);
        $this->assertCount(1, self::ejecucion(FiltrosCuipo::POR_CUENTA, [$linea(10), $linea(-10)])->filas);
        $this->assertSame([], self::ejecucion(FiltrosCuipo::POR_CUENTA, [])->filas);
    }

    public function test_la_alerta_mira_el_saldo_solo_en_las_filas_con_presupuesto(): void
    {
        $filas = self::ejecucion(FiltrosCuipo::POR_PROYECTO, [
            Movimiento::inversion('inicial', 100, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('cdp', 150, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16', self::SERVICIOS),
        ])->filas;
        $this->assertSame([true, false], array_map(fn (FilaCuipo $f): bool => $f->alerta(), $filas));

        $filas = self::ejecucion(FiltrosCuipo::POR_PROYECTO, [Movimiento::inversion('rp', 5, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16', self::SERVICIOS)])->filas;
        $this->assertTrue($filas[1]->alerta(), 'Más compromisos que disponibilidad.');
    }

    public function test_los_filtros_son_siempre_de_inversion_y_validan_la_agrupacion(): void
    {
        $filtros = FiltrosCuipo::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'tipo_gasto' => '2.1']);
        $this->assertSame(['2.3', FiltrosCuipo::POR_PROYECTO], [$filtros->ejecucion->tipoGasto, $filtros->agrupar]);

        $this->expectException(InvalidEjecucionGastos::class);
        FiltrosCuipo::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'agrupar' => 'sector']);
    }

    /**
     * Cada fila del Excel lleva todos sus códigos; sin presupuesto, la celda va vacía.
     */
    public function test_el_pdf_y_el_excel_se_arman(): void
    {
        $issuer = new Issuer('Municipio de prueba', '800.000.000-1');
        $ejecucion = self::ejecucion(FiltrosCuipo::POR_PROYECTO);
        $this->assertStringStartsWith('%PDF', (new EjecucionCuipoPdf($issuer, $ejecucion))->build()->render()->Output('', 'S'));
        $this->assertSame("Servicios a empresas\nCPC 83990 - Otros profesionales", EjecucionCuipoPdf::celdaNombre($ejecucion->filas[6]));
        $this->assertSame("1.2.1\nICLD\n16 · 1 · CSF", EjecucionCuipoPdf::celdaFuente($ejecucion->filas[0]));

        $hoja = (new EjecucionCuipoSpreadsheet($issuer, $ejecucion, '22/12/2026 10:00'))->build()->getActiveSheet();
        $filas = [];
        foreach ($hoja->getRowIterator() as $fila) {
            $indice = $fila->getRowIndex();
            $filas[] = array_map(fn (string $columna): string => (string) $hoja->getCell($columna.$indice)->getValue(), ['A', 'B', 'C', 'E', 'G', 'I', 'N', 'O', 'U', 'Y']);
        }
        $this->assertContains(['Proyecto', '459903100', 'B1', '', '', '1.2.1', '1', '1000', '550', '450'], $filas);
        $this->assertContains(['CPC', '459903100', 'B1', self::SERVICIOS, '82120', '1.2.1', '1', '', '200', ''], $filas);
        $this->assertContains(['Cuenta', '459903200', 'B2', self::SERVICIOS, '83990', '1.3.2', '2', '', '90', ''], $filas);
        $this->assertContains('No se pudo leer la sección presupuestal 21 - Fondo de salud: su ejecución no está incluida.', array_column($filas, 0));
        $this->assertSame('Por proyecto', $ejecucion->descripcionFiltros());
    }
}
