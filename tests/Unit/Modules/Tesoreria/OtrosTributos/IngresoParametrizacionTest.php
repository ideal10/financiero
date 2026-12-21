<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos;

use Modules\Tesoreria\OtrosTributos\AccountMark;
use Modules\Tesoreria\OtrosTributos\IngresoFacts;
use Modules\Tesoreria\OtrosTributos\IngresoLinea;
use Modules\Tesoreria\OtrosTributos\IngresoParametrizacion;
use PHPUnit\Framework\TestCase;

final class IngresoParametrizacionTest extends TestCase
{
    public function test_a_code_with_its_concept_account_and_percentage_is_clean(): void
    {
        $diagnosis = IngresoParametrizacion::diagnose($this->facts(), AccountMark::DebitYes);

        $this->assertTrue($diagnosis->isClean());
        $this->assertFalse($diagnosis->isBlocking());
    }

    public function test_a_code_without_lines_cannot_be_posted(): void
    {
        $diagnosis = IngresoParametrizacion::diagnose($this->facts(lines: []));

        $this->assertSame(['No tiene líneas de contabilización (concepto y porcentaje).'], $diagnosis->errors);
    }

    public function test_a_line_without_a_concept_is_an_error(): void
    {
        $diagnosis = IngresoParametrizacion::diagnose($this->facts(lines: [new IngresoLinea('', '100')]));

        $this->assertContains('Una línea no tiene concepto contable.', $diagnosis->errors);
    }

    public function test_a_concept_without_an_account_of_the_mark_the_process_posts_is_an_error(): void
    {
        $facts = $this->facts(conceptMarks: ['13' => ['N' => true, '' => true]]);

        $this->assertSame(
            ['El concepto 13 no existe o no tiene cuenta contable activa con Débito = S, por lo que no genera asiento.'],
            IngresoParametrizacion::diagnose($facts, AccountMark::DebitYes)->errors,
        );
        $this->assertSame([], IngresoParametrizacion::diagnose($facts, AccountMark::DebitNo)->errors);
        $this->assertSame([], IngresoParametrizacion::diagnose($facts, AccountMark::Any)->errors);
    }

    public function test_a_concept_without_any_account_is_an_error_for_every_mark(): void
    {
        $diagnosis = IngresoParametrizacion::diagnose($this->facts(conceptMarks: []));

        $this->assertSame(['El concepto 13 no existe o no tiene cuenta contable activa, por lo que no genera asiento.'], $diagnosis->errors);
    }

    public function test_the_percentages_must_add_up_to_100(): void
    {
        $facts = $this->facts(lines: [new IngresoLinea('13', '60.5'), new IngresoLinea('13', '39.5')]);
        $this->assertTrue(IngresoParametrizacion::diagnose($facts)->isClean());

        $short = $this->facts(lines: [new IngresoLinea('13', '60'), new IngresoLinea('13', '20.25')]);
        $this->assertSame(['Los porcentajes suman 80.25 y deben sumar 100.'], IngresoParametrizacion::diagnose($short)->errors);
    }

    public function test_a_budgetary_code_needs_an_account_a_selected_one_a_classifier_where_it_has_one_and_a_source(): void
    {
        $budgetary = fn (IngresoLinea $line, bool $hasSources = false, array $classified = []): IngresoFacts => $this->facts(lines: [$line], thirdParty: 2, affectsBudget: 2, hasSources: $hasSources, classified: $classified);

        $this->assertSame(['Falta la cuenta presupuestal de una línea.'], IngresoParametrizacion::diagnose($budgetary(new IngresoLinea('13', '100')))->errors);
        $this->assertSame(
            ['La cuenta presupuestal 1.9 no está entre las cuentas de ingresos seleccionadas.'],
            IngresoParametrizacion::diagnose($budgetary(new IngresoLinea('13', '100', '1.9', 'CPC', '1.2.3')))->errors,
        );
        $this->assertSame(
            ['La cuenta presupuestal 1.1.02 requiere cuenta clasificadora.'],
            IngresoParametrizacion::diagnose($budgetary(new IngresoLinea('13', '100', '1.1.02', '', '1.2.3'), classified: ['1.1.02' => true]))->errors,
        );
        $this->assertSame(
            ['Falta la fuente de financiación (ni en la línea ni en las fuentes del ingreso).'],
            IngresoParametrizacion::diagnose($budgetary(new IngresoLinea('13', '100', '1.1.02', 'CPC')))->errors,
        );
        $this->assertTrue(IngresoParametrizacion::diagnose($budgetary(new IngresoLinea('13', '100', '1.1.02', 'CPC'), hasSources: true))->isClean());
        $this->assertTrue(IngresoParametrizacion::diagnose($budgetary(new IngresoLinea('13', '100', '1.1.02', 'CPC', '1.2.3')))->isClean());
    }

