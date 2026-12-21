<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

/**
 * El resumen del presupuesto inicial, como fuenteModel::dataFuentes() de
 * Diferencia entre fuentes.
 */
final class ResumenPresupuestoInicialQueryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        foreach ([
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE ccpetinicialing (cuenta VARCHAR(50), fuente VARCHAR(50), vigencia VARCHAR(4), valor DOUBLE)',
            'CREATE TABLE ccpetinicialgastosfun (cuenta VARCHAR(50), fuente VARCHAR(50), vigencia VARCHAR(4), valor DOUBLE)',
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, vigencia VARCHAR(4), estado VARCHAR(1))',
            'CREATE TABLE ccpproyectospresupuesto_presupuesto (codproyecto INT, id_fuente VARCHAR(50), valorcsf DOUBLE, valorssf DOUBLE)',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50), nombre VARCHAR(200))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('admbloqueoanio')->insert([['anio' => '2025', 'bloqueado' => 'N'], ['anio' => '2026', 'bloqueado' => 'N'], ['anio' => '2024', 'bloqueado' => 'S']]);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD'], ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP']]);
        $this->db->table('ccpetinicialing')->insert([
            ['cuenta' => '1.1', 'fuente' => '1.2.1', 'vigencia' => '2026', 'valor' => 1000],
            ['cuenta' => '1.2', 'fuente' => '1.3.2_x', 'vigencia' => '2026', 'valor' => 500],
            ['cuenta' => '1.1', 'fuente' => '1.2.1', 'vigencia' => '2025', 'valor' => 9999],
        ]);
        $this->db->table('ccpetinicialgastosfun')->insert([
            ['cuenta' => '2.1', 'fuente' => '1.2.1', 'vigencia' => '2026', 'valor' => 700],
            ['cuenta' => '2.2', 'fuente' => '1.2.1', 'vigencia' => '2026', 'valor' => 100.255],
        ]);
        $this->db->table('ccpproyectospresupuesto')->insert([['id' => 1, 'vigencia' => '2026', 'estado' => 'S'], ['id' => 2, 'vigencia' => '2026', 'estado' => 'N']]);
        $this->db->table('ccpproyectospresupuesto_presupuesto')->insert([
            ['codproyecto' => 1, 'id_fuente' => '1.3.2', 'valorcsf' => 300, 'valorssf' => 200],
            ['codproyecto' => 1, 'id_fuente' => '1.4', 'valorcsf' => 50, 'valorssf' => 0],
            ['codproyecto' => 2, 'id_fuente' => '1.2.1', 'valorcsf' => 777, 'valorssf' => 0],
        ]);
    }

    /**
     * @param  list<SeccionRed>|null  $secciones
     */
    private function query(?array $secciones = null): ResumenPresupuestoInicialQuery
    {
        return new ResumenPresupuestoInicialQuery($this->db, $secciones ?? [new SeccionRed('16', 'Propia', fn (): Connection => $this->db)]);
    }

    public function test_vigencias_sin_bloquear_de_la_mas_reciente(): void
    {
        $this->assertSame(['2026', '2025'], $this->query()->vigencias());
    }

    public function test_totales_y_cuadre_por_fuente(): void
    {
        $resumen = $this->query()->resumen('2026');

        $this->assertSame([1500.0, 800.26, 550.0, 1350.26, 149.74], [$resumen['ingresos'], $resumen['funcionamiento'], $resumen['inversion'], $resumen['gastos'], $resumen['diferencia']]);
        $this->assertSame([
            ['codigo' => '1.2.1', 'nombre' => 'ICLD', 'ingresos' => 1000.0, 'funcionamiento' => 800.26, 'inversion' => 0.0, 'gastos' => 800.26, 'diferencia' => 199.74],
            ['codigo' => '1.3.2', 'nombre' => 'SGP', 'ingresos' => 500.0, 'funcionamiento' => 0.0, 'inversion' => 500.0, 'gastos' => 500.0, 'diferencia' => 0.0],
            ['codigo' => '1.4', 'nombre' => '', 'ingresos' => 0.0, 'funcionamiento' => 0.0, 'inversion' => 50.0, 'gastos' => 50.0, 'diferencia' => -50.0],
        ], $resumen['fuentes'], 'La fuente es lo que va antes del "_"; los proyectos anulados no cuentan.');
        $this->assertSame(2, $resumen['fuentes_descuadradas']);
        $this->assertSame([], $resumen['sin_leer']);
    }

    public function test_los_gastos_se_suman_en_cada_base_de_la_red_y_los_ingresos_solo_en_la_propia(): void
    {
        $resumen = $this->query([
            new SeccionRed('16', 'Propia', fn (): Connection => $this->db),
            new SeccionRed('21', 'Otra', fn (): Connection => $this->db),
        ])->resumen('2026');

        $this->assertSame([1500.0, 1600.52, 1100.0], [$resumen['ingresos'], $resumen['funcionamiento'], $resumen['inversion']]);
    }

    public function test_una_base_que_no_abre_queda_en_sin_leer(): void
    {
        $resumen = $this->query([
            new SeccionRed('16', 'Propia', fn (): Connection => $this->db),
            new SeccionRed('21', 'Hospital', fn (): Connection => throw new RuntimeException('sin acceso')),
        ])->resumen('2026');

        $this->assertSame(['21 - Hospital'], $resumen['sin_leer']);
        $this->assertSame(800.26, $resumen['funcionamiento']);
    }

    public function test_vigencia_sin_captura(): void
    {
        $resumen = $this->query()->resumen('2030');

        $this->assertSame([0.0, 0.0, [], 0], [$resumen['ingresos'], $resumen['gastos'], $resumen['fuentes'], $resumen['fuentes_descuadradas']]);
    }
}
