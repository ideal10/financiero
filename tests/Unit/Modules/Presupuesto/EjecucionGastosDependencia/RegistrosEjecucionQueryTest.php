<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistroEjecucion;
use Modules\Presupuesto\EjecucionGastosDependencia\RegistrosEjecucionQuery;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las vistas `vw_ejecucion_gastos` y `vw_ejecucion_ingresos` se imitan con tablas.
 */
final class RegistrosEjecucionQueryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        foreach ([
            "CREATE TABLE vw_ejecucion_gastos (movimiento VARCHAR(30), fecha DATE NULL, vigencia VARCHAR(4), cuenta VARCHAR(45), bpim VARCHAR(50), indicador VARCHAR(20),
                fuente VARCHAR(45), seccion_presupuestal VARCHAR(5), vigencia_gasto VARCHAR(5), medio_pago VARCHAR(3), area VARCHAR(10), meta VARCHAR(50), valor DOUBLE)",
            'CREATE TABLE vw_ejecucion_ingresos (tipo_movimiento VARCHAR(9), fecha_movimiento DATE, vigencia VARCHAR(4), fuente TEXT, valor DOUBLE)',
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE cuentasgastosccpetseleccionadas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), nombre VARCHAR(200))',
        ] as $sql) {
            $this->db->statement($sql);
        }
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD', 'version' => '1']]);
        $this->db->table('cuentasgastosccpetseleccionadas')->insert([['codigo' => '2.1.1.01', 'nombre' => 'Sueldo']]);
        $g = fn (string $movimiento, ?string $fecha, string $vigencia, float $valor, array $mas = []): array => $mas + [
            'movimiento' => $movimiento, 'fecha' => $fecha, 'vigencia' => $vigencia, 'cuenta' => '2.1.1.01', 'bpim' => '', 'indicador' => '', 'fuente' => '1.2.1 ',
            'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'area' => null, 'meta' => '', 'valor' => $valor,
        ];
        $this->db->table('vw_ejecucion_gastos')->insert([
            $g('INICIAL', '2025-01-01', '2025', 1000),
            $g('INICIAL', '2025-01-01', '2025', 500, ['area' => '7']),
            $g('INICIAL', '2024-01-01', '2024', 999),
            $g('ADICION', '2025-03-01', '2025', 100),
            $g('ADICION', '2025-06-01', '2025', 999),
            $g('COMPROMISO', '2025-03-01', '2025', 300, ['cuenta' => '', 'bpim' => 'B1', 'indicador' => '459903100']),
            $g('EGRESO', '2025-03-10', '2024', 999),
            $g('EGRESO', '2025-03-10', '2025', 80),
            $g('OBLIGACION', '2025-03-10', '2024', 90),
            $g('OBLIGACION', '2025-03-10', '2025', 10, ['cuenta' => '2.4.1', 'seccion_presupuestal' => '21', 'medio_pago' => 'SSF']),
        ]);
        $i = fn (string $tipo, string $fecha, string $vigencia, ?string $fuente, float $valor): array => ['tipo_movimiento' => $tipo, 'fecha_movimiento' => $fecha, 'vigencia' => $vigencia, 'fuente' => $fuente, 'valor' => $valor];
        $this->db->table('vw_ejecucion_ingresos')->insert([
            $i('RECAUDO', '2025-02-01', '2025', ' 1.2.1', 100),
            $i('RECAUDO', '2025-02-20', '2025', '1.2.1', 50),
            $i('RECAUDO', '2025-03-01', '2025', '1.3.2', 70),
            $i('RECAUDO', '2025-03-01', '2024', '1.2.1', 999),
            $i('RECAUDO', '2025-03-01', '2025', '', 999),
            $i('RECAUDO', '2025-03-01', '2025', null, 999),
            $i('RECONOCIM', '2025-03-01', '2025', '1.2.1', 999),
            $i('RECAUDO', '2025-07-01', '2025', '1.2.1', 999),
        ]);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{registros: list<RegistroEjecucion>, recaudos: list<array{mes: string, fuente: string, recaudo: float}>, sin_leer: list<string>}
     */
    private function leer(array $filtros = []): array
    {
        return (new RegistrosEjecucionQuery($this->db, [new SeccionRed('16', 'Alcaldía', fn (): Connection => $this->db)]))
            ->leer(FiltrosDependencia::desde($filtros + ['fecha_inicial' => '2025-02-01', 'fecha_final' => '2025-05-31']));
    }

    /**
     * @param  list<RegistroEjecucion>  $registros
     * @return list<string>
     */
    private static function resumen(array $registros): array
    {
        return array_map(fn (RegistroEjecucion $r): string => "{$r->movimiento} {$r->fecha} {$r->vigencia} {$r->cuenta}{$r->bpim} {$r->valor}", $registros);
    }

    /**
     * El inicial de la vigencia aunque sea antes de la fecha inicial; los egresos solo de la vigencia; las obligaciones de cualquiera.
     */
    public function test_lee_los_movimientos_como_la_legacy(): void
    {
        $leido = $this->leer();

        $this->assertSame([
            'INICIAL 2025-01-01 2025 2.1.1.01 1500',
            'ADICION 2025-03-01 2025 2.1.1.01 100',
            'COMPROMISO 2025-03-01 2025 B1 300',
            'EGRESO 2025-03-10 2025 2.1.1.01 80',
            'OBLIGACION 2025-03-10 2024 2.1.1.01 90',
            'OBLIGACION 2025-03-10 2025 2.4.1 10',
        ], self::resumen($leido['registros']));
        $this->assertSame('1.2.1', $leido['registros'][0]->fuente);
        $this->assertSame('ICLD', $leido['registros'][0]->nombreFuente);
        $this->assertSame('Sueldo', $leido['registros'][0]->nombreCuenta);
    }

    public function test_el_recaudo_por_mes_y_fuente_de_la_vigencia_final(): void
    {
        $this->assertSame([
            ['mes' => '2025-02', 'fuente' => '1.2.1', 'recaudo' => 150.0],
            ['mes' => '2025-03', 'fuente' => '1.3.2', 'recaudo' => 70.0],
        ], $this->leer()['recaudos']);
    }

    public function test_los_filtros(): void
    {
        $this->assertSame(['OBLIGACION 2025-03-10 2025 2.4.1 10'], self::resumen($this->leer(['dependencias' => ['21']])['registros']));
        $this->assertSame(['OBLIGACION 2025-03-10 2025 2.4.1 10'], self::resumen($this->leer(['medio_pago' => 'SSF'])['registros']));
        $this->assertSame([], $this->leer(['fuentes' => ['1.3.2']])['registros']);
        $this->assertSame([], $this->leer(['vigencias_gasto' => ['2']])['registros']);
    }

    public function test_los_tipos_eligen_funcionamiento_o_inversion(): void
    {
        $this->assertSame(['COMPROMISO 2025-03-01 2025 B1 300'], self::resumen($this->leer(['tipos' => ['2.3']])['registros']));
        $this->assertSame(['COMPROMISO 2025-03-01 2025 B1 300', 'OBLIGACION 2025-03-10 2025 2.4.1 10'], self::resumen($this->leer(['tipos' => ['2.3', '2.4']])['registros']));
        $this->assertCount(4, $this->leer(['tipos' => ['2.1']])['registros']);
    }

    public function test_los_niveles_del_programatico_filtran_la_inversion_y_dejan_el_funcionamiento(): void
    {
        $this->db->table('vw_ejecucion_gastos')->insert([
            'movimiento' => 'COMPROMISO', 'fecha' => '2025-04-01', 'vigencia' => '2025', 'cuenta' => '', 'bpim' => 'B2', 'indicador' => '120201700', 'fuente' => '1.2.1',
            'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'area' => null, 'meta' => 'M7', 'valor' => 50,
        ]);
        $funcionamiento = 5;

        foreach ([
            'sectores' => ['45'], 'programas' => ['4599'], 'productos' => ['4599031'], 'indicadores' => ['459903100'],
        ] as $filtro => $codigos) {
            $registros = $this->leer([$filtro => $codigos])['registros'];
            $this->assertCount($funcionamiento + 1, $registros, $filtro);
            $this->assertContains('COMPROMISO 2025-03-01 2025 B1 300', self::resumen($registros), $filtro);
        }
        $this->assertSame(['COMPROMISO 2025-04-01 2025 B2 50'], self::resumen($this->leer(['metas' => ['M7'], 'tipos' => ['2.3']])['registros']));
    }

    public function test_una_base_que_no_abre_queda_sin_leer(): void
    {
        $leido = (new RegistrosEjecucionQuery($this->db, [new SeccionRed('20', 'Hospital', fn (): Connection => throw new RuntimeException('sin base'))]))
            ->leer(FiltrosDependencia::desde(['fecha_inicial' => '2025-02-01', 'fecha_final' => '2025-05-31']));

        $this->assertSame(['20 - Hospital'], $leido['sin_leer']);
        $this->assertSame([], $leido['registros']);
    }
}
