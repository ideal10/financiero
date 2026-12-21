<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\InvalidEjecucionDependencia;
use PHPUnit\Framework\TestCase;

final class FiltrosDependenciaTest extends TestCase
{
    public function test_lee_las_fechas_y_las_listas_sin_repetidos_ni_vacios(): void
    {
        $filtros = FiltrosDependencia::desde([
            'fecha_inicial' => '01/02/2025', 'fecha_final' => '2025-12-31', 'medio_pago' => 'ssf',
            'dependencias' => ['16', '16', ''], 'tipos' => ['2.1', '2.3'], 'fuentes' => ['1.2.1'], 'clasificadores' => ['4'],
            'cuenta_inicial' => '2.1', 'cuenta_final' => '2.2',
        ]);

        $this->assertSame('2025-02-01', $filtros->fechaInicial);
        $this->assertSame('SSF', $filtros->medioPago);
        $this->assertSame(['16'], $filtros->dependencias);
        $this->assertSame(['2025'], $filtros->vigencias());
        $this->assertSame(['2025-01-01', '2025-01-31'], $filtros->anterior());
        $this->assertSame(['2.1'], $filtros->tiposFuncionamiento());
        $this->assertTrue($filtros->leeFuncionamiento());
        $this->assertTrue($filtros->leeInversion());
    }

    public function test_desde_el_primero_de_enero_no_hay_periodo_anterior(): void
    {
        $this->assertNull(FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2026-03-01'])->anterior());
        $this->assertSame(['2025', '2026'], FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2026-03-01'])->vigencias());
    }

    public function test_los_tipos_eligen_lo_que_se_lee(): void
    {
        $soloInversion = FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'tipos' => ['2.3']]);
        $soloFuncionamiento = FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'tipos' => ['2.1', '2.4']]);
        $todos = FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31']);

        $this->assertSame([false, true], [$soloInversion->leeFuncionamiento(), $soloInversion->leeInversion()]);
        $this->assertSame([true, false], [$soloFuncionamiento->leeFuncionamiento(), $soloFuncionamiento->leeInversion()]);
        $this->assertSame([true, true], [$todos->leeFuncionamiento(), $todos->leeInversion()]);
    }

    /**
     * La legacy comparaba prefijos: con uno de los dos vacío, todo pasa.
     */
    public function test_el_rango_de_rubros_compara_el_comienzo_con_cada_extremo(): void
    {
        $rango = FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'cuenta_inicial' => '2.1.1', 'cuenta_final' => '2.4']);
        $medio = FiltrosDependencia::desde(['fecha_inicial' => '2025-01-01', 'fecha_final' => '2025-12-31', 'cuenta_inicial' => '2.1.1']);

        $this->assertTrue($rango->enRango('2.1.1.01'));
        $this->assertTrue($rango->enRango('2.4.5'));
        $this->assertFalse($rango->enRango('2.2.1'));
        $this->assertTrue($medio->enRango('2.2.1'));
    }

    public function test_rechaza_fechas_y_valores_que_no_sirven(): void
    {
        try {
            FiltrosDependencia::desde(['fecha_inicial' => '2025-12-31', 'fecha_final' => '2025-01-01', 'medio_pago' => 'X', 'tipos' => ["2.1' OR 1=1"], 'cuenta_inicial' => 'a b']);
            $this->fail('Debió rechazar los filtros.');
        } catch (InvalidEjecucionDependencia $error) {
            $this->assertSame(['fecha_final', 'medio_pago', 'cuenta_inicial', 'tipos'], array_keys($error->errors));
        }
    }
}
