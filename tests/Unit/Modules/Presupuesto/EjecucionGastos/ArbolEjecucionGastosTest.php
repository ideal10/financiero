<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use Modules\Presupuesto\EjecucionGastos\ArbolEjecucionGastos;
use Modules\Presupuesto\EjecucionGastos\CatalogoEjecucion;
use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use PHPUnit\Framework\TestCase;

/**
 * Las filas de la ejecución de gastos: rubros, mayores, orden y los
 * movimientos sin rubro (que la legacy dejaba solo en los mayores).
 */
final class ArbolEjecucionGastosTest extends TestCase
{
    private static function catalogo(): CatalogoEjecucion
    {
        return new CatalogoEjecucion(
            cuentas: [
                '2' => ['nombre' => 'Gastos', 'tipo' => 'A'],
                '2.1' => ['nombre' => 'Funcionamiento', 'tipo' => 'A'],
                '2.1.1' => ['nombre' => 'Gastos de personal', 'tipo' => 'A'],
                '2.1.1.01' => ['nombre' => 'Sueldo', 'tipo' => 'C'],
                '2.1.1.01-01' => ['nombre' => 'Sueldo-Auxiliar', 'tipo' => 'C'],
                '2.1.1.02' => ['nombre' => 'Primas', 'tipo' => 'C'],
                '2.2' => ['nombre' => 'Deuda', 'tipo' => 'A'],
            ],
            sectores: ['45' => 'GOBIERNO TERRITORIAL'],
            programas: ['4599' => 'Fortalecimiento'],
            subprogramas: ['1000' => 'Intersubsectorial'],
            productos: ['4599031' => 'Servicio de archivo'],
            programaticos: ['459903100' => 'Archivos organizados'],
            proyectos: ['B1' => ['nombre' => 'Archivo central', 'subprogramas' => ['459903100' => '1000']]],
            fuentes: ['1.2.1' => 'ICLD', '1.3.2' => 'SGP'],
        );
    }

    /**
     * @param  list<Movimiento>  $movimientos
     * @return array{funcionamiento: list<FilaEjecucion>, inversion: list<FilaEjecucion>}
     */
    private static function construir(array $movimientos): array
    {
        return (new ArbolEjecucionGastos(self::catalogo(), ['16' => 'Administración central']))->construir($movimientos);
    }

