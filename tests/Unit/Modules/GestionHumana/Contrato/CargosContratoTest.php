<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\CargosContrato;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CargosContratoTest extends TestCase
{
    /**
     * @param  list<object>  $filas
     * @param  list<array{int, string, string}>  $esperados
     */
    #[DataProvider('historiales')]
    public function test_reparte_los_dias_por_el_cargo_con_el_que_se_paga(array $filas, array $esperados): void
    {
        $this->assertSame($esperados, array_map(array_values(...), (new CargosContrato($filas))->tramos('2026-06-01', '2026-06-30')));
    }

    /** @return iterable<string, array{list<object>, list<array{int, string, string}>}> */
    public static function historiales(): iterable
    {
        $ingreso = self::fila(10, 'ingreso', '2024-01-02', '2026-06-15');
        yield 'uno solo' => [[self::fila(10, 'ingreso', '2024-01-02')], [[10, '2026-06-01', '2026-06-30']]];
        yield 'ascenso' => [[$ingreso, self::fila(20, 'ascenso', '2026-06-16')], [[10, '2026-06-01', '2026-06-15'], [20, '2026-06-16', '2026-06-30']]];
        yield 'encargo con la diferencia' => [[$ingreso, self::fila(20, 'encargo', '2026-06-16', null, 'S')], [[10, '2026-06-01', '2026-06-15'], [20, '2026-06-16', '2026-06-30']]];
        yield 'encargo sin la diferencia' => [[$ingreso, self::fila(20, 'encargo', '2026-06-16', null, 'N')], [[10, '2026-06-01', '2026-06-30']]];
        yield 'encargo que termina' => [
            [$ingreso, self::fila(20, 'encargo', '2026-06-16', '2026-06-20', 'S'), self::fila(10, 'fin_encargo', '2026-06-21')],
            [[10, '2026-06-01', '2026-06-15'], [20, '2026-06-16', '2026-06-20'], [10, '2026-06-21', '2026-06-30']],
        ];
        yield 'cambio desde el primer día' => [[self::fila(10, 'ingreso', '2024-01-02', '2026-05-31'), self::fila(20, 'ascenso', '2026-06-01')], [[20, '2026-06-01', '2026-06-30']]];
        yield 'cambio que viene después' => [[self::fila(10, 'ingreso', '2024-01-02', '2026-07-31'), self::fila(20, 'ascenso', '2026-08-01')], [[10, '2026-06-01', '2026-06-30']]];
    }

    public function test_dice_si_un_encargo_no_tiene_respuesta(): void
    {
        $sinRespuesta = new CargosContrato([self::fila(10, 'ingreso', '2024-01-02'), self::fila(20, 'encargo', '2026-06-16', '2026-07-10')]);

        $this->assertSame(20, $sinRespuesta->pagado('2026-06-30'));
        $this->assertTrue($sinRespuesta->tieneEncargoSinRespuesta('2026-07-01', '2026-07-31'));
        $this->assertFalse($sinRespuesta->tieneEncargoSinRespuesta('2026-08-01', '2026-08-31'));
        $this->assertFalse((new CargosContrato([self::fila(20, 'encargo', '2026-06-16', null, 'N')]))->tieneEncargoSinRespuesta('2026-07-01', '2026-07-31'));
    }

    public function test_sin_dias_no_hay_tramos(): void
    {
        $this->assertSame([], (new CargosContrato([self::fila(10, 'ingreso', '2026-07-01')]))->tramos('2026-07-01', '2026-06-30'));
    }

    private static function fila(int $cargo, string $motivo, string $desde, ?string $hasta = null, ?string $diferencia = null): object
    {
        return (object) ['cargo_id' => $cargo, 'motivo' => $motivo, 'desde' => $desde, 'hasta' => $hasta, 'paga_diferencia' => $diferencia];
    }
}