    public function test_the_budget_is_not_checked_when_the_process_posts_none_and_the_source_not_when_it_takes_it_elsewhere(): void
    {
        $line = new IngresoLinea('13', '100', '1.9');
        $facts = $this->facts(lines: [$line], thirdParty: 2, affectsBudget: 2);

        $this->assertTrue(IngresoParametrizacion::diagnose($facts, AccountMark::DebitYes, checksBudget: false)->isClean());
        $this->assertSame(
            ['La cuenta presupuestal 1.9 no está entre las cuentas de ingresos seleccionadas.'],
            IngresoParametrizacion::diagnose($facts, AccountMark::DebitYes, checksSource: false)->errors,
        );
    }

    public function test_a_line_with_an_account_is_checked_even_when_the_code_is_not_marked_budgetary(): void
    {
        $facts = $this->facts(lines: [new IngresoLinea('13', '100', '1.9', 'CPC', '1.2.3')], thirdParty: 1, affectsBudget: 1);

        $diagnosis = IngresoParametrizacion::diagnose($facts);

        // The processes post the budget whenever the line has an account.
        $this->assertSame(['La cuenta presupuestal 1.9 no está entre las cuentas de ingresos seleccionadas.'], $diagnosis->errors);
        $this->assertSame(['Tiene cuenta presupuestal pero no está marcado como propio que afecta presupuesto; los procesos igual afectan el presupuesto.'], $diagnosis->warnings);
    }

    public function test_a_header_without_third_party_or_budget_flag_is_only_a_warning(): void
    {
        $diagnosis = IngresoParametrizacion::diagnose($this->facts(thirdParty: null, affectsBudget: null));

        $this->assertSame([], $diagnosis->errors);
        $this->assertSame(['Falta definir si es para terceros y si afecta presupuesto.'], $diagnosis->warnings);
        $this->assertFalse($diagnosis->isBlocking());
        $this->assertFalse($diagnosis->isClean());
    }

    public function test_the_refusal_names_the_income_and_where_to_fix_it(): void
    {
        $diagnosis = IngresoParametrizacion::diagnose($this->facts(lines: []));

        $this->assertSame(
            'El ingreso 99 - ESTAMPILLA está mal parametrizado y no se puede contabilizar completo: No tiene líneas de contabilización (concepto y porcentaje). Corríjalo en Tesorería › Ingresos › Recaudo Impuestos.',
            $diagnosis->refusal(),
        );
    }

    /**
     * An own income that does not affect the budget, with one line of 100% to concept 13, which has debit and credit accounts.
     *
     * @param  list<IngresoLinea>|null  $lines
     * @param  array<string, array<string, true>>|null  $conceptMarks
     * @param  array<string, true>  $classified
     */
    private function facts(?array $lines = null, ?int $thirdParty = 2, ?int $affectsBudget = 1, bool $hasSources = false, ?array $conceptMarks = null, array $classified = []): IngresoFacts
    {
        return new IngresoFacts(
            '99',
            'ESTAMPILLA',
            $thirdParty,
            $affectsBudget,
            $lines ?? [new IngresoLinea('13', '100')],
            $hasSources,
            $conceptMarks ?? ['13' => ['S' => true, 'N' => true, '' => true]],
            ['1.1.02' => true],
            $classified,
        );
    }
}
