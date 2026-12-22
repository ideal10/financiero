<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ReporteFuentes;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Modules\Presupuesto\ReporteFuentes\FilaFuente;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentes;
use Modules\Presupuesto\ReporteFuentes\ReporteFuentesQuery;
use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Modules\Presupuesto\EjecucionGastos\EjecucionGastosDatabase;

/**
 * El reporte por fuente con los gastos de EjecucionGastosDatabase (ICLD,
 * 1.2.1: inicial 1.800 + 1.000 de inversión, crédito 90, contracrédito 40,
 * reducción 20; SGP, 1.3.2: inicial 200 y adición 400) y estos ingresos:
 * inicial 2.800 de ICLD en 2025 y 90 en 2026, adición de ingresos 7.000,
 * reducción 5 y recaudos de 1.500 (ICLD), 60 con la fuente `1.2.1_01`, 25 de reservas (vigencia
 * del gasto 2) y 10 de 2026.
 */
final class ReporteFuentesQueryTest extends TestCase
{
    use EjecucionGastosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
        foreach ([
            "ALTER TABLE ccpet_adiciones ADD COLUMN IF NOT EXISTS estado VARCHAR(1) DEFAULT 'S', ADD COLUMN IF NOT EXISTS clasificador VARCHAR(20) DEFAULT ''",
            "ALTER TABLE ccpet_reducciones ADD COLUMN IF NOT EXISTS estado VARCHAR(1) DEFAULT 'S', ADD COLUMN IF NOT EXISTS tipo_cuenta VARCHAR(1) DEFAULT 'G'",
            'CREATE TABLE ccpetinicialing (cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), vigencia_gasto VARCHAR(5), medio_pago VARCHAR(5), valor DOUBLE, vigencia VARCHAR(4))',
            'CREATE TABLE tesoreciboscaja (id_recibos INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE pptorecibocajappto (idrecibo INT, cuenta VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45), medio_pago VARCHAR(5), vigencia_gasto VARCHAR(5), productoservicio VARCHAR(20), valor DOUBLE, vigencia VARCHAR(4), tipo VARCHAR(1))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $comun = ['cuenta' => '1.1.01', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF'];
        $this->db->table('ccpetinicialing')->insert([
            $comun + ['fuente' => '1.2.1', 'vigencia_gasto' => '1', 'valor' => 2800, 'vigencia' => '2025'],
            $comun + ['fuente' => '1.2.1', 'vigencia_gasto' => '1', 'valor' => 90, 'vigencia' => '2026'],
        ]);
        $this->db->table('ccpet_reducciones')->insert($comun + ['fuente' => '1.2.1', 'codigo_vigenciag' => '1', 'valor' => 5, 'vigencia' => '2025', 'fecha' => '2025-05-01', 'tipo_cuenta' => 'I', 'bpim' => '', 'programatico' => '']);
        $this->db->table('tesoreciboscaja')->insert([
            ['id_recibos' => 1, 'fecha' => '2025-02-01', 'estado' => 'S'], ['id_recibos' => 2, 'fecha' => '2025-02-02', 'estado' => 'N'], ['id_recibos' => 3, 'fecha' => '2026-02-01', 'estado' => 'S'],
        ]);
        $recaudo = fn (int $recibo, string $fuente, float $valor, string $vigenciaGasto = '1', string $vigencia = '2025'): array => $comun + ['idrecibo' => $recibo, 'fuente' => $fuente, 'vigencia_gasto' => $vigenciaGasto, 'productoservicio' => '', 'valor' => $valor, 'vigencia' => $vigencia, 'tipo' => ''];
        $this->db->table('pptorecibocajappto')->insert([
            $recaudo(1, '1.2.1', 1500), $recaudo(1, '1.2.1_01', 60), $recaudo(1, '1.2.1', 25, '2'), $recaudo(2, '1.2.1', 999), $recaudo(3, '1.2.1', 10, '1', '2026'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @param  list<SeccionRed>|null  $bases
     */
    private function reporte(array $filtros = [], ?array $bases = null): ReporteFuentes
    {
        return (new ReporteFuentesQuery($this->db, $bases ?? [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]))
            ->reporte(FiltrosReportePac::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * Los valores que no son cero, por "fuente/vigencia del gasto".
     *
     * @return array<string, array<string, float>>
     */
    private static function filas(ReporteFuentes $reporte): array
    {
        $filas = [];
        foreach ($reporte->filas as $fila) {
            $filas[$fila->fuente.'/'.$fila->vigenciaGasto] = array_filter($fila->valores(), fn (float $valor): bool => $valor != 0.0);
        }

        return $filas;
    }

    public function test_una_fila_por_fuente_y_vigencia_del_gasto_con_las_ejecuciones(): void
    {
        $filas = self::filas($this->reporte());

        $this->assertSame(['1.2.1/1', '1.2.1/2', '1.3.2/1'], array_keys($filas));
        $this->assertSame([
            'inicial_ingresos' => 2800.0, 'inicial_gastos' => 2800.0, 'adicion_ingresos' => 7000.0, 'adicion_gastos' => 100.0, 'reduccion_ingresos' => 5.0, 'reduccion_gastos' => 20.0,
            'credito' => 90.0, 'contracredito' => 40.0, 'definitivo_ingresos' => 9795.0, 'definitivo_gastos' => 2930.0, 'recaudo' => 1560.0, 'pago' => 1260.0, 'diferencia' => 300.0,
        ], $filas['1.2.1/1']);
        $this->assertSame(['recaudo' => 25.0, 'diferencia' => 25.0], $filas['1.2.1/2']);
        $this->assertSame(['inicial_gastos' => 200.0, 'adicion_gastos' => 400.0, 'definitivo_gastos' => 600.0], $filas['1.3.2/1']);
    }

    public function test_los_pagos_no_cuentan_anulados_ni_ordenes_de_otra_vigencia(): void
    {
        $antes = $this->reporte()->totales()['pago'];
        $this->db->table('tesoordenpago_det')->insert(['id_orden' => 90, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => 77, 'vigencia' => '2024']);
        $this->db->table('tesoordenpago_det')->insert(['id_orden' => 91, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => 33, 'vigencia' => '2025']);
        $this->db->table('tesoegresos')->insert([['id_egreso' => 90, 'id_orden' => 90, 'fecha' => '2025-07-01', 'estado' => 'S'], ['id_egreso' => 91, 'id_orden' => 91, 'fecha' => '2025-07-01', 'estado' => 'N']]);

        $this->assertSame($antes, $this->reporte()->totales()['pago']);
    }

    public function test_filtra_por_fuentes_sin_sufijo_y_varias_vigencias_del_gasto(): void
    {
        $this->assertSame(['1.3.2/1'], array_keys(self::filas($this->reporte(['fuentes' => ['1.3.2']]))));
        $this->assertSame(['1.2.1/2'], array_keys(self::filas($this->reporte(['vigencia_gasto' => ['2']]))));
        $this->assertSame(['1.2.1/1', '1.2.1/2'], array_keys(self::filas($this->reporte(['vigencia_gasto' => ['1', '2'], 'fuentes' => ['1.2.1']]))));
        $this->assertSame('2 Reservas', $this->reporte(['vigencia_gasto' => ['2']])->descripcion()['vigencia']);
    }

    public function test_un_rango_de_varios_anios_suma_lo_de_cada_anio(): void
    {
        $de = fn (string $inicial, string $final): array => $this->reporte(['fecha_inicial' => $inicial, 'fecha_final' => $final])->totales();
        $a2024 = $de('2024-01-01', '2024-12-31');
        $a2025 = $de('2025-01-01', '2025-12-31');
        $a2026 = $de('2026-01-01', '2026-12-31');

        $this->assertSame(90.0, $a2026['inicial_ingresos']);
        foreach ($de('2024-01-01', '2026-12-31') as $columna => $valor) {
            $this->assertSame($a2024[$columna] + $a2025[$columna] + $a2026[$columna], $valor, $columna);
        }
    }

    public function test_suma_las_bases_de_la_red_y_avisa_la_que_no_abre(): void
    {
        $propia = new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db);
        $doble = $this->reporte([], [$propia, new SeccionRed('17', 'Otra', fn (): Connection => $this->db), new SeccionRed('18', 'Cerrada', fn (): Connection => throw new RuntimeException('no abre'))]);

        $this->assertSame(2 * $this->reporte()->totales()['recaudo'], $doble->totales()['recaudo']);
        $this->assertSame(['18 - Cerrada'], $doble->sinLeer);
    }

    public function test_las_opciones_traen_las_fuentes_sin_sufijo(): void
    {
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1_01', 'nombre' => 'Con sufijo', 'version' => 2], ['codigo_fuente' => '1.4.0_01', 'nombre' => 'Solo con sufijo', 'version' => 2]]);

        $this->assertSame([
            'vigencias_gasto' => [['codigo' => '1', 'nombre' => 'Vigencia actual'], ['codigo' => '2', 'nombre' => 'Reservas']],
            'fuentes' => [['codigo' => '1.2.1', 'nombre' => 'ICLD'], ['codigo' => '1.3.2', 'nombre' => 'SGP'], ['codigo' => '1.4.0', 'nombre' => 'Solo con sufijo']],
        ], (new ReporteFuentesQuery($this->db, []))->opciones());
    }

    public function test_sin_nombre_ni_vigencia_se_dice(): void
    {
        $this->db->table('pptorecibocajappto')->insert(['idrecibo' => 1, 'cuenta' => '1.1.01', 'fuente' => '', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '', 'productoservicio' => '', 'valor' => 3, 'vigencia' => '2025', 'tipo' => '']);
        $filas = $this->reporte()->filas;
        $ultima = $filas[array_key_last($filas)];

        $this->assertInstanceOf(FilaFuente::class, $ultima);
        $this->assertSame(['', ReporteFuentesQuery::SIN_FUENTE, 'Sin vigencia registrada'], [$ultima->fuente, $ultima->nombre, $ultima->vigencia()]);
    }
}
