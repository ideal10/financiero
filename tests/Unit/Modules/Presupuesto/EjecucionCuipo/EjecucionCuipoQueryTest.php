<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionCuipo;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionCuipo\EjecucionCuipo;
use Modules\Presupuesto\EjecucionCuipo\EjecucionCuipoQuery;
use Modules\Presupuesto\EjecucionCuipo\FilaCuipo;
use Modules\Presupuesto\EjecucionCuipo\FiltrosCuipo;
use Modules\Presupuesto\EjecucionInversion\EjecucionInversionQuery;
use Modules\Presupuesto\EjecucionInversion\FiltrosInversion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\EjecucionGastos\EjecucionGastosDatabase;

/**
 * Lo que lee la ejecución CUIPO, sobre la base de la ejecución de gastos
 * (ver EjecucionGastosDatabase) con el CPC de cada línea: el CDP y el RP de
 * B1 son del CPC 83990; la reversión del CDP y la orden, del 82120.
 */
final class EjecucionCuipoQueryTest extends TestCase
{
    use EjecucionGastosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
        foreach (['ccpetcdp_detalle', 'ccpetrp_detalle', 'tesoordenpago_det', 'tesoegresosnomina_det'] as $tabla) {
            $this->db->statement("ALTER TABLE {$tabla} ADD productoservicio VARCHAR(50) NOT NULL DEFAULT ''");
        }
        foreach (['ccpetbienestransportables', 'ccpetservicios'] as $tabla) {
            $this->db->statement("CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(20), titulo VARCHAR(200))");
        }
        $this->db->table('ccpetservicios')->insert([['grupo' => '83990', 'titulo' => 'Otros profesionales'], ['grupo' => '82120', 'titulo' => 'Asesoría']]);
        $this->db->table('cuentasccpet')->insert([['codigo' => '2.3', 'nombre' => 'Inversión', 'tipo' => 'A', 'version' => 2], ['codigo' => '2.3.2.02', 'nombre' => 'Servicios', 'tipo' => 'C', 'version' => 2]]);
        foreach (['ccpetcdp_detalle', 'ccpetrp_detalle'] as $tabla) {
            $this->db->table($tabla)->where('cuenta', '2.3.2.02')->where('tipo_mov', '201')->update(['productoservicio' => '83990']);
            $this->db->table($tabla)->where('cuenta', '2.3.2.02')->where('tipo_mov', '401')->update(['productoservicio' => '82120']);
        }
        $this->db->table('tesoordenpago_det')->where('cuentap', '2.3.2.02')->update(['productoservicio' => '82120']);
    }

    /**
     * @return list<SeccionRed>
     */
    private function bases(): array
    {
        return [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function ejecucion(array $filtros = []): EjecucionCuipo
    {
        return (new EjecucionCuipoQuery($this->db, $this->bases()))->ejecucion(FiltrosCuipo::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * La reversión cuenta aunque su CPC no sea el de la línea reversada; la de
     * un CDP de otro año, no (la regla de la ejecución de inversión).
     */
    public function test_separa_la_ejecucion_de_cada_proyecto_por_cuenta_y_cpc(): void
    {
        $filas = array_map(static fn (FilaCuipo $fila): array => [
            $fila->codigo(), $fila->fuente.' '.$fila->medioPago, $fila->nombre(), array_filter($fila->valores->toArray(), fn (float $valor): bool => $valor != 0.0),
        ], $this->ejecucion()->filas);

        $this->assertSame([
            ['459903100', '1.2.1 CSF', 'Sin BPIN', ['egreso' => 40.0]],
            ['2.3.2.02', '1.2.1 CSF', 'Servicios', ['egreso' => 40.0]],
            ['459903100-B1', '1.2.1 CSF', 'Archivo central', ['inicial' => 1000.0, 'credito' => 60.0, 'contracredito' => 10.0, 'cdp' => 850.0, 'rp' => 740.0, 'cxp' => 640.0, 'egreso' => 600.0]],
            ['2.3.2.02', '1.2.1 CSF', 'Servicios', ['cdp' => 850.0, 'rp' => 740.0, 'cxp' => 640.0, 'egreso' => 600.0]],
            ['CPC 82120', '1.2.1 CSF', 'Asesoría', ['cdp' => -50.0, 'cxp' => 600.0, 'egreso' => 600.0]],
            ['CPC 83990', '1.2.1 CSF', 'Otros profesionales', ['cdp' => 900.0, 'rp' => 740.0, 'cxp' => 40.0]],
            ['459903100-B1', '1.3.2 CSF', 'Archivo central', ['adicion' => 400.0]],
            ['459903100-B1', '1.3.2 SSF', 'Archivo central', ['inicial' => 200.0]],
        ], $filas);
    }

    public function test_el_total_es_el_de_la_ejecucion_de_inversion(): void
    {
        $rango = ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31'];
        $inversion = (new EjecucionInversionQuery($this->db, $this->bases()))->ejecucion(FiltrosInversion::desde($rango));

        $this->assertEquals($inversion->total, $this->ejecucion()->total);
        $this->assertEquals($inversion->total, $this->ejecucion(['agrupar' => 'cuenta'])->total);
    }

    public function test_solo_trae_inversion_y_aplica_los_filtros(): void
    {
        $this->assertSame([], array_filter($this->ejecucion(['agrupar' => 'cuenta'])->filas, fn (FilaCuipo $f): bool => $f->cuenta !== '' && ! str_starts_with($f->cuenta, '2.3')));
        $this->assertSame(200.0, $this->ejecucion(['medio_pago' => 'SSF'])->total->definitivo());
        $this->assertSame(400.0, $this->ejecucion(['medio_pago' => 'CSF', 'fuentes' => ['1.3.2']])->total->definitivo());
        $this->assertSame([], $this->ejecucion(['vigencia_gasto' => '2'])->filas);
    }

    public function test_las_opciones_y_las_fuentes_son_las_de_inversion(): void
    {
        $query = new EjecucionCuipoQuery($this->db, $this->bases());

        $this->assertSame(['unidades', 'unidad', 'vigencias_gasto', 'clasificadores', 'vigencias'], array_keys($query->opciones()));
        $this->assertSame(['1.2.1', '1.3.2'], array_column($query->fuentes('2025'), 'codigo'));
    }
}
