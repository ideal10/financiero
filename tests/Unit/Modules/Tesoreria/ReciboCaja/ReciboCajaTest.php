<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\ReciboCaja;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReciboCajaTest extends TestCase
{
    public function test_it_reads_the_screen_fields(): void
    {
        $receipt = ReciboCaja::fromInput($this->input());

        $this->assertSame(TipoRecibo::IndustryAndCommerce, $receipt->type);
        $this->assertSame('31', $receipt->settlement);
        $this->assertSame('2026-03-10', $receipt->date);
        $this->assertSame('2026', $receipt->fiscalYear);
        $this->assertSame('120', $receipt->screenNumber);
        $this->assertSame(ReciboCaja::BANK, $receipt->mode);
        $this->assertSame('123-45 ', $receipt->bankAccountNumber);
        $this->assertSame('Pago ICA ', $receipt->concept);
        $this->assertSame('Nota', $receipt->note);
    }

    public function test_the_concept_and_the_account_keep_their_spaces_as_the_legacy_screen_saved_them(): void
    {
        $receipt = ReciboCaja::fromInput($this->input(['concepto' => ' Pago ', 'cuenta' => ' 9 ']));

        $this->assertSame(' Pago ', $receipt->concept);
        $this->assertSame(' 9 ', $receipt->bankAccountNumber);
    }

    public function test_a_cash_receipt_has_no_bank_account_and_takes_the_cash_box_chosen(): void
    {
        $receipt = ReciboCaja::fromInput($this->input(['modo' => 'caja', 'cash_box' => ' 3 ']));

        $this->assertSame('', $receipt->bankAccountNumber);
        $this->assertSame(3, $receipt->cashBox);
    }

    public function test_a_bank_receipt_has_no_cash_box(): void
    {
        $this->assertNull(ReciboCaja::fromInput($this->input(['cash_box' => '3']))->cashBox);
    }

    /**
     * @param  array<string, string>  $change
     */
    #[DataProvider('missingFields')]
    public function test_it_refuses_what_the_screen_refused(array $change): void
    {
        $this->expectException(InvalidReciboCaja::class);
        $this->expectExceptionMessage('Faltan datos para completar el registro');

        ReciboCaja::fromInput($this->input($change));
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function missingFields(): array
    {
        return [
            'no type' => [['tipo' => '']],
            'unknown type' => [['tipo' => '9']],
            'no date' => [['fecha' => '']],
            'bad date' => [['fecha' => '2026-02-30']],
            'no mode' => [['modo' => '']],
            'bank without account' => [['cuenta' => '  ']],
            'cash without box' => [['modo' => 'caja', 'cash_box' => '']],
            'cash with a box that is not an id' => [['modo' => 'caja', 'cash_box' => '0']],
        ];
    }

    public function test_it_refuses_a_fiscal_year_that_is_not_a_year(): void
    {
        $this->expectExceptionMessage('La vigencia no es válida.');

        ReciboCaja::fromInput($this->input(['vigencia' => '26']));
    }

    /**
     * @param  array<string, string>  $change
     * @return array<string, string>
     */
    private function input(array $change = []): array
    {
        return [
            'tipo' => '2',
            'liquidacion' => ' 31 ',
            'fecha' => '2026-03-10',
            'vigencia' => '2026',
            'numero' => '120',
            'modo' => 'banco',
            'cuenta' => '123-45 ',
            'concepto' => 'Pago ICA ',
            'nota' => 'Nota',
            ...$change,
        ];
    }

    public function test_a_draft_may_lack_where_the_money_went_but_not_the_type_the_date_or_the_year(): void
    {
        $input = ['tipo' => '3', 'liquidacion' => ' 40 ', 'fecha' => '2026-03-10', 'vigencia' => '2026', 'modo' => 'banco', 'cuenta' => ''];

        $draft = ReciboCaja::draft($input);
        $this->assertSame(['40', '', ''], [$draft->settlement, $draft->mode, $draft->bankAccountNumber]);
        $this->assertSame('banco', ReciboCaja::draft(['cuenta' => '123-45'] + $input)->mode);
        $this->assertSame(2, ReciboCaja::draft(['modo' => 'caja', 'cash_box' => '2'] + $input)->cashBox);

        $this->expectExceptionMessage('Elija el tipo de recaudo, la fecha y la vigencia.');
        ReciboCaja::draft(['vigencia' => ''] + $input);
    }
}
