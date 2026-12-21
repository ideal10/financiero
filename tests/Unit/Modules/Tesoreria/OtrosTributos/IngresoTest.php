<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\Ingreso;
use PHPUnit\Framework\TestCase;

final class IngresoTest extends TestCase
{
    public function test_a_simple_code_shows_its_account_concept_and_whether_it_affects_the_budget(): void
    {
        $row = Ingreso::fromRow(self::row('S', 'M', 2, 2, 'sgp'), [self::line('13', '1.1.02')], 'DONACIONES', true);

        $this->assertSame([
            'code' => '57',
            'name' => 'CONVENIOS',
            'type' => 'S',
            'type_label' => 'Simple',
            'budget_account' => '1.1.02',
            'destination' => 'MUNICIPAL-PROPIO',
            'affects_budget' => 'Si',
            'concept' => '13-DONACIONES',
            'income_type' => 'SGP',
            'account_state' => '',
            'problems' => [],
            'warnings' => [],
        ], $row->toArray());
    }

    public function test_a_compound_code_shows_no_account_a_dash_as_concept_and_nothing_in_affects_budget(): void
    {
        $row = Ingreso::fromRow(self::row('C', '', 1, 2, 'normal'), [self::line('13', '1.1.02'), self::line('14', '1.1.03')], 'DONACIONES', true);

        $this->assertSame(['Compuesto', '', 'OTROS-TERCEROS', '', '-', 'NORMAL'], [$row->typeLabel(), $row->budgetAccount, $row->destination, $row->affectsBudget, $row->concept, $row->incomeType]);
    }

    public function test_quirk_an_unknown_destination_shows_only_the_third_party_label(): void
    {
        $this->assertSame('-PROPIO', Ingreso::destinationLabel('1', false));
        $this->assertSame('DEPARTAMENTAL-TERCEROS', Ingreso::destinationLabel('D', true));
    }

    public function test_quirk_affects_budget_is_blank_when_is_cuenta_is_null_or_zero(): void
    {
        $this->assertSame(['No', 'Si', '', ''], [Ingreso::affectsBudgetLabel(1), Ingreso::affectsBudgetLabel('2'), Ingreso::affectsBudgetLabel(null), Ingreso::affectsBudgetLabel(0)]);
    }

    public function test_quirk_a_simple_code_without_lines_shows_a_dash_and_an_unknown_concept_shows_its_code_and_a_dash(): void
    {
        $this->assertSame('-', Ingreso::fromRow(self::row('S', 'M', 1, 1), [], null, false)->concept);
        $this->assertSame('-1-', Ingreso::fromRow(self::row('S', 'M', 1, 1), [self::line('-1', '')], null, false)->concept);
    }

    public function test_a_code_that_posts_to_the_budget_without_an_account_is_marked_missing(): void
    {
        $this->assertSame(Ingreso::ACCOUNT_MISSING, Ingreso::fromRow(self::row('S', 'M', 2, 2), [self::line('13', '')], 'X', false)->accountState);
        $this->assertSame(Ingreso::ACCOUNT_MISSING, Ingreso::fromRow(self::row('S', 'M', 2, 2), [], null, false)->accountState);
        $this->assertSame(Ingreso::ACCOUNT_MISSING, Ingreso::fromRow(self::row('C', 'M', 2, 2), [self::line('13', '1.1'), self::line('14', '')], 'X', true)->accountState);
    }

    public function test_a_simple_code_whose_account_is_not_selected_is_marked_disabled_and_a_compound_one_never_is(): void
    {
        $this->assertSame(Ingreso::ACCOUNT_DISABLED, Ingreso::fromRow(self::row('S', 'M', 2, 2), [self::line('13', '9.9')], 'X', false)->accountState);
        $this->assertSame('', Ingreso::fromRow(self::row('C', 'M', 2, 2), [self::line('13', '9.9')], 'X', false)->accountState);
    }

    public function test_third_party_codes_and_codes_that_do_not_affect_the_budget_are_never_marked(): void
    {
        $this->assertSame('', Ingreso::fromRow(self::row('S', 'M', 1, 2), [self::line('13', '')], 'X', false)->accountState);
        $this->assertSame('', Ingreso::fromRow(self::row('S', 'M', 2, 1), [self::line('13', '')], 'X', false)->accountState);
        $this->assertSame('', Ingreso::fromRow(self::row('S', 'M', 2, null), [self::line('13', '')], 'X', false)->accountState);
    }

    private static function row(string $type, string $destination, ?int $thirdParty, ?int $affectsBudget, string $incomeType = 'normal'): object
    {
        return (object) ['codigo' => '57', 'nombre' => 'CONVENIOS', 'tipo' => $type, 'terceros' => $destination, 'tipoIngreso' => $incomeType, 'is_tercero' => $thirdParty, 'is_cuenta' => $affectsBudget];
    }

    private static function line(string $concept, string $account): object
    {
        return (object) ['concepto' => $concept, 'cuentapres' => $account];
    }
}
