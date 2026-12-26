<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReversionLiquidacion;

use Modules\Tesoreria\ReversionLiquidacion\InvalidReversion;
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevaReversionTest extends TestCase
{
    public function test_it_reads_the_form_and_keeps_the_concept_as_typed(): void
    {
        $reversal = NuevaReversion::fromInput(['liquidacion' => ' 12 ', 'fecha' => '2026-03-10', 'concepto' => ' Por cambio de código ']);

        $this->assertSame([12, '2026-03-10', 'Por cambio de código'], [$reversal->liquidation, $reversal->date, $reversal->concept]);
    }

    public function test_the_draft_does_not_need_the_concept(): void
    {
        $draft = NuevaReversion::draft(['liquidacion' => '12', 'fecha' => '2026-03-10']);

        $this->assertSame([12, '2026-03-10', ''], [$draft->liquidation, $draft->date, $draft->concept]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidForms(): array
    {
        $form = ['liquidacion' => '12', 'fecha' => '2026-03-10', 'concepto' => 'X'];

        return [
            'no date' => [[...$form, 'fecha' => ''], NuevaReversion::MISSING_DATE],
            'impossible date' => [[...$form, 'fecha' => '2026-02-30'], NuevaReversion::MISSING_DATE],
            'no liquidation' => [[...$form, 'liquidacion' => ''], NuevaReversion::MISSING_LIQUIDATION],
            'liquidation zero' => [[...$form, 'liquidacion' => '0'], NuevaReversion::MISSING_LIQUIDATION],
            'liquidation not a number' => [[...$form, 'liquidacion' => '12a'], NuevaReversion::MISSING_LIQUIDATION],
            'blank concept' => [[...$form, 'concepto' => '  '], NuevaReversion::MISSING_CONCEPT],
            'concept too long' => [[...$form, 'concepto' => str_repeat('á', 501)], NuevaReversion::LONG_CONCEPT],
            'concept not text' => [[...$form, 'concepto' => ['x']], NuevaReversion::MISSING_CONCEPT],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidForms')]
    public function test_an_incomplete_form_is_refused(array $input, string $message): void
    {
        $this->expectException(InvalidReversion::class);
        $this->expectExceptionMessage($message);

        NuevaReversion::fromInput($input);
    }
}
