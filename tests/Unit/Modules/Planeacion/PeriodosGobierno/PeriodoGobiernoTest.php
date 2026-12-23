<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\PeriodosGobierno;

use Modules\Planeacion\PeriodosGobierno\InvalidPeriodoGobierno;
use Modules\Planeacion\PeriodosGobierno\PeriodoGobierno;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PeriodoGobiernoTest extends TestCase
{
    public function test_son_cuatro_anios_seguidos(): void
    {
        $periodo = PeriodoGobierno::fromInput(['vigencia_inicial' => '2028', 'vigencia_final' => 2031]);

        $this->assertSame(['vigencia_inicial' => 2028, 'vigencia_final' => 2031, 'estado' => 'S'], $periodo->toArray());
        $this->assertSame('2028 - 2031', $periodo->etiqueta());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidos(): iterable
    {
        yield 'sin años' => [[], 'vigencia_inicial'];
        yield 'no es un año' => [['vigencia_inicial' => '2024a', 'vigencia_final' => '2027'], 'vigencia_inicial'];
        yield 'antes del 2000' => [['vigencia_inicial' => '1999', 'vigencia_final' => '2002'], 'vigencia_inicial'];
        yield 'termina después del 2099' => [['vigencia_inicial' => '2097', 'vigencia_final' => '2100'], 'vigencia_inicial'];
        yield 'tres años' => [['vigencia_inicial' => '2024', 'vigencia_final' => '2026'], 'vigencia_final'];
        yield 'cinco años' => [['vigencia_inicial' => '2024', 'vigencia_final' => '2028'], 'vigencia_final'];
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    #[DataProvider('invalidos')]
    public function test_rechaza_los_anios_invalidos(array $entrada, string $campo): void
    {
        try {
            PeriodoGobierno::fromInput($entrada);
            $this->fail('Se esperaba un error.');
        } catch (InvalidPeriodoGobierno $error) {
            $this->assertSame($campo, $error->campo);
        }
    }
}
