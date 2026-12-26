<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Tesoreria\RecaudoTransferenciaSgr\InvalidRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevoRecaudoSgrTest extends TestCase
{
    public function test_it_reads_the_screens_fields_and_rows(): void
    {
        $collection = NuevoRecaudoSgr::fromInput($this->input());

        $this->assertSame('2026-03-10', $collection->date);
        $this->assertSame('D', $collection->destination);
        $this->assertSame([['source' => '1', 'value' => 600.0], ['source' => '2', 'value' => 400.5]], $collection->lines);
        $this->assertSame([['withholding' => '13', 'value' => 300.0]], $collection->discounts);
        $this->assertSame(1000.5, $collection->total());
        $this->assertSame(300.0, $collection->discountsTotal());
    }

    public function test_the_stored_concept_is_upper_cased_like_strtoupper(): void
    {
        $this->assertSame('DESCUENTOS MARZO ñ', NuevoRecaudoSgr::fromInput($this->input(['concepto' => 'Descuentos marzo ñ']))->storedConcept());
    }

    public function test_a_draft_may_be_incomplete_but_not_unreadable(): void
    {
        $draft = NuevoRecaudoSgr::draft(['fecha' => '2026-02-30', 'destino' => 'M']);
        $this->assertSame(['', '', 'M', [], [], 0.0], [$draft->date, $draft->bankAccount, $draft->destination, $draft->lines, $draft->discounts, $draft->total()]);

        $this->expectException(InvalidRecaudoSgr::class);
        NuevoRecaudoSgr::draft(['ingresos' => 'nope']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'no date' => [['fecha' => ''], NuevoRecaudoSgr::MISSING_DATA];
        yield 'impossible date' => [['fecha' => '2026-02-30'], NuevoRecaudoSgr::MISSING_DATA];
        yield 'no concept' => [['concepto' => ' '], NuevoRecaudoSgr::MISSING_DATA];
        yield 'no bank' => [['cuenta' => ''], NuevoRecaudoSgr::MISSING_DATA];
        yield 'no contributor' => [['tercero' => ''], NuevoRecaudoSgr::MISSING_DATA];
        yield 'no destination' => [['destino' => ''], NuevoRecaudoSgr::MISSING_DATA];
        yield 'unknown destination' => [['destino' => 'X'], NuevoRecaudoSgr::MISSING_DATA];
        yield 'long concept' => [['concepto' => str_repeat('a', 201)], NuevoRecaudoSgr::CONCEPT_TOO_LONG];
        yield 'no lines' => [['ingresos' => '[]'], NuevoRecaudoSgr::NO_LINES];
        yield 'broken lines' => [['ingresos' => 'nope'], NuevoRecaudoSgr::MISSING_DATA];
        yield 'zero line' => [['ingresos' => json_encode([['fuente' => '1', 'valor' => '0']])], NuevoRecaudoSgr::INVALID_VALUE];
        yield 'zero discount' => [['retenciones' => json_encode([['retencion' => '13', 'valor' => '0']])], NuevoRecaudoSgr::INVALID_VALUE];
        yield 'municipal without discounts' => [['destino' => 'M', 'retenciones' => '[]'], NuevoRecaudoSgr::NO_DISCOUNTS];
        yield 'municipal totals differ' => [['destino' => 'M'], NuevoRecaudoSgr::TOTALS_DIFFER];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('invalidInputs')]
    public function test_invalid_input_is_refused(array $input, string $message): void
    {
        $this->expectException(InvalidRecaudoSgr::class);
        $this->expectExceptionMessage($message);

        NuevoRecaudoSgr::fromInput($this->input($input));
    }

    public function test_municipal_totals_are_compared_without_decimals_like_parse_int(): void
    {
        $collection = NuevoRecaudoSgr::fromInput($this->input([
            'destino' => 'M',
            'retenciones' => json_encode([['retencion' => '13', 'valor' => '1000.9']]),
        ]));

        $this->assertSame(1000.5, $collection->total());
        $this->assertSame(1000.9, $collection->discountsTotal());
    }

    public function test_other_destinations_do_not_need_discounts_or_matching_totals(): void
    {
        $this->assertSame([], NuevoRecaudoSgr::fromInput($this->input(['destino' => 'N', 'retenciones' => '[]']))->discounts);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function input(array $input = []): array
    {
        return [
            'fecha' => '2026-03-10',
            'concepto' => 'Descuentos marzo',
            'destino' => 'D',
            'cuenta' => '111005',
            'centro_costo' => '01',
            'tercero' => '892',
            'ingresos' => json_encode([['fuente' => '1', 'valor' => '600'], ['fuente' => '2', 'valor' => '400.50']]),
            'retenciones' => json_encode([['retencion' => '13', 'valor' => '300']]),
            ...$input,
        ];
    }
}
