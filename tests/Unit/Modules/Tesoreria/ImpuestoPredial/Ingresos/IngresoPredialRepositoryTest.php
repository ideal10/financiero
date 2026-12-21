<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Ingresos;

use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredial;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialRepository;
use Modules\Tesoreria\ImpuestoPredial\Ingresos\IngresoPredialSearch;
use PHPUnit\Framework\TestCase;

final class IngresoPredialRepositoryTest extends TestCase
{
    use IngresoPredialTables;

    public function test_codes_with_a_state_are_listed_in_string_order_of_their_code(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '9', 'NUEVE');
        $this->storeIncome($con, '10', 'DIEZ', 'N');
        $this->storeIncome($con, '01', 'URBANO ACTUAL');
        $this->storeIncome($con, 'P07', 'ESPECIAL');
        $this->storeIncome($con, '05', 'SIN ESTADO', '');

        $this->assertSame(['01', '10', '9', 'P07'], $this->codes(new IngresoPredialSearch()));
    }

    public function test_the_text_matches_code_and_name_joined_by_a_space_case_ignored(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'IMPUESTO PREDIAL URBANO');
        $this->storeIncome($con, '03', 'IMPUESTO PREDIAL RURAL');
        $this->storeIncome($con, '10', 'SOBRETASA BOMBERIL');

        $this->assertSame(['01'], $this->codes(new IngresoPredialSearch('01 imp')));
        $this->assertSame(['03'], $this->codes(new IngresoPredialSearch('rural')));
        $this->assertSame(['01', '10'], $this->codes(new IngresoPredialSearch('1')));
        $this->assertSame([], $this->codes(new IngresoPredialSearch('xyz')));
    }

    public function test_quirk_the_text_is_not_trimmed_and_its_wildcards_are_not_escaped(): void
    {
        // Legacy: LIKE '%$_POST[nombre]%' as typed.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO');
        $this->storeIncome($con, '02', 'URBANO ANTERIOR');

        $this->assertSame(['02'], $this->codes(new IngresoPredialSearch('O A')));
        $this->assertSame(['01', '02'], $this->codes(new IngresoPredialSearch('0_ URB')));
        $this->assertSame(['01', '02'], $this->codes(new IngresoPredialSearch(' ')));
    }

    public function test_quirk_budget_account_and_concept_come_from_the_first_stored_active_line_not_the_latest_year(): void
    {
        // Legacy: SELECT * FROM tesoingresos_predial_det WHERE estado = 'S' AND codigo = … AND modulo = 4, first row, no ORDER BY.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO ACTUAL');
        $this->storeLine($con, '01', '33', '', '2022');
        $this->storeLine($con, '01', '20', '1.1.01.01', '2023');

        $row = $this->repository()->search(new IngresoPredialSearch())[0];

        $this->assertSame(['33', ''], [$row->concept, $row->budgetAccount]);
    }

    public function test_inactive_lines_and_other_modules_are_skipped_and_a_module_stored_as_04_counts(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO ACTUAL');
        $this->storeIncome($con, '02', 'URBANO ANTERIOR');
        $this->storeIncome($con, '03', 'SIN LINEAS');
        $this->storeLine($con, '01', '10', '1.1.10', '2023', status: 'N');
        $this->storeLine($con, '01', '11', '1.1.11', '2023', module: '3');
        $this->storeLine($con, '01', '12', '1.1.12', '2023', module: '04');
        $this->storeLine($con, '02', '13', '1.1.13', '2023');

        $rows = array_map(static fn (IngresoPredial $row): array => [$row->code, $row->concept, $row->budgetAccount], $this->repository()->search(new IngresoPredialSearch()));

        $this->assertSame([['01', '12', '1.1.12'], ['02', '13', '1.1.13'], ['03', '', '']], $rows);
    }

    public function test_a_line_matches_its_code_as_the_collation_compares(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, 'P07', 'ESPECIAL');
        $this->storeLine($con, 'p07', '40', '1.1.40', '2023');

        $this->assertSame('40', $this->repository()->search(new IngresoPredialSearch())[0]->concept);
    }

    public function test_each_row_carries_its_income_type_label_and_state(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '01', 'URBANO', 'S', 'salud');
        $this->storeIncome($con, '02', 'RURAL', 'N', 'otro');

        $this->assertSame([
            ['code' => '01', 'name' => 'URBANO', 'budget_account' => '', 'concept' => '', 'income_type' => 'SALUD', 'status' => 'S', 'locked' => true],
            ['code' => '02', 'name' => 'RURAL', 'budget_account' => '', 'concept' => '', 'income_type' => 'NORMAL', 'status' => 'N', 'locked' => true],
        ], array_map(static fn (IngresoPredial $row): array => $row->toArray(), $this->repository()->search(new IngresoPredialSearch())));
    }

    public function test_editar_loads_the_module_4_lines_of_the_codes_latest_year_by_budget_account_whatever_their_state(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL ANTERIOR', 'N');
        $this->storeLine($con, '04', '20', '1.1.01.01', '2024');
        $this->storeLine($con, '04', '31', '1.1.09', '2025');
        $this->storeLine($con, '04', '23', '1.1.02', '2025', status: 'N');
        $this->storeLine($con, '04', '28', '1.1.03', '2025', module: '3');

        $found = $this->repository()->find('04');

        $this->assertSame(['04', 'RURAL ANTERIOR', 'N', '2025'], [$found->code, $found->name, $found->status, $found->year]);
        $this->assertSame([['23', '1.1.02'], ['31', '1.1.09']], array_map(static fn ($line): array => [$line->concept, $line->budgetAccount], $found->lineValues()));
    }

    public function test_quirk_the_latest_year_counts_lines_of_any_module(): void
    {
        // Legacy: vigencia = (SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = …), no module filter.
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '04', 'RURAL ANTERIOR');
        $this->storeLine($con, '04', '20', '1.1.01.01', '2024');
        $this->storeLine($con, '04', '28', '1.1.03', '2025', module: '3');

        $this->assertSame([], $this->repository()->find('04')->lines);
        $this->assertSame('2025', $this->repository()->find('04')->year);
    }

    public function test_an_unknown_code_is_not_found_and_the_neighbors_go_in_string_order(): void
    {
        $con = $this->incomeDatabase();
        foreach (['01', '10', '9', 'P07'] as $code) {
            $this->storeIncome($con, $code, 'INGRESO');
        }

        $this->assertNull($this->repository()->find('99'));
        $this->assertSame('11', $this->repository()->nextCode());
        $this->assertSame(['previous' => '01', 'next' => '9'], $this->repository()->neighbors('10'));
        $this->assertSame(['previous' => null, 'next' => '10'], $this->repository()->neighbors('01'));
        $this->assertSame(['previous' => '9', 'next' => null], $this->repository()->neighbors('P07'));
    }

    /**
     * @return list<string>
     */
    private function codes(IngresoPredialSearch $search): array
    {
        return array_map(static fn (IngresoPredial $row): string => $row->code, $this->repository()->search($search));
    }

    private function repository(): IngresoPredialRepository
    {
        return new IngresoPredialRepository($this->throwawayConnection());
    }
}
