<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\Reparto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RepartoTest extends TestCase
{
    /**
     * @param  list<float>  $weights
     * @param  list<float>  $expected
     */
    #[DataProvider('shares')]
    public function test_it_shares_a_value(float $value, array $weights, ?float $total, array $expected): void
    {
        $this->assertSame($expected, Reparto::of($value, $weights, $total));
    }

    /**
     * @return iterable<string, array{float, list<float>, float|null, list<float>}>
     */
    public static function shares(): iterable
    {
        yield 'una sola parte recibe todo, con centavos' => [100.55, [7.0], null, [100.55]];
        yield 'en pesos y sin perder ninguno' => [100.0, [1.0, 1.0, 1.0], null, [33.0, 34.0, 33.0]];
        yield 'los centavos van a la última con peso' => [10.01, [1.0, 1.0, 0.0], null, [5.0, 5.01, 0.0]];
        yield 'porcentajes que suman 100' => [305.0, [91.0, 9.0], 100.0, [278.0, 27.0]];
        yield 'porcentajes con decimales de redondeo' => [100.0, [33.33, 33.33, 33.34], 100.0, [33.0, 34.0, 33.0]];
        yield 'porcentajes que no llegan a 100 no se completan' => [200.0, [40.0, 10.0], 100.0, [80.0, 20.0]];
        yield 'nunca más que el valor' => [100.0, [70.0, 40.0], 100.0, [70.0, 30.0]];
        yield 'un peso negativo no cuenta' => [100.0, [-50.0, 50.0], null, [0.0, 100.0]];
        yield 'sin pesos no hay partes' => [100.0, [0.0, 0.0], null, [0.0, 0.0]];
        yield 'sin valor no hay partes' => [0.0, [1.0], null, [0.0]];
        yield 'nada entre nadie' => [100.0, [], null, []];
    }
}
