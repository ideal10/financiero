<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\Ingreso;
use Modules\Tesoreria\OtrosTributos\IngresoLinea;
use Modules\Tesoreria\OtrosTributos\IngresoSearch;
use PHPUnit\Framework\TestCase;

final class IngresoRepositoryTest extends TestCase
{
    use OtrosTributosTables;

    public function test_buscar_lists_the_codes_with_a_state_ordered_by_number_and_codes_with_letters_first(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'DIEZ');
        $this->storeIncome($con, '9', 'NUEVE');
        $this->storeIncome($con, 'P07', 'PREDIAL');
        $this->storeIncome($con, '2', 'SIN ESTADO', status: '');
        $this->storeIncome($con, '3', 'INACTIVO', status: 'N');

        $this->assertSame(['P07', '3', '9', '10'], $this->codes($this->incomeRepository()->search(new IngresoSearch())));
    }

    public function test_quirk_the_filter_matches_the_start_of_the_name_or_the_code_with_its_wildcards(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'ESTAMPILLA PRO CULTURA');
        $this->storeIncome($con, '110', 'CONVENIO');
        $this->storeIncome($con, '20', 'SOBRETASA ESTAMPILLA');
        $repository = $this->incomeRepository();

        $this->assertSame(['10'], $this->codes($repository->search(new IngresoSearch('estam'))));
        $this->assertSame(['10', '110'], $this->codes($repository->search(new IngresoSearch('1'))));
        $this->assertSame(['10', '20'], $this->codes($repository->search(new IngresoSearch('_0'))));
        $this->assertSame(['10', '20', '110'], $this->codes($repository->search(new IngresoSearch('%'))));
        $this->assertSame([], $this->codes($repository->search(new IngresoSearch(' estam'))));
    }

    public function test_a_simple_code_shows_the_first_line_of_its_latest_year(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeLine($con, '57', '13', '1.9', '2013', type: 'S');
        $this->storeLine($con, '57', '14', '1.1.01', '2026', type: 'S');
        $this->storeLine($con, '57', '13', '1.1.02', '2026', type: 'S');

        $row = $this->incomeRepository()->search(new IngresoSearch())[0];

        $this->assertSame(['1.1.01', '14-CONVENIOS', 'Si', ''], [$row->budgetAccount, $row->concept, $row->affectsBudget, $row->accountState]);
    }

    public function test_quirk_only_lines_of_module_4_as_text_count_but_the_latest_year_counts_any_module(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeLine($con, '57', '13', '1.1.01', '2025', type: 'S');
        $this->storeLine($con, '57', '14', '1.1.02', '2026', module: '04', type: 'S');

        $row = $this->incomeRepository()->search(new IngresoSearch())[0];

        $this->assertSame(['', '-', Ingreso::ACCOUNT_MISSING], [$row->budgetAccount, $row->concept, $row->accountState]);
    }

    public function test_a_compound_code_with_several_lines_is_one_row_marked_when_a_line_has_no_account(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '49', 'ESTAMPILLA');
        $this->storeLine($con, '49', '13', '', percentage: '15');
        $this->storeLine($con, '49', '14', '1.1.01', percentage: '85');

        $rows = $this->incomeRepository()->search(new IngresoSearch());

        $this->assertCount(1, $rows);
        $this->assertSame(['Compuesto', '', '-', Ingreso::ACCOUNT_MISSING], [$rows[0]->typeLabel(), $rows[0]->budgetAccount, $rows[0]->concept, $rows[0]->accountState]);
    }

    public function test_a_simple_account_that_is_not_selected_is_marked_disabled(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeLine($con, '57', '13', '7.7', type: 'S');

        $this->assertSame(Ingreso::ACCOUNT_DISABLED, $this->incomeRepository()->search(new IngresoSearch())[0]->accountState);
    }

    public function test_editar_loads_the_header_price_sources_and_the_lines_of_the_latest_year_with_their_names(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '49', 'ESTAMPILLA', destination: 'D');
        $this->storeLine($con, '49', '13', '1.1.01', percentage: '15', source: '1.2.1');
        $this->storeLine($con, '49', '14', '', percentage: '85');
        $con->query("UPDATE tesoingresos_det SET cuenta_clasificadora = 'C-1' WHERE cuentapres = '1.1.01'");
        $con->query("INSERT INTO tesoingresos_precios VALUES ('49', 1000, '2024-01-01', 'N'), ('49', 2500.5, '2025-01-01', 'S')");
        $con->query("INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('49', '9.9', 'N'), ('49', '1.2.1', 'S'), ('49', '1.2.1', 'S')");

        $found = $this->incomeRepository()->find('49')->toArray();

        $this->assertSame(['49', 'ESTAMPILLA', 'C', 'S', '2', 'D', 'normal', 'S', '2', '2500.5'], array_values(array_slice($found, 0, 10)));
        $this->assertSame([['code' => '1.2.1', 'name' => 'RECURSOS PROPIOS']], $found['sources']);
        $this->assertSame([
            ['concepto' => '13', 'porcentaje' => '15', 'cuenta' => '1.1.01', 'clasificadora' => 'C-1', 'fuente' => '1.2.1', 'seccion' => '16', 'concepto_nombre' => 'DONACIONES', 'cuenta_nombre' => '', 'clasificador' => '1', 'clasificadora_nombre' => 'ENTIDAD', 'fuente_nombre' => 'RECURSOS PROPIOS', 'seccion_nombre' => 'ALCALDIA'],
            ['concepto' => '14', 'porcentaje' => '85', 'cuenta' => '', 'clasificadora' => '', 'fuente' => '', 'seccion' => '16', 'concepto_nombre' => 'CONVENIOS', 'cuenta_nombre' => '', 'clasificador' => '', 'clasificadora_nombre' => '', 'fuente_nombre' => '', 'seccion_nombre' => 'ALCALDIA'],
        ], $found['lines']);
    }

    public function test_editar_loads_the_latest_line_of_a_simple_code_not_the_first_stored_one(): void
    {
        // Deliberate difference: the legacy page loaded the 2013 line and saving brought it back.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '57', 'CONVENIOS', 'S');
        $this->storeLine($con, '57', '13', '1.9', '2013', type: 'S');
        $this->storeLine($con, '57', '14', '', '2026', type: 'S');
        $this->storeLine($con, '57', '13', '', '2026', type: 'S');

        $this->assertEquals([new IngresoLinea('14', '100', section: '16')], $this->incomeRepository()->find('57')->lineValues());
    }

    public function test_a_null_or_zero_is_cuenta_loads_as_affecting_the_budget_and_a_null_is_tercero_as_blank(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '5', 'NULOS', 'S', null, null);
        $this->storeIncome($con, '6', 'CERO', 'S', 2, 0);
        $repository = $this->incomeRepository();

        $this->assertSame(['', '2', '0'], [$repository->find('5')->toArray()['third_party'], $repository->find('5')->toArray()['affects_budget'], $repository->find('5')->toArray()['price']]);
        $this->assertSame('2', $repository->find('6')->toArray()['affects_budget']);
        $this->assertNull($repository->find('99'));
    }

    public function test_the_next_code_skips_codes_with_letters_and_has_no_leading_zero(): void
    {
        $con = $this->incomeDatabase();
        $this->assertSame('1', $this->incomeRepository()->nextCode());

        $this->storeIncome($con, '8', 'OCHO');
        $this->storeIncome($con, '121', 'ULTIMO');
        $this->storeIncome($con, 'P64', 'PREDIAL');

        $this->assertSame('122', $this->incomeRepository()->nextCode());
    }

    public function test_the_arrows_follow_php_sort_numbers_as_numbers_then_codes_with_letters(): void
    {
        $con = $this->incomeDatabase();
        foreach (['10', '9', 'P07', '100', '2'] as $code) {
            $this->storeIncome($con, $code, 'X');
        }
        $repository = $this->incomeRepository();

        $this->assertSame(['previous' => '9', 'next' => '100'], $repository->neighbors('10'));
        $this->assertSame(['previous' => null, 'next' => '9'], $repository->neighbors('2'));
        $this->assertSame(['previous' => '100', 'next' => null], $repository->neighbors('P07'));
        $this->assertSame(['previous' => null, 'next' => null], $repository->neighbors('77'));
    }

    public function test_buscar_carries_what_is_wrong_with_the_parametrization_of_each_code(): void
    {
        $con = $this->incomeDatabase();
        $this->storeConceptAccount($con, '13');
        $this->storeIncome($con, '10', 'BIEN PARAMETRIZADO', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeIncome($con, '11', 'SIN LINEAS');
        $this->storeIncome($con, '12', 'SIN CABECERA', thirdParty: null, affectsBudget: null);
        $this->storeLine($con, '12', '13', '', '2026');

        $rows = [];
        foreach ($this->incomeRepository()->search(new IngresoSearch()) as $row) {
            $rows[$row->code] = $row->toArray();
        }

        $this->assertSame([[], []], [$rows['10']['problems'], $rows['10']['warnings']]);
        $this->assertSame(['No tiene líneas de contabilización (concepto y porcentaje).'], $rows['11']['problems']);
        $this->assertSame([[], ['Falta definir si es para terceros y si afecta presupuesto.']], [$rows['12']['problems'], $rows['12']['warnings']]);
    }

    /**
     * @param  list<Ingreso>  $rows
     * @return list<string>
     */
    private function codes(array $rows): array
    {
        return array_map(static fn (Ingreso $row): string => $row->code, $rows);
    }
}
