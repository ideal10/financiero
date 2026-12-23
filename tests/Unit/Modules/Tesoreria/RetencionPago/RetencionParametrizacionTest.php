<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\RetencionDefinicion;
use Modules\Tesoreria\RetencionPago\RetencionDefinicionLinea;
use Modules\Tesoreria\RetencionPago\RetencionFacts;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacion;
use PHPUnit\Framework\TestCase;

final class RetencionParametrizacionTest extends TestCase
{
    public function test_a_complete_own_withholding_and_a_third_party_one_have_nothing_to_fix(): void
    {
        $this->assertSame([], RetencionParametrizacion::diagnose($this->withholding([$this->line()]), $this->facts())->messages());
        $this->assertSame([], RetencionParametrizacion::diagnose($this->withholding([new RetencionDefinicionLinea('', '20', '', 100.0)], '1'), $this->facts())->messages());
    }

    public function test_what_would_leave_the_voucher_or_the_budget_incomplete_is_an_error(): void
    {
        $this->assertErrors(['No tiene detalle (conceptos y porcentaje).'], $this->withholding([]));
        $this->assertErrors(['Los porcentajes suman 99.5 y deben sumar 100.'], $this->withholding([$this->line(percentage: 60.0), $this->line(percentage: 39.5)]));
        $this->assertErrors(['Falta definir si es de terceros.'], $this->withholding([$this->line()], ''));
        $this->assertErrors(['Una línea no tiene concepto de ingreso.'], $this->withholding([$this->line(income: '')]));
        $this->assertErrors(['Una línea no tiene concepto de causación, obligatorio cuando no es de terceros.'], $this->withholding([$this->line(causation: '')]));
        $this->assertErrors(['El concepto de ingreso 99 no existe o no tiene cuenta contable activa.'], $this->withholding([$this->line(income: '99')]));
        $this->assertErrors(['El concepto SGR 99 no existe o no tiene cuenta contable activa.'], $this->withholding([$this->line(sgr: '99')]));
        $this->assertErrors(['Falta la cuenta presupuestal de una línea.'], $this->withholding([$this->line(account: '')]));
        $this->assertErrors(['La cuenta presupuestal 1.9 no está entre las cuentas de ingresos seleccionadas.'], $this->withholding([$this->line(account: '1.9')]));
        $this->assertErrors(['La cuenta presupuestal 1.1.02-001 requiere cuenta clasificadora.'], $this->withholding([$this->line(account: '1.1.02-001')]));
        $this->assertErrors(['Falta la fuente de financiación de una línea.'], $this->withholding([$this->line(source: '')]));
    }

    public function test_what_does_not_change_the_books_is_a_warning(): void
    {
        $diagnosis = RetencionParametrizacion::diagnose($this->withholding([$this->line(source: '0.0', section: '')], value: 150.0), $this->facts());

        $this->assertFalse($diagnosis->isBlocking());
        $this->assertSame([
            'El valor de la retención no está entre 0 y 100.',
            'Falta la sección presupuestal de una línea.',
            'La fuente 0.0 no existe en el catálogo de fuentes.',
        ], $diagnosis->warnings);
        $this->assertSame(
            ['Tiene la cuenta presupuestal 1.1.01, que no se usa porque no está marcada como propia.'],
            RetencionParametrizacion::diagnose($this->withholding([$this->line(causation: '')], '1'), $this->facts())->messages(),
        );
        $extra = RetencionParametrizacion::diagnose($this->withholding([$this->line(account: '')], '1'), $this->facts());
        $this->assertFalse($extra->isBlocking());
        $this->assertSame(['Tiene concepto de causación o SGR, que una de terceros no lleva. Ábrala y guárdela para quitarlo.'], $extra->warnings);
    }

    public function test_a_process_checks_only_what_it_uses(): void
    {
        $withholding = $this->withholding([$this->line(income: '', account: '')]);

        $this->assertSame(['Una línea no tiene concepto de ingreso.'], RetencionParametrizacion::diagnose($withholding, $this->facts(), checksBudget: false)->errors);
        $this->assertSame(['Falta la cuenta presupuestal de una línea.'], RetencionParametrizacion::diagnose($withholding, $this->facts(), checksConcepts: false)->errors);
    }

    public function test_the_refusal_says_what_is_missing_and_where_to_fix_it(): void
    {
        $this->assertSame(
            'La retención 01 - ICA está mal parametrizada y no se puede usar: No tiene detalle (conceptos y porcentaje). Corríjala en Tesorería › Recursos › Retenciones Pagos.',
            RetencionParametrizacion::diagnose($this->withholding([]), $this->facts())->refusal(),
        );
    }

    /**
     * @param  list<string>  $errors
     */
    private function assertErrors(array $errors, RetencionDefinicion $withholding): void
    {
        $this->assertSame($errors, RetencionParametrizacion::diagnose($withholding, $this->facts())->errors);
    }

    /**
     * @param  list<RetencionDefinicionLinea>  $lines
     */
    private function withholding(array $lines, string $thirdParties = '0', float $value = 2.0): RetencionDefinicion
    {
        return new RetencionDefinicion('1', '01', 'ICA', 'C', 'S', $thirdParties, $value, $lines);
    }

    private function line(string $causation = '10', string $income = '20', string $sgr = '', float $percentage = 100.0, string $account = '1.1.01', string $source = '1.2.1', string $section = '16'): RetencionDefinicionLinea
    {
        return new RetencionDefinicionLinea($causation, $income, $sgr, $percentage, 'M', $account, '', $source, $section);
    }

    private function facts(): RetencionFacts
    {
        return new RetencionFacts(['RE|10' => true, 'RI|20' => true], ['1.1.01' => true, '1.1.02' => true], ['1.1.02' => true], ['1.2.1' => true]);
    }
}
