<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\Recaudo;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidRecaudo;
use PHPUnit\Framework\TestCase;

final class RecaudoTest extends TestCase
{
    private const array INCOMES = [['code' => '99', 'name' => 'Aportes'], ['code' => '98', 'name' => 'El de antes']];

    private const array BANK = ['holder' => '800', 'account' => '111005', 'number' => '123-45'];

    public function test_it_reads_what_the_screen_posts(): void
    {
        $collection = Recaudo::fromInput($this->input(), self::INCOMES, self::BANK);

        $this->assertSame('2026-03-10', $collection->date);
        $this->assertSame(['111005', '123-45', '800', 'aportes marzo ', '900', '01'], [$collection->bankAccount, $collection->bankAccountNumber, $collection->bankHolder, $collection->concept, $collection->thirdParty, $collection->costCenter]);
        // El nombre lo pone el servidor.
        $this->assertSame([['99', 'Aportes', '1000'], ['98', 'El de antes', '500.5']], array_map(fn ($line): array => [$line->incomeCode, $line->incomeName, $line->value], $collection->lines));
    }

    public function test_the_concept_is_kept_as_typed_in_one_line(): void
    {
        $this->assertSame('  aportes  ', Recaudo::fromInput([...$this->input(), 'concepto' => '  aportes  '], self::INCOMES, self::BANK)->concept);
        $this->assertSame('uno dos à la', Recaudo::fromInput([...$this->input(), 'concepto' => "uno \r\n dos à\nla"], self::INCOMES, self::BANK)->concept);
    }

    public function test_a_concept_that_does_not_fit_is_refused(): void
    {
        $this->assertSame(200, mb_strlen(Recaudo::fromInput([...$this->input(), 'concepto' => str_repeat('ñ', 200)], self::INCOMES, self::BANK)->concept));

        $this->assertRefused(['concepto' => str_repeat('a', 201)], 'El concepto no puede pasar de 200 caracteres.');
    }

    public function test_the_total_adds_the_values_as_typed(): void
    {
        $total = fn (string $lines): int|float => Recaudo::fromInput([...$this->input(), 'lineas' => $lines], self::INCOMES, self::BANK)->total();

        $this->assertSame(1500.5, Recaudo::fromInput($this->input(), self::INCOMES, self::BANK)->total());
        $this->assertSame(1500, $total('[{"ingreso": "99", "valor": "1000"}, {"ingreso": "99", "valor": 500}]'));
        $this->assertSame(0, $total('[]'));
        $this->assertSame(0, $total('no es json'));
    }

    public function test_the_taxpayer_and_the_concept_are_not_required(): void
    {
        $collection = Recaudo::fromInput([...$this->input(), 'tercero' => '', 'concepto' => ''], self::INCOMES, self::BANK);

        $this->assertSame(['', ''], [$collection->thirdParty, $collection->concept]);
    }

    public function test_a_valid_date_and_an_active_bank_account_are_required(): void
    {
        foreach (['', '2026-02-30', '10/03/2026'] as $date) {
            $this->assertRefused(['fecha' => $date], Recaudo::INVALID_DATE);
        }

        $this->expectExceptionMessage(Recaudo::MISSING_DATA);
        Recaudo::fromInput($this->input(), self::INCOMES, null);
    }

    public function test_a_draft_may_still_lack_the_bank_account(): void
    {
        $draft = Recaudo::draft($this->input(), self::INCOMES, null);

        $this->assertSame('', $draft->bankAccount);
        $this->assertCount(2, $draft->lines);
    }

    public function test_a_value_must_be_a_positive_number(): void
    {
        foreach (['"0"', '"-5"', '"abc"', '""', 'null'] as $value) {
            $this->assertRefused(['lineas' => '[{"ingreso": "99", "valor": '.$value.'}]'], Recaudo::INVALID_VALUE);
        }
    }

    public function test_only_the_incomes_offered_are_accepted(): void
    {
        $this->assertRefused(['lineas' => '[{"ingreso": "77", "valor": "10"}]'], Recaudo::INCOME_NOT_ALLOWED);
        $this->assertRefused(['lineas' => '["10"]'], Recaudo::INCOME_NOT_ALLOWED);
    }

    /**
     * @param  array<string, string>  $change
     */
    private function assertRefused(array $change, string $message): void
    {
        try {
            Recaudo::fromInput([...$this->input(), ...$change], self::INCOMES, self::BANK);
            $this->fail('It accepted '.json_encode($change));
        } catch (InvalidRecaudo $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    /**
     * @return array<string, string>
     */
    private function input(): array
    {
        return [
            'fecha' => '2026-03-10',
            'cuenta' => '111005',
            'concepto' => 'aportes marzo ',
            'tercero' => '900',
            'cc' => '01',
            'lineas' => '[{"ingreso": "99", "valor": "1000"}, {"ingreso": "98", "valor": 500.5}]',
        ];
    }
}
