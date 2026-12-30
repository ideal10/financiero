<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Aprobacion;

use Modules\GestionHumana\Aprobacion\LiquidacionPorAprobar;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LiquidacionPorAprobarTest extends TestCase
{
    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('casos')]
    public function test_lo_que_impide_aprobar(array $cambios, string $fecha, ?string $impedimento): void
    {
        $this->assertSame($impedimento, $this->liquidacion($cambios)->impedimento($fecha));
    }

    /** @return iterable<string, array{array<string, mixed>, string, ?string}> */
    public static function casos(): iterable
    {
        yield 'todo igual, el mismo día del RP' => [[], '2026-04-10', null];
        yield 'antes del RP' => [[], '2026-04-09', 'La fecha no puede ser menor a la fecha del RP.'];
        yield 'el CDP vale menos' => [['totalCdp' => 900.0], '2026-04-10', 'El CDP 7 ($900) no es igual a la solicitud ($1.000).'];
        yield 'falta parte del RP' => [['totalRp' => 999.5], '2026-04-10', 'Los RP del CDP 7 ($999,50) no son iguales a la solicitud ($1.000).'];
        yield 'sin RP' => [['rps' => [], 'totalRp' => 0.0], '2026-04-10', 'La liquidación 5 no tiene RP.'];
    }

    public function test_los_nombres_que_lee_el_modelo(): void
    {
        $this->assertSame(
            ['nomina' => 5, 'descripcion' => 'ABRIL', 'mes' => 4, 'vigencia' => 2026, 'solicitud' => 3, 'cdp' => 7, 'detalle_rp' => [['rp' => 9, 'tercero' => '123']]],
            $this->liquidacion([])->toLegacyRow(),
        );
    }

    /** @param  array<string, mixed>  $cambios */
    private function liquidacion(array $cambios): LiquidacionPorAprobar
    {
        return new LiquidacionPorAprobar(...array_replace([
            'nomina' => 5, 'tipo' => LiquidacionPorAprobar::EMPLEADOS, 'descripcion' => 'ABRIL', 'mes' => 4, 'vigencia' => 2026, 'solicitud' => 3, 'cdp' => 7,
            'totalSolicitud' => 1000.0, 'totalCdp' => 1000.0, 'totalRp' => 1000.0, 'fechaRp' => '2026-04-10', 'rps' => [['rp' => 9, 'tercero' => '123']],
        ], $cambios));
    }
}
