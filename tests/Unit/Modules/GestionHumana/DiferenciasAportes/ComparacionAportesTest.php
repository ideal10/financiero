<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\DiferenciasAportes;

use Modules\GestionHumana\DiferenciasAportes\Aporte;
use Modules\GestionHumana\DiferenciasAportes\ComparacionAportes;
use Modules\GestionHumana\DiferenciasAportes\Diferencia;
use PHPUnit\Framework\TestCase;

final class ComparacionAportesTest extends TestCase
{
    public function test_suma_los_renglones_de_cada_empleado_sin_los_de_total(): void
    {
        $sumas = ComparacionAportes::sumar([
            ['type' => 'det', 'documento' => '10', 'valor_arl' => '100', 'valor_fondo' => 5],
            ['type' => 'det', 'documento' => '10', 'valor_arl' => 50, 'valor_fondo' => 0],
            ['type' => 'total', 'documento' => '10', 'valor_arl' => 150, 'valor_fondo' => 5],
        ], [Aporte::Arl, Aporte::Fondo]);

        $this->assertSame(['d10' => ['valor_arl' => 150.0, 'valor_fondo' => 5.0]], $sumas);
    }

    public function test_solo_quedan_las_diferencias_por_nombre_y_en_el_orden_de_los_aportes(): void
    {
        $diferencias = ComparacionAportes::comparar(
            4,
            ['d2' => ['valor_fondo' => 0, 'valor_salud_empleado' => 1_000], 'd1' => ['valor_fondo' => 63_800, 'valor_arl' => 9_600], 'd3' => ['valor_arl' => 500]],
            ['d2' => ['valor_fondo' => 81_700, 'valor_salud_empleado' => 1_000], 'd1' => ['valor_fondo' => 0, 'valor_arl' => 19_100]],
            ['d1' => 'ZOILA', 'd2' => 'ANA', 'd3' => 'BETO'],
            false,
        );

        $this->assertSame([
            [4, '2', 'ANA', 'Fondo de solidaridad', 81_700.0],
            [4, '3', 'BETO', 'Riesgos laborales', -500.0],
            [4, '1', 'ZOILA', 'Fondo de solidaridad', -63_800.0],
            [4, '1', 'ZOILA', 'Riesgos laborales', 9_500.0],
        ], array_map(static fn (Diferencia $d): array => [$d->mes, $d->documento, $d->nombre, $d->aporte->titulo(), $d->valor()], $diferencias));
    }

    public function test_las_de_cien_pesos_o_menos_solo_salen_si_se_piden(): void
    {
        $comparar = static fn (bool $conRedondeo): int => count(ComparacionAportes::comparar(1, ['d1' => ['valor_arl' => 100, 'valor_fondo' => 101, 'valor_aporte_ccf' => 0.4]], [], [], $conRedondeo));

        $this->assertSame([1, 2], [$comparar(false), $comparar(true)]);
    }

    public function test_cada_aporte_es_del_empleado_o_de_la_entidad(): void
    {
        $this->assertSame([Aporte::SaludEmpleado, Aporte::PensionEmpleado, Aporte::Fondo], Aporte::deQuien(empleado: true));
        $this->assertCount(8, Aporte::deQuien(empleado: false));
        $this->assertCount(11, array_unique(array_map(static fn (Aporte $a): string => $a->columna(), Aporte::cases())));
    }
}
