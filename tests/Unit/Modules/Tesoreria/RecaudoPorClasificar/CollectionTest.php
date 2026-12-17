<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\Collection;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidCollection;
use PHPUnit\Framework\TestCase;

final class CollectionTest extends TestCase
{
    private const array INCOME = ['code' => '99', 'name' => 'Aportes'];

    public function test_it_reads_what_the_screen_posts(): void
    {
        $collection = Collection::fromInput($this->input(), self::INCOME);

        $this->assertSame(7, $collection->number);
        $this->assertSame('2026-03-10', $collection->date);
        $this->assertSame(['111005', '123-45', '800', 'aportes marzo ', '900', '01'], [$collection->bankAccount, $collection->bankAccountNumber, $collection->bankHolder, $collection->concept, $collection->thirdParty, $collection->costCenter]);
        $this->assertSame([['99', 'Aportes', '1000'], ['99', 'Aportes', '500.50']], array_map(fn ($line): array => [$line->incomeCode, $line->incomeName, $line->value], $collection->lines));
    }

    public function test_the_concept_is_kept_as_typed(): void
    {
        $collection = Collection::fromInput([...$this->input(), 'concepto' => '  aportes  '], self::INCOME);

        $this->assertSame('  aportes  ', $collection->concept);
    }

    public function test_the_total_adds_the_values_as_typed(): void
    {
        $this->assertSame(1500.5, Collection::fromInput($this->input(), self::INCOME)->total());
        $this->assertSame(1500, Collection::fromInput([...$this->input(), 'valores' => '["1000", "500"]'], self::INCOME)->total());
        $this->assertSame(0, Collection::fromInput([...$this->input(), 'valores' => '[]'], self::INCOME)->total());
    }

    public function test_the_taxpayer_and_the_concept_are_not_required(): void
    {
        $collection = Collection::fromInput([...$this->input(), 'tercero' => '', 'concepto' => ''], self::INCOME);

        $this->assertSame(['', ''], [$collection->thirdParty, $collection->concept]);
    }

    public function test_without_the_number_the_date_or_the_bank_it_asks_for_more_data(): void
    {
        foreach ([['consecutivo' => ''], ['consecutivo' => '0'], ['consecutivo' => 'x'], ['fecha' => ''], ['fecha' => '2026-02-30'], ['fecha' => '10/03/2026'], ['banco' => ''], ['banco' => '  ']] as $change) {
            try {
                Collection::fromInput([...$this->input(), ...$change], self::INCOME);
                $this->fail('It accepted '.json_encode($change));
            } catch (InvalidCollection $e) {
                $this->assertSame('Falta informacion para Crear la Cuenta', $e->getMessage());
            }
        }
    }

    public function test_a_value_must_be_a_positive_number_and_the_income_must_exist(): void
    {
        foreach ([['valores' => '["0"]'], ['valores' => '["-5"]'], ['valores' => '["abc"]'], ['valores' => '[""]']] as $change) {
            try {
                Collection::fromInput([...$this->input(), ...$change], self::INCOME);
                $this->fail('It accepted '.json_encode($change));
            } catch (InvalidCollection $e) {
                $this->assertSame('Falta informacion para poder Agregar', $e->getMessage());
            }
        }

        $this->expectException(InvalidCollection::class);
        Collection::fromInput($this->input(), null);
    }

    /**
     * @return array<string, string>
     */
    private function input(): array
    {
        return [
            'consecutivo' => '7',
            'fecha' => '2026-03-10',
            'cuenta_contable' => '111005',
            'cuenta' => '123-45',
            'tercero_banco' => '800',
            'banco' => 'CUENTA CORRIENTE',
            'concepto' => 'aportes marzo ',
            'tercero' => '900',
            'cc' => '01',
            'valores' => '["1000", "500.50"]',
        ];
    }
}
