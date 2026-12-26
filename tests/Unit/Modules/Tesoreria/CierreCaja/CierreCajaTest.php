<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CierreCaja;

use Modules\Tesoreria\CierreCaja\CierreCaja;
use Modules\Tesoreria\CierreCaja\InvalidCierreCaja;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CierreCajaTest extends TestCase
{
    public function test_it_reads_the_form(): void
    {
        $closing = CierreCaja::fromInput(['fecha' => '2026-12-26', 'billetes' => '1,200.50', 'monedas' => '', 'cheques' => '10', 'consignaciones' => '5', 'observacion' => " a\n b "], '2026-12-26');

        $this->assertSame([1210.5, 1215.5, 'a b'], [$closing->countedCash(), $closing->counted(), $closing->observation]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalid')]
    public function test_it_rejects(array $input, string $message): void
    {
        $this->expectException(InvalidCierreCaja::class);
        $this->expectExceptionMessage($message);

        CierreCaja::fromInput($input + ['fecha' => '2026-12-26'], '2026-12-26');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): array
    {
        return [
            'un día futuro' => [['fecha' => '2026-12-27'], CierreCaja::FUTURE_DATE],
            'una fecha que no existe' => [['fecha' => '2026-02-30'], CierreCaja::INVALID_DATE],
            'SQL en la fecha' => [['fecha' => "2026-12-26' OR '1'='1"], CierreCaja::INVALID_DATE],
            'una lista en la fecha' => [['fecha' => ['2026-12-26']], CierreCaja::INVALID_DATE],
            'un valor negativo' => [['billetes' => '-5'], CierreCaja::INVALID_VALUE],
            'un valor que no es número' => [['cheques' => '1e9'], CierreCaja::INVALID_VALUE],
            'una observación larga' => [['observacion' => str_repeat('a', 501)], '500'],
        ];
    }
}
