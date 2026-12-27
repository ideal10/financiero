<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ReportePac;

use Modules\Presupuesto\ReportePac\FiltrosReportePac;
use Modules\Presupuesto\ReportePac\ReportePac;
use Modules\Presupuesto\ReportePac\ReportePacQuery;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosDatabase;

/**
 * Lo que lee el reporte PAC. Los recaudos son los de EjecucionIngresosDatabase
 * (2025). Los pagos, de aquí:
 *
 * - egreso 1 (mayo de 2025), de la orden 1: 200 de ICLD y 30 de ICLD de la
 *   vigencia del gasto 2;
 * - egresos 10 (reversado, con su 401) y 11 (anulado), de la orden 1;
 * - egreso 12 (junio de 2025), de la orden 2, de la vigencia 2024: 70;
 * - egreso 13 (enero de 2026), de la orden 3, de 2026: 15 de ICLD;
 * - egreso de nómina 1 (junio de 2025): 100 de ICLD en 2.1, 40 de SGP en la
 *   inversión con BPIN y 6 sin BPIN, 5 sin fuente, 9 de tipo SE y 8 sin
 *   cuenta; el 2 está anulado y el 3 (700) es de la vigencia 2024.
 */
final class ReportePacQueryTest extends TestCase
{
    use EjecucionIngresosDatabase;

