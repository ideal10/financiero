<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionInversion;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FilaEjecucion;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionInversion\EjecucionInversion;
use Modules\Presupuesto\EjecucionInversion\EjecucionInversionQuery;
use Modules\Presupuesto\EjecucionInversion\FiltrosInversion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\EjecucionGastos\EjecucionGastosDatabase;

/**
 * Lo que lee la ejecución de inversión, sobre la base de la ejecución de
 * gastos (ver EjecucionGastosDatabase): el proyecto B1 del programático
 * 459903100 (sector 45, programa 4599, subprograma 1000) y un egreso de
 * nómina sin BPIN.
 */
final class EjecucionInversionQueryTest extends TestCase
{
    use EjecucionGastosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
    }

    private function query(): EjecucionInversionQuery
    {
        return new EjecucionInversionQuery($this->db, [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function ejecucion(array $filtros = []): EjecucionInversion
    {
        return $this->query()->ejecucion(FiltrosInversion::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * @return array<string, array<string, float>>
     */
    private static function rubros(EjecucionInversion $ejecucion): array
    {
        $rubros = [];
        foreach ($ejecucion->filas() as $fila) {
            if ($fila->esRubro()) {
                $rubros[$fila->codigo.' '.$fila->fuente.' '.$fila->medioPago] = array_filter($fila->valores->toArray(), fn (float $valor): bool => $valor != 0.0);
            }
        }

        return $rubros;
    }

    /**
     * Las mismas filas y el mismo total que la inversión de la ejecución general.
     */
    public function test_lee_solo_la_inversion_con_las_lecturas_de_la_ejecucion_general(): void
    {
        $ejecucion = $this->ejecucion();
        $general = (new EjecucionGastosQuery($this->db, [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]))
            ->ejecucion(FiltrosEjecucion::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));

        $this->assertEquals($general->inversion, $ejecucion->filas());
        $this->assertEquals($general->totalInversion(), $ejecucion->total);
        $this->assertSame([
            '459903100 1.2.1 CSF' => ['egreso' => 40.0],
            '459903100-B1 1.2.1 CSF' => ['inicial' => 1000.0, 'credito' => 60.0, 'contracredito' => 10.0, 'cdp' => 850.0, 'rp' => 740.0, 'cxp' => 640.0, 'egreso' => 600.0],
            '459903100-B1 1.3.2 CSF' => ['adicion' => 400.0],
            '459903100-B1 1.3.2 SSF' => ['inicial' => 200.0],
        ], self::rubros($ejecucion));
    }

    public function test_filtra_por_sector_programa_subprograma_y_producto(): void
    {
        $this->assertCount(4, self::rubros($this->ejecucion(['sectores' => ['45', '12'], 'programas' => ['4599'], 'subprogramas' => ['45991000'], 'productos' => ['4599031']])));
        $this->assertSame([], self::rubros($this->ejecucion(['sectores' => ['12']])));
        $this->assertSame([], self::rubros($this->ejecucion(['sectores' => ['45'], 'programas' => ['4501']])));
        $this->assertSame([], self::rubros($this->ejecucion(['subprogramas' => ['45990800']])));
        $this->assertSame([], self::rubros($this->ejecucion(['productos' => ['4599032']])));
    }

    public function test_el_nivel_corta_en_el_programa(): void
    {
        $ejecucion = $this->ejecucion(['nivel' => '2']);

        $this->assertSame(
            [['A', '45', 'Sector: gobierno territorial'], ['C', '4599', 'Programa: fortalecimiento']],
            array_map(fn (FilaEjecucion $f): array => [$f->tipo, $f->codigo, $f->nombre], $ejecucion->filas()),
        );
        $this->assertSame(1200.0, $ejecucion->filas()[1]->valores->inicial);
        $this->assertSame(640.0, $ejecucion->total->egreso);
    }

    public function test_las_opciones_incluyen_los_clasificadores_de_inversion(): void
    {
        $this->db->table('ccpetprogramas')->insert([
            ['codigo' => '4599', 'nombre' => 'FORTALECIMIENTO', 'codigo_subprograma' => '1000', 'nombre_subprograma' => 'INTERSUBSECTORIAL', 'version' => 1],
            ['codigo' => '4501', 'nombre' => 'VIEJO', 'codigo_subprograma' => '0800', 'nombre_subprograma' => 'VIEJO', 'version' => 0],
        ]);
        $opciones = $this->query()->opciones();

        $this->assertSame('16', $opciones['unidad']);
        $this->assertSame([['codigo' => '1', 'nombre' => 'Vigencia actual'], ['codigo' => '2', 'nombre' => 'Reservas']], $opciones['vigencias_gasto']);
        $this->assertSame([['codigo' => '45', 'nombre' => 'GOBIERNO TERRITORIAL']], $opciones['sectores']);
        $this->assertSame([['codigo' => '4599', 'nombre' => 'FORTALECIMIENTO']], $opciones['programas']);
        $this->assertSame([['codigo' => '45991000', 'nombre' => 'INTERSUBSECTORIAL', 'programa' => '4599']], $opciones['subprogramas']);
        $this->assertSame([['codigo' => '4599031', 'nombre' => 'SERVICIO DE ARCHIVO']], $opciones['productos']);
    }

    /**
     * Como `action=fuentes` de la legacy: las de inversión (adiciones y créditos con BPIN, proyectos), no las de funcionamiento.
     */
    public function test_las_fuentes_son_las_de_inversion(): void
    {
        $this->db->table('ccpet_adiciones')->insert([
            'cuenta' => '2.1.1.01', 'fuente' => '1.4.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF',
            'valor' => 10, 'vigencia' => '2025', 'fecha' => '2025-03-01', 'bpim' => '', 'programatico' => '', 'tipo_cuenta' => 'G',
        ]);

        $this->assertSame([['codigo' => '1.2.1', 'nombre' => 'ICLD'], ['codigo' => '1.3.2', 'nombre' => 'SGP']], $this->query()->fuentes('2025'));
        $this->assertSame([], $this->query()->fuentes('2026'));
    }
}