    public function test_funcionamiento_lleva_sus_mayores_y_el_orden_del_sort_legacy(): void
    {
        $filas = self::construir([
            Movimiento::funcionamiento('inicial', 1000, '2.1.1.01', '1.3.2', '16', '1', 'CSF', '16'),
            Movimiento::funcionamiento('inicial', 500, '2.1.1.01', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::funcionamiento('cdp', 300, '2.1.1.01', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::funcionamiento('credito', 40, '2.1.1.01-01', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::funcionamiento('egreso', 100, '2.1.1.02', '1.2.1', '16', '1', 'CSF', '16'),
        ])['funcionamiento'];

        $this->assertSame([
            ['A', '2', '', 0],
            ['A', '2.1', '', 1],
            ['A', '2.1.1', '', 2],
            ['C', '2.1.1.01', '1.2.1', 3],
            ['C', '2.1.1.01', '1.3.2', 3],
            ['C', '2.1.1.01-01', '1.2.1', 4],
            ['C', '2.1.1.02', '1.2.1', 3],
        ], array_map(fn (FilaEjecucion $f): array => [$f->tipo, $f->codigo, $f->fuente, $f->profundidad], $filas));

        $this->assertSame('Gastos de personal', $filas[2]->nombre);
        $this->assertSame(['inicial' => 1500.0, 'credito' => 40.0, 'cdp' => 300.0, 'egreso' => 100.0], array_intersect_key($filas[0]->valores->toArray(), ['inicial' => 0, 'credito' => 0, 'cdp' => 0, 'egreso' => 0]));
        $this->assertSame(1240.0, $filas[0]->valores->saldo());
        $this->assertSame('ICLD', $filas[3]->nombreFuente);
        $this->assertSame('Administración central', $filas[3]->nombreUnidad);
        $this->assertSame(200.0, $filas[3]->valores->saldo());
    }

    /**
     * Un pago sin presupuesto en el rubro: la legacy lo sumaba en los mayores y no lo mostraba; ahora tiene su fila, en amarillo.
     */
    public function test_un_movimiento_sin_presupuesto_tiene_su_rubro_en_alerta(): void
    {
        $filas = self::construir([Movimiento::funcionamiento('egreso', 100, '2.1.1.02', '', '16', '1', 'CSF', '16')])['funcionamiento'];

        $rubro = $filas[3];
        $this->assertSame(['2.1.1.02', 100.0], [$rubro->codigo, $rubro->valores->egreso]);
        $this->assertTrue($rubro->toArray()['alerta']);
        $this->assertFalse($filas[0]->toArray()['alerta']);
        $this->assertSame(100.0, $filas[0]->valores->egreso);
    }

    /**
     * Como la legacy, un rubro con presupuesto en cero sale; uno de ejecución en cero (un CDP reversado del todo) no.
     */
    public function test_solo_el_presupuesto_en_cero_hace_rubro(): void
    {
        $filas = self::construir([
            Movimiento::funcionamiento('inicial', 0, '2.1.1.01', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::funcionamiento('cdp', 0, '2.1.1.02', '1.2.1', '16', '1', 'CSF', '16'),
        ])['funcionamiento'];

        $this->assertSame(['2', '2.1', '2.1.1', '2.1.1.01'], array_map(fn (FilaEjecucion $f): string => $f->codigo, $filas));
    }

    public function test_el_mismo_rubro_en_dos_bases_son_dos_filas(): void
    {
        $filas = self::construir([
            Movimiento::funcionamiento('inicial', 10, '2.1.1.01', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::funcionamiento('inicial', 20, '2.1.1.01', '1.2.1', '16', '1', 'CSF', '21'),
        ])['funcionamiento'];

        $this->assertSame([['16', 10.0], ['21', 20.0]], array_map(fn (FilaEjecucion $f): array => [$f->unidad, $f->valores->inicial], array_slice($filas, 3)));
        $this->assertSame(30.0, $filas[0]->valores->inicial);
    }

    public function test_inversion_va_por_sector_programa_subprograma_producto_y_programatico(): void
    {
        $filas = self::construir([
            Movimiento::inversion('inicial', 1000, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('cdp', 200, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('cdp', 150, '459903100', 'B1', '1.2.1', '16', '1', 'CSF', '16'),
            Movimiento::inversion('adicion', 70, '459903100', 'B9', '1.3.2', '16', '1', 'CSF', '16'),
            Movimiento::inversion('egreso', 50, '459903100', '', '1.2.1', '16', '1', 'CSF', '16'),
        ])['inversion'];

        $this->assertSame([
            ['A', 'sector', '45', 'Sector: gobierno territorial', 0],
            ['A', 'programa', '4599', 'Programa: fortalecimiento', 1],
            ['A', 'subprograma', '45991000', 'Subprograma: intersubsectorial', 2],
            ['A', 'producto', '4599031', 'Producto: servicio de archivo', 3],
            ['A', 'programatico', '459903100', 'Programático: archivos organizados', 4],
            ['C', 'proyecto', '459903100', 'Proyecto: sin BPIN', 5],
            ['C', 'proyecto', '459903100-B1', 'Proyecto: Archivo central', 5],
            ['C', 'proyecto', '459903100-B9', 'Proyecto: no está en el banco de proyectos', 5],
        ], array_map(fn (FilaEjecucion $f): array => [$f->tipo, $f->nivel, $f->codigo, $f->nombre, $f->profundidad], $filas));

        $this->assertSame(350.0, $filas[6]->valores->cdp);
        $this->assertSame(['inicial' => 1000.0, 'adicion' => 70.0, 'cdp' => 350.0, 'egreso' => 50.0], array_intersect_key($filas[0]->valores->toArray(), ['inicial' => 0, 'adicion' => 0, 'cdp' => 0, 'egreso' => 0]));
        $this->assertEquals($filas[0]->valores, $filas[2]->valores);
    }

    public function test_sin_subprograma_conocido_el_rubro_cuelga_del_programa(): void
    {
        $filas = self::construir([Movimiento::inversion('egreso', 50, '120600500', '', '1.2.1', '16', '1', 'CSF', '16')])['inversion'];

        $this->assertSame(['12', '1206', '1206005', '120600500', '120600500'], array_map(fn (FilaEjecucion $f): string => $f->codigo, $filas));
    }

    /**
     * La ejecución de inversión pide un subprograma "sin subprograma" para que el corte por subprograma no pierda el rubro.
     */
    public function test_con_sin_subprograma_el_rubro_cuelga_de_un_subprograma_vacio(): void
    {
        $arbol = new ArbolEjecucionGastos(self::catalogo(), ['16' => 'Administración central'], conSinSubprograma: true);
        $filas = $arbol->construir([Movimiento::inversion('egreso', 50, '120600500', '', '1.2.1', '16', '1', 'CSF', '16')])['inversion'];

        $this->assertSame(
            [['12', 0], ['1206', 1], ['12060000', 2], ['1206005', 3], ['120600500', 4], ['120600500', 5]],
            array_map(fn (FilaEjecucion $f): array => [$f->codigo, $f->profundidad], $filas),
        );
        $this->assertSame('Subprograma: sin subprograma', $filas[2]->nombre);
        $this->assertSame(50.0, $filas[2]->valores->egreso);
    }
}