    protected function setUp(): void
    {
        $this->ejecucionDatabase();
        foreach ([
            'ALTER TABLE tesoegresos ADD id_orden INT',
            'CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, vigencia VARCHAR(4), fuente VARCHAR(45), codigo_vigenciag VARCHAR(5), valor DOUBLE)',
            'CREATE TABLE tesoegresos_det (id_egreso INT, id_orden_det INT, valor_bruto DECIMAL(20,2))',
            'CREATE TABLE tesoegresosnomina (id_egreso INT, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE tesoegresosnomina_det (id_egreso INT, tipo VARCHAR(5), cuentap VARCHAR(45), bpin VARCHAR(45) NULL, fuente VARCHAR(45) NULL, vigencia_gasto VARCHAR(5), valordevengado DOUBLE)',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('tesoegresos')->where('id_egreso', 1)->update(['id_orden' => 1]);
        $egreso = fn (int $numero, int $orden, string $fecha, string $estado = 'S', string $tipo = '201'): array => ['id_egreso' => $numero, 'id_orden' => $orden, 'fecha' => $fecha, 'estado' => $estado, 'tipo_mov' => $tipo];
        $this->db->table('tesoegresos')->insert([
            $egreso(10, 1, '2025-05-02', 'R'), $egreso(10, 1, '2025-05-03', 'R', '401'), $egreso(11, 1, '2025-05-04', 'N'),
            $egreso(12, 2, '2025-06-01'), $egreso(13, 3, '2026-01-10'),
        ]);
        $orden = fn (int $orden, string $vigencia, float $valor, string $vigenciaGasto = '1'): array => ['id_orden' => $orden, 'vigencia' => $vigencia, 'fuente' => '1.2.1', 'codigo_vigenciag' => $vigenciaGasto, 'valor' => $valor];
        $this->db->table('tesoordenpago_det')->insert([$orden(1, '2025', 200), $orden(1, '2025', 30, '2'), $orden(2, '2024', 70), $orden(3, '2026', 15)]);
        $this->db->table('tesoegresosnomina')->insert([
            ['id_egreso' => 1, 'vigencia' => '2025', 'fecha' => '2025-06-15', 'estado' => 'S'], ['id_egreso' => 2, 'vigencia' => '2025', 'fecha' => '2025-06-16', 'estado' => 'N'],
            ['id_egreso' => 3, 'vigencia' => '2024', 'fecha' => '2025-01-16', 'estado' => 'S'],
        ]);
        $nomina = fn (string $cuenta, ?string $fuente, float $valor, array $mas = []): array => $mas + ['id_egreso' => 1, 'tipo' => '01', 'cuentap' => $cuenta, 'bpin' => '', 'fuente' => $fuente, 'vigencia_gasto' => '1', 'valordevengado' => $valor];
        $this->db->table('tesoegresosnomina_det')->insert([
            $nomina('2.1.1.01', '1.2.1', 100), $nomina('2.3.2.02', '1.3.2', 40, ['bpin' => 'B1']), $nomina('2.3.2.02', '1.3.2', 6),
            $nomina('2.1.1.01', null, 5), $nomina('2.1.1.01', '1.2.1', 9, ['tipo' => 'SE']), $nomina('', '1.2.1', 8), $nomina('2.1.1.01', '1.2.1', 900, ['id_egreso' => 2]),
            $nomina('2.1.1.01', '1.2.1', 700, ['id_egreso' => 3]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function reporte(array $filtros = []): ReportePac
    {
        return (new ReportePacQuery($this->db))->reporte(FiltrosReportePac::desde($filtros + ['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']));
    }

    /**
     * @return array<string, array<string, float>>
     */
    private static function por(ReportePac $reporte, string $lado): array
    {
        return array_filter(array_column(array_map(fn ($fila): array => ['fuente' => $fila->fuente, 'valores' => $fila->{$lado}], $reporte->filas), 'valores', 'fuente'));
    }

    public function test_los_recaudos_por_fuente_y_mes_son_los_de_la_ejecucion_de_ingresos(): void
    {
        $this->assertSame([
            '1.2.1' => ['2025-02' => 400.0, '2025-03' => 35.0, '2025-04' => 25.0, '2025-05' => 45.0, '2025-08' => 210.0],
            '1.3.2' => ['2025-03' => 650.0, '2025-08' => 5.0],
        ], self::por($this->reporte(), 'recaudos'));
        $this->assertSame(1370.0, $this->reporte()->resumen()['recaudos'], 'El total de EjecucionIngresosQueryTest.');
    }

    public function test_los_pagos_por_fuente_y_mes_sin_los_anulados_reversados_ni_descuentos(): void
    {
        $pagos = self::por($this->reporte(), 'pagos');

        $this->assertSame(['2025-05' => 230.0, '2025-06' => 100.0], $pagos['1.2.1'], 'La orden (70) y la nómina (700) de 2024 y la nómina sin cuenta (8) no entran.');
        $this->assertSame(['2025-06' => 46.0], $pagos['1.3.2'], 'La nómina de inversión entra con BPIN y sin él.');
    }

    public function test_lo_que_no_tiene_fuente_sale_al_final_en_su_fila_salvo_si_se_eligen_fuentes(): void
    {
        $filas = $this->reporte()->filas;

        $this->assertSame(['1.2.1', '1.3.2', ''], array_column($filas, 'fuente'));
        $this->assertSame(['ICLD', 'SGP', ReportePacQuery::SIN_FUENTE], array_column($filas, 'nombre'));
        $this->assertSame(['2025-06' => 5.0], $filas[2]->pagos);
        $this->assertSame(['1.3.2'], array_column($this->reporte(['fuentes' => ['1.3.2']])->filas, 'fuente'));
    }

    public function test_filtra_por_la_vigencia_del_gasto(): void
    {
        $reporte = $this->reporte(['vigencia_gasto' => '2']);

        $this->assertSame(['recaudos' => 35.0, 'pagos' => 30.0, 'diferencias' => 5.0], $reporte->resumen());
        $this->assertSame('2 Reservas', $reporte->descripcion()['vigencia']);
    }

    public function test_admite_varias_vigencias_del_gasto(): void
    {
        $una = $this->reporte(['vigencia_gasto' => ['1']])->resumen();
        $varias = $this->reporte(['vigencia_gasto' => ['1', '2']]);

        $this->assertSame($una['recaudos'] + 35.0, $varias->resumen()['recaudos']);
        $this->assertSame($una['pagos'] + 30.0, $varias->resumen()['pagos']);
        $this->assertSame('1 Vigencia actual, 2 Reservas', $varias->descripcion()['vigencia']);
    }

    public function test_respeta_los_dias_del_rango(): void
    {
        $this->assertSame(0.0, $this->reporte(['fecha_inicial' => '2025-02-11', 'fecha_final' => '2025-02-28'])->resumen()['recaudos']);
        $this->assertSame(400.0, $this->reporte(['fecha_inicial' => '2025-02-10', 'fecha_final' => '2025-02-10'])->resumen()['recaudos']);
    }

    public function test_un_rango_de_varios_anios_suma_lo_mismo_que_cada_anio(): void
    {
        $reporte = $this->reporte(['fecha_final' => '2026-12-31']);

        $this->assertSame(['2025-05' => 230.0, '2025-06' => 100.0, '2026-01' => 15.0], self::por($reporte, 'pagos')['1.2.1'], 'La orden de 2024 sigue por fuera.');
        $this->assertSame(1458.0, $reporte->resumen()['recaudos'], 'Los 1.370 de 2025 y los 88 de 2026.');
        $this->assertSame('Enero 2026', $reporte->nombreMes('2026-01'));
    }

    public function test_una_fuente_no_trae_a_la_que_empieza_por_su_codigo(): void
    {
        $this->db->table('ccpet_fuentes_cuipo')->insert(['codigo_fuente' => '1.2.1_01', 'nombre' => 'ICLD sufijo', 'version' => 1]);
        $this->db->table('tesoordenpago_det')->insert(['id_orden' => 1, 'vigencia' => '2025', 'fuente' => '1.2.1_01', 'codigo_vigenciag' => '1', 'valor' => 3]);

        $this->assertSame(330.0, $this->reporte(['fuentes' => ['1.2.1']])->resumen()['pagos']);
        $this->assertSame(['2025-05' => 3.0], self::por($this->reporte(), 'pagos')['1.2.1_01']);
    }

    public function test_las_listas_de_los_filtros(): void
    {
        $this->assertSame([
            'vigencias_gasto' => [['codigo' => '1', 'nombre' => 'Vigencia actual'], ['codigo' => '2', 'nombre' => 'Reservas']],
            'fuentes' => [['codigo' => '1.2.1', 'nombre' => 'ICLD'], ['codigo' => '1.3.2', 'nombre' => 'SGP']],
        ], (new ReportePacQuery($this->db))->opciones());
    }

    public function test_un_pago_parcial_suma_solo_lo_que_pago(): void
    {
        $linea = $this->db->table('tesoordenpago_det')->where('id_orden', 1)->where('valor', 200)->value('id_det');
        $this->db->table('tesoegresos_det')->insert(['id_egreso' => 1, 'id_orden_det' => $linea, 'valor_bruto' => 80]);

        $this->assertSame(['2025-05' => 110.0, '2025-06' => 100.0], self::por($this->reporte(), 'pagos')['1.2.1'], 'El otro rubro no tiene detalle en este egreso de prueba y suma sus 30.');
    }
}
