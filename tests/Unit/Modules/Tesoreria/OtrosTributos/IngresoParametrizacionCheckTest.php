<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacionCheck;
use PHPUnit\Framework\TestCase;

final class IngresoParametrizacionCheckTest extends TestCase
{
    use OtrosTributosTables;

    public function test_a_code_with_a_concept_account_and_100_percent_is_clean(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'ESTAMPILLA', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeConceptAccount($con, '13');

        $diagnosis = IngresoParametrizacionCheck::forMysqli($con)->diagnose(['10'], AccountMark::DebitYes)['10'];

        $this->assertTrue($diagnosis->isClean());
        $this->assertSame('ESTAMPILLA', $diagnosis->name);
    }

    public function test_only_the_lines_of_the_latest_vigencia_count(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'ESTAMPILLA', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2025', '50');
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeConceptAccount($con, '13');

        $this->assertTrue(IngresoParametrizacionCheck::forMysqli($con)->diagnose(['10'])['10']->isClean());
    }

    public function test_a_code_that_does_not_exist_or_is_inactive_is_an_error(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '11', 'VIEJO', status: '');

        $diagnoses = IngresoParametrizacionCheck::forMysqli($con)->diagnose(['11', '12']);

        $this->assertSame(['El ingreso 11 está inactivo.'], $diagnoses['11']->errors);
        $this->assertSame(['El ingreso 12 no existe.'], $diagnoses['12']->errors);
    }

    public function test_the_accounts_of_the_concept_are_those_in_force_on_the_date(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'ESTAMPILLA', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeConceptAccount($con, '13', startsOn: '2026-06-01');
        $check = IngresoParametrizacionCheck::forMysqli($con);

        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitYes, true, '2026-06-01')['10']->isClean());
        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitYes)['10']->isClean());
        $this->assertSame(
            ['El concepto 13 no existe o no tiene cuenta contable activa con Débito = S, por lo que no genera asiento.'],
            $check->diagnose(['10'], AccountMark::DebitYes, true, '2026-05-31')['10']->errors,
        );
    }

    public function test_an_account_row_without_an_account_does_not_count(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'ESTAMPILLA', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeConceptAccount($con, '13', '', startsOn: '2026-01-01');

        $this->assertTrue(IngresoParametrizacionCheck::forMysqli($con)->diagnose(['10'])['10']->isBlocking());
    }

    public function test_the_mark_decides_which_accounts_count(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'POR CLASIFICAR', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeConceptAccount($con, '13', debit: 'N');
        $check = IngresoParametrizacionCheck::forMysqli($con);

        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitNo)['10']->isClean());
        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitYes)['10']->isBlocking());
        $this->assertTrue($check->diagnose(['10'], AccountMark::Any)['10']->isClean());
    }

    public function test_the_budget_lines_are_checked_against_the_selected_accounts_and_the_sources(): void
    {
        $con = $this->incomeDatabase();
        $this->storeConceptAccount($con, '13');
        $this->storeIncome($con, '10', 'BIEN', thirdParty: 2, affectsBudget: 2);
        $this->storeLine($con, '10', '13', '1.9', '2026', source: '1.2.1');
        $this->storeIncome($con, '11', 'CUENTA NO SELECCIONADA', thirdParty: 2, affectsBudget: 2);
        $this->storeLine($con, '11', '13', '2.2', '2026', source: '1.2.1');
        $this->storeIncome($con, '12', 'SIN FUENTE', thirdParty: 2, affectsBudget: 2);
        $this->storeLine($con, '12', '13', '1.9', '2026');
        $this->storeIncome($con, '13', 'FUENTE DEL INGRESO', thirdParty: 2, affectsBudget: 2);
        $this->storeLine($con, '13', '13', '1.9', '2026');
        $con->query("INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('13', '1.2.1', 'S')");
        $this->storeIncome($con, '14', 'SIN CUENTA', thirdParty: 2, affectsBudget: 2);
        $this->storeLine($con, '14', '13', '', '2026');

        $diagnoses = IngresoParametrizacionCheck::forMysqli($con)->diagnose(['10', '11', '12', '13', '14']);

        $this->assertTrue($diagnoses['10']->isClean());
        $this->assertSame(['La cuenta presupuestal 2.2 no está entre las cuentas de ingresos seleccionadas.'], $diagnoses['11']->errors);
        $this->assertSame(['Falta la fuente de financiación (ni en la línea ni en las fuentes del ingreso).'], $diagnoses['12']->errors);
        $this->assertTrue($diagnoses['13']->isClean());
        $this->assertSame(['Falta la cuenta presupuestal de una línea.'], $diagnoses['14']->errors);
    }

    public function test_the_classifier_is_required_when_the_account_has_one(): void
    {
        $con = $this->incomeDatabase();
        $this->storeConceptAccount($con, '13');
        $this->storeIncome($con, '10', 'CON CLASIFICADOR', thirdParty: 2, affectsBudget: 2);
        // 1.1.02 is programmed with the goods classifier; the stored line has no classifier account.
        $this->storeLine($con, '10', '13', '1.1.02', '2026', source: '1.2.1');

        $this->assertSame(
            ['La cuenta presupuestal 1.1.02 requiere cuenta clasificadora.'],
            IngresoParametrizacionCheck::forMysqli($con)->diagnose(['10'])['10']->errors,
        );
    }

    public function test_the_processes_that_post_no_budget_or_take_the_source_elsewhere_skip_those_checks(): void
    {
        $con = $this->incomeDatabase();
        $this->storeConceptAccount($con, '13');
        $this->storeIncome($con, '10', 'SIN FUENTE', thirdParty: 2, affectsBudget: 2);
        $this->storeLine($con, '10', '13', '1.9', '2026');
        $check = IngresoParametrizacionCheck::forMysqli($con);

        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitYes, false)['10']->isClean());
        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitYes, true, null, false)['10']->isClean());
        $this->assertTrue($check->diagnose(['10'], AccountMark::DebitYes)['10']->isBlocking());
    }

    public function test_the_refusal_is_the_first_income_that_cannot_be_posted_or_null(): void
    {
        $con = $this->incomeDatabase();
        $this->storeConceptAccount($con, '13');
        $this->storeIncome($con, '10', 'BIEN', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');
        $this->storeIncome($con, '11', 'MAL', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '11', '13', '', '2026', '70');
        $check = IngresoParametrizacionCheck::forMysqli($con);

        $this->assertNull($check->refusal(['10'], AccountMark::DebitYes, true, '2026-03-01'));
        $this->assertStringContainsString('El ingreso 11 - MAL está mal parametrizado', (string) $check->refusal(['10', '11'], AccountMark::DebitYes, true, '2026-03-01'));
    }

    public function test_the_query_builder_connection_reads_the_same_as_mysqli(): void
    {
        $con = $this->incomeDatabase();
        $this->storeIncome($con, '10', 'MAL', thirdParty: 2, affectsBudget: 1);
        $this->storeLine($con, '10', '13', '', '2026');

        $this->assertEquals(
            IngresoParametrizacionCheck::forMysqli($con)->diagnose(['10', '99']),
            IngresoParametrizacionCheck::forConnection($this->throwawayConnection())->diagnose(['10', '99']),
        );
    }
}
