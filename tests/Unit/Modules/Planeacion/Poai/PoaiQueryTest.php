<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Poai;

use Modules\Planeacion\Poai\FiltrosPoai;
use Modules\Planeacion\Poai\InvalidPoai;
use Modules\Planeacion\Poai\Poai;
use Modules\Planeacion\Poai\PoaiQuery;
use Modules\Planeacion\Poai\RenglonPoai;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\PlaneacionTables;

/**
 * El POAI de 2026 de un plan con dos metas del mismo indicador (19.1 y 19.2),
 * una sin recursos (19.3) y dos proyectos del mismo programa.
 */
final class PoaiQueryTest extends TestCase
{
    use PlaneacionTables {
        setUp as private crearTablas;
    }

    protected function setUp(): void
    {
        $this->crearTablas();
        foreach ([
            "ALTER TABLE ccpetproductos ADD producto VARCHAR(200) NOT NULL DEFAULT '', ADD version INT NOT NULL DEFAULT 1",
            "ALTER TABLE ccpetprogramas ADD codigo_subprograma VARCHAR(5) NOT NULL DEFAULT '', ADD nombre_subprograma VARCHAR(200) NOT NULL DEFAULT '', ADD version INT NOT NULL DEFAULT 1",
            'ALTER TABLE ccpetsectores ADD version INT NOT NULL DEFAULT 1',
            'ALTER TABLE ccpet_fuentes_cuipo ADD version INT NOT NULL DEFAULT 1',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('ccpetsectores')->insert(['codigo' => '19', 'nombre' => 'Salud']);
        $this->db->table('ccpetprogramas')->insert([
            ['codigo' => '1905', 'nombre' => 'Salud pública', 'codigo_subprograma' => '0300', 'nombre_subprograma' => 'Otro'],
            ['codigo' => '1905', 'nombre' => 'Salud pública', 'codigo_subprograma' => '0301', 'nombre_subprograma' => 'Intersubsectorial'],
        ]);
        $this->db->table('ccpetproductos')->insert(['codigo_indicador' => '190502100', 'producto' => 'Campañas', 'indicador_producto' => 'Campañas realizadas', 'unidad_medida' => 'Número']);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.4.2.02', 'nombre' => 'SGP salud'], ['codigo_fuente' => '1.2.1.0.00', 'nombre' => 'Propios']]);
        $this->db->table('planacareas')->insert([['nombrearea' => 'SALUD'], ['nombrearea' => 'GOBIERNO']]);

        $this->usarPlan();
        foreach (['19.1' => 5, '19.2' => 3, '19.3' => 2] as $codigo => $cantidad) {
            $this->db->table('plan_indicativo_det_metas')->insert([
                'plan_id' => 1, 'codigo' => $codigo, 'indicador' => '190502100', 'nombre' => "Meta {$codigo}", 'cantidad' => 20, 'linea_base' => 1,
                'cuatrenio' => json_encode([['periodo' => '2026', 'cantidad' => (string) $cantidad], ['periodo' => 2027, 'cantidad' => 0]]),
            ]);
        }
        $this->proyecto('2026001', 1, 1000);
        $this->proyecto('2026002', 2, 500);
        $this->recurso(1, '19.1', 700);
        $this->recurso(1, '19.2', 300);
        $this->recurso(2, '19.1', 500, '1.2.1.0.00');
    }

    private function proyecto(string $bpin, int $responsable, float $inscrito): void
    {
        $id = $this->db->table('plan_banco_proyectos')->insertGetId(['pdt_id' => 1, 'bpin' => $bpin, 'objeto' => "PROYECTO {$bpin}", 'estado_proyecto' => 'viabilizado', 'sector' => '19', 'programa' => '1905', 'subprograma' => '19050301', 'responsable' => $responsable]);
        $this->db->table('plan_inscripcion_proyectos')->insert(['banco_proyecto_id' => $id, 'valor' => $inscrito, 'vigencia' => 2026]);
    }

    private function recurso(int $proyecto, string $meta, float $valor, string $fuente = '1.2.4.2.02', string $vigencia = '2026'): void
    {
        $this->db->table('plan_banco_proyectos_det')->insert(['banco_proyecto_id' => $proyecto, 'indicador' => '190502100', 'meta' => $meta, 'fuente' => $fuente, 'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => $vigencia]);
    }

    /**
     * @param  array<string, string>  $filtros
     */
    private function poai(array $filtros = [], string $vigencia = '2026'): Poai
    {
        return (new PoaiQuery($this->db))->poai(FiltrosPoai::fromInput(['plan' => '1', 'vigencia' => $vigencia] + $filtros));
    }

    /**
     * @return list<array{string, string, float}>
     */
    private static function resumen(Poai $poai): array
    {
        return array_map(static fn (RenglonPoai $renglon): array => [$renglon->bpin, $renglon->meta, $renglon->valor], $poai->renglones);
    }

    public function test_the_value_of_metas_sharing_an_indicator_is_counted_once(): void
    {
        $poai = $this->poai();

        // Por dependencia (GOBIERNO antes que SALUD); el proyecto 2 no invierte en 19.2 y no sale en ella.
        $this->assertSame([['2026002', '19.1', 500.0], ['2026001', '19.1', 700.0], ['2026001', '19.2', 300.0]], self::resumen($poai));
        $this->assertSame(1500.0, $poai->total());
        $this->assertSame(2, $poai->metas());
        $this->assertSame([500.0, 1000.0], array_map(static fn ($proyecto): float => $proyecto->total(), $poai->proyectos()));
    }

    public function test_a_line_describes_its_project_meta_and_source(): void
    {
        $this->db->table('plan_banco_proyectos_det_actividades')->insert([
            ['banco_proyecto_id' => 1, 'indicador' => '190502100', 'descripcion' => ' Vacunar '],
            ['banco_proyecto_id' => 2, 'indicador' => '190502100', 'descripcion' => 'De otro proyecto'],
        ]);
        $renglon = $this->poai()->renglones[2];

        $this->assertSame(
            ['SALUD', 'SOCIAL', 'Salud', 'Salud pública', '0301', 'Intersubsectorial', '1905021', 'Campañas', 'Campañas realizadas', 'Número', 'Meta 19.2', 1.0, 20.0, 3.0, ['Vacunar'], 'SGP salud'],
            [$renglon->nombreDependencia, $renglon->linea(), $renglon->nombreSector, $renglon->nombrePrograma, $renglon->subprograma, $renglon->nombreSubprograma, $renglon->producto, $renglon->nombreProducto, $renglon->nombreIndicador, $renglon->unidad, $renglon->nombreMeta, $renglon->lineaBase, $renglon->cuatrienio, $renglon->programado, $renglon->actividades, $renglon->nombreFuente],
        );
    }

    public function test_the_same_resource_in_two_records_is_one_line(): void
    {
        $this->recurso(1, '19.2', 50);

        $this->assertSame(['2026001', '19.2', 350.0], self::resumen($this->poai())[2]);
    }

    public function test_the_filters_reduce_the_lines_but_not_the_options(): void
    {
        $this->assertSame(500.0, $this->poai(['fuente' => '1.2.1.0.00'])->total());
        $this->assertSame(1000.0, $this->poai(['dependencia' => '1'])->total());
        $this->assertSame(1500.0, $this->poai(['linea' => '1', 'sector' => '19'])->total());
        $this->assertSame(0.0, $this->poai(['linea' => '2'])->total());

        $poai = $this->poai(['fuente' => '1.2.1.0.00']);
        $this->assertSame(['1.2.1.0.00' => '1.2.1.0.00 - Propios', '1.2.4.2.02' => '1.2.4.2.02 - SGP salud'], $poai->opciones['fuentes']);
        $this->assertSame([2 => 'GOBIERNO', 1 => 'SALUD'], $poai->opciones['dependencias']);
        $this->assertSame('Vigencia: 2026   ·   Fuente: 1.2.1.0.00 - Propios', $poai->descripcion());
    }

    public function test_the_registration_covers_the_later_years_of_the_plan(): void
    {
        $this->recurso(1, '19.1', 900, vigencia: '2027');

        $poai = $this->poai(vigencia: '2027');
        $this->assertSame([['2026001', '19.1', 900.0]], self::resumen($poai));
        $this->assertSame(['Metas con recursos sin cantidad programada para 2027: 1 — 19.1.'], $poai->avisos);
    }

    public function test_a_project_without_an_active_registration_is_left_out_with_a_notice(): void
    {
        $this->db->table('plan_inscripcion_proyectos')->where('banco_proyecto_id', 2)->update(['estado' => 'N']);

        $poai = $this->poai();
        $this->assertSame(1000.0, $poai->total());
        $this->assertSame('Proyectos con recursos pero sin inscripción activa, que no entran: 1 — 2026002 ($500.00).', $poai->avisos[0]);
    }

    public function test_an_annulled_project_is_left_out(): void
    {
        $this->db->table('plan_banco_proyectos')->where('id', 2)->update(['estado' => 'N']);

        $this->assertSame(1000.0, $this->poai()->total());
    }

    public function test_what_planning_decides_freely_has_no_notice(): void
    {
        // Un valor inscrito distinto, una meta programada sin recursos (19.3) y un recurso en cero.
        $this->db->table('plan_inscripcion_proyectos')->where('banco_proyecto_id', 1)->update(['valor' => 800]);
        $this->recurso(1, '19.3', 0);

        $poai = $this->poai();
        $this->assertSame([], $poai->avisos);
        $this->assertCount(3, $poai->renglones);
    }

    public function test_the_plan_must_be_active(): void
    {
        $this->assertSame([['id' => 1, 'nombre' => 'PLAN UNO', 'vigencias' => [2024, 2025, 2026, 2027]]], (new PoaiQuery($this->db))->planes());
        $this->db->table('plan_pdt')->update(['estado' => 'N']);
        $this->assertSame([], (new PoaiQuery($this->db))->planes());

        $this->expectException(InvalidPoai::class);
        $this->poai();
    }
}
