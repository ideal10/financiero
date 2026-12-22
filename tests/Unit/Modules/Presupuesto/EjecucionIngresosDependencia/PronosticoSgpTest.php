<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresosDependencia;

use DateTimeImmutable;
use Modules\Presupuesto\EjecucionIngresosDependencia\PronosticoSgp;
use PHPUnit\Framework\TestCase;

final class PronosticoSgpTest extends TestCase
{
    /**
     * @param  list<float>  $valores
     * @return list<array{mes: string, nombre: string, recaudo_sgp: float}>
     */
    private static function meses(array $valores): array
    {
        return array_map(static fn (int $i, float $valor): array => ['mes' => sprintf('2025-%02d', $i + 1), 'nombre' => 'Mes '.($i + 1), 'recaudo_sgp' => $valor], array_keys($valores), $valores);
    }

    public function test_proyecta_los_meses_que_faltan_con_el_cierre_de_trimestre(): void
    {
        // 100 por mes y 300 al cerrar el trimestre.
        $pronostico = PronosticoSgp::construir(self::meses([100, 100, 300, 100, 100, 300, 100, 100]), new DateTimeImmutable('2026-05-10'));

        $this->assertTrue($pronostico['disponible']);
        $this->assertSame(2025, $pronostico['anio']);
        $this->assertSame(['Septiembre', 'Octubre', 'Noviembre', 'Diciembre'], array_column($pronostico['proyectados'], 'nombre'));
        $this->assertEqualsWithDelta([300, 100, 100, 300], array_column($pronostico['proyectados'], 'valor'), 0.01);
        $this->assertEqualsWithDelta(1200, $pronostico['total_historico'], 0.01);
        $this->assertEqualsWithDelta(800, $pronostico['total_proyectado'], 0.01);
        $this->assertEqualsWithDelta(2000, $pronostico['total'], 0.01);
    }

    public function test_el_mes_en_curso_no_entrena_y_solo_falta_lo_no_recaudado(): void
    {
        $pronostico = PronosticoSgp::construir(self::meses([100, 100, 300, 100, 100, 300, 100, 40]), new DateTimeImmutable('2025-08-15'));

        $this->assertCount(7, $pronostico['historicos']);
        $agosto = $pronostico['proyectados'][0];
        $this->assertSame('Agosto', $agosto['nombre']);
        $this->assertEqualsWithDelta([100, 40, 60], [$agosto['valor'], $agosto['recaudado'], $agosto['pendiente']], 0.01);
        $this->assertEqualsWithDelta(1140, $pronostico['total_historico'], 0.01);
        $this->assertEqualsWithDelta(860, $pronostico['total_proyectado'], 0.01);
    }

    public function test_el_ultimo_dia_del_mes_ya_cuenta_como_completo(): void
    {
        $pronostico = PronosticoSgp::construir(self::meses([100, 100, 300, 100, 100, 300, 100, 100]), new DateTimeImmutable('2025-08-31'));

        $this->assertCount(8, $pronostico['historicos']);
        $this->assertSame('Septiembre', $pronostico['proyectados'][0]['nombre']);
    }

    public function test_pide_cuatro_meses_completos(): void
    {
        $pronostico = PronosticoSgp::construir(self::meses([100, 100, 300, 50]), new DateTimeImmutable('2025-04-10'));

        $this->assertFalse($pronostico['disponible']);
        $this->assertStringContainsString('cuatro meses', $pronostico['mensaje']);
        $this->assertSame(550.0, $pronostico['total_historico']);
        $this->assertFalse(PronosticoSgp::construir([], new DateTimeImmutable('2025-04-10'))['disponible']);
    }

    public function test_ninguna_proyeccion_es_negativa_y_a_diciembre_no_queda_nada(): void
    {
        $baja = PronosticoSgp::construir(self::meses([900, 600, 300, 100, 0, 0]), new DateTimeImmutable('2026-01-10'));
        $this->assertSame(0.0, min(array_column($baja['proyectados'], 'valor')));

        $anual = PronosticoSgp::construir(self::meses(array_fill(0, 12, 100.0)), new DateTimeImmutable('2026-01-10'));
        $this->assertTrue($anual['disponible']);
        $this->assertSame([], $anual['proyectados']);
        $this->assertSame(0.0, $anual['total_proyectado']);
    }
}
