<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\LineaNominaCdp;
use Modules\Presupuesto\Cdp\LineasNominaCalculator;
use Modules\Presupuesto\Cdp\PagoNomina;
use Modules\Presupuesto\Cdp\ParametrosNominaCdp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LineasNominaCalculatorTest extends TestCase
{
    public function test_the_salary_uses_the_salary_expense_type_and_other_payments_theirs(): void
    {
        $lines = $this->lines([
            $this->payment(concept: '01', salaryType: 'I', paymentType: 'F', project: 'BPIN', program: 'IND', source: '1.2'),
            $this->payment(concept: '06', salaryType: 'I', paymentType: 'F', project: 'BPIN', program: 'IND', source: '1.2'),
        ]);

        $this->assertSame(['I', 'cta-01-IN', 'BPIN', 'IND', '1.2'], [$lines[0]->expenseType, $lines[0]->account, $lines[0]->project, $lines[0]->program, $lines[0]->source]);
        $this->assertSame(['F', 'cta-06-F', '', '', ''], [$lines[1]->expenseType, $lines[1]->account, $lines[1]->project, $lines[1]->program, $lines[1]->source]);
    }

    public function test_each_employer_contribution_above_zero_is_a_line_in_the_legacy_order(): void
    {
        $lines = $this->lines([$this->payment(earned: 0, contributions: [
            'esap' => 8, 'technicalInstitutes' => 7, 'sena' => 6, 'icbf' => 5, 'familyFund' => 4, 'occupationalRisk' => 3, 'pension' => 2, 'health' => 1,
        ])]);

        $this->assertSame(['S26', 'P25', 'F29', 'F28', 'F30', 'F31', 'F33', 'F32'], array_column($lines, 'paymentCode'));
        $this->assertSame([1.0, 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0], array_column($lines, 'value'));
        $this->assertSame([], $this->lines([$this->payment(earned: 0)]));
    }

    public function test_the_pension_always_looks_up_the_private_sector(): void
    {
        $lines = $this->lines([$this->payment(earned: 0, contributions: ['pension' => 2])]);

        $this->assertSame('cta-25privado-F', $lines[0]->account);
    }

    #[DataProvider('accountTypes')]
    public function test_the_account_type_depends_on_the_linkage_and_the_expense_type(string $linkage, string $expenseType, string $expected): void
    {
        $this->assertSame($expected, ParametrosNominaCdp::accountType($linkage, $expenseType));
    }

    /**
     * @return list<array{string, string, string}>
     */
    public static function accountTypes(): array
    {
        return [['P', 'F', 'F'], ['P', 'I', 'IN'], ['P', 'C', 'CP'], ['T', 'F', 'FT'], ['T', 'I', 'IT'], ['', 'C', 'CT']];
    }

    public function test_a_contract_split_among_sections_adds_up_to_its_payment(): void
    {
        $lines = $this->lines([$this->payment(earned: 100)], ['5' => [
            ['section' => '16', 'costCenter' => '01', 'percentage' => 33.33],
            ['section' => '17', 'costCenter' => '02', 'percentage' => 33.33],
            ['section' => '18', 'costCenter' => '03', 'percentage' => 33.34],
        ]]);

        $this->assertSame([33.33, 33.33, 33.34], array_column($lines, 'value'));
        $this->assertSame([['16', '01'], ['17', '02'], ['18', '03']], array_map(static fn (LineaNominaCdp $line): array => [$line->budgetSection, $line->costCenter], $lines));
        $this->assertCount(3, array_unique(array_column($lines, 'key')));

        $odd = $this->lines([$this->payment(earned: 0.05)], ['5' => [
            ['section' => '16', 'costCenter' => '01', 'percentage' => 50.0],
            ['section' => '17', 'costCenter' => '01', 'percentage' => 50.0],
        ]]);
        $this->assertSame([0.03, 0.02], array_column($odd, 'value'), 'la última parte se lleva la diferencia');
    }

    public function test_what_cannot_be_certified_says_why(): void
    {
        $problem = fn (PagoNomina $payment, array $splits = []): string => $this->lines([$payment], $splits)[0]->problem;

        $this->assertSame('', $problem($this->payment()));
        $this->assertStringContainsString('funcionamiento o por inversión', $problem($this->payment(salaryType: '')));
        $this->assertStringContainsString('parametrizar la cuenta', $problem($this->payment(concept: '99')));
        $this->assertStringContainsString('el proyecto o el indicador', $problem($this->payment(salaryType: 'I', project: 'BPIN')));
        $this->assertStringContainsString('sección presupuestal', $problem($this->payment(section: '')));
        $this->assertStringContainsString('no suman 100', $problem($this->payment(), ['5' => [['section' => '16', 'costCenter' => '01', 'percentage' => 90.0]]]));
        $this->assertStringContainsString('no suman 100', $problem($this->payment(), ['5' => [['section' => '16', 'costCenter' => '01', 'percentage' => 0.0]]]));
    }

    /**
     * @param  list<PagoNomina>  $payments
     * @param  array<string, list<array{section: string, costCenter: string, percentage: float}>>  $splits
     * @return list<LineaNominaCdp>
     */
    private function lines(array $payments, array $splits = []): array
    {
        $types = ['F', 'FT', 'IN', 'IT', 'CP', 'CT'];
        $concepts = $contributions = $accounts = [];
        foreach (['01', '06'] as $code) {
            foreach ($types as $type) {
                $concepts[$code][$type] = $code;
                $accounts["{$code}|{$type}"] = "cta-{$code}-{$type}";
            }
        }
        foreach (['26|n/a', '25|privado', '25|publico', '29|n/a', '28|n/a', '30|n/a', '31|n/a', '33|n/a', '32|n/a'] as $key) {
            foreach ($types as $type) {
                $concept = str_replace(['|n/a', '|'], '', $key);
                $contributions[$key][$type] = $concept;
                $accounts["{$concept}|{$type}"] = "cta-{$concept}-{$type}";
            }
        }

        return (new LineasNominaCalculator(new ParametrosNominaCdp(
            '01',
            ['health' => '26', 'pension' => '25', 'occupationalRisk' => '29', 'familyFund' => '28', 'icbf' => '30', 'sena' => '31', 'technicalInstitutes' => '33', 'esap' => '32'],
            ['01' => 'SUELDO'],
            $concepts,
            $contributions,
            $accounts,
        )))->lines($payments, $splits);
    }

    /**
     * @param  array<string, float|int>  $contributions
     */
    private function payment(
        string $concept = '01',
        float $earned = 1000,
        array $contributions = [],
        string $section = '16',
        string $salaryType = 'F',
        string $paymentType = 'F',
        string $project = '',
        string $program = '',
        string $source = '',
    ): PagoNomina {
        return new PagoNomina('5', '10', 'ANA RUIZ', $concept, $earned, array_map(floatval(...), $contributions), $section, '01', 'P', $salaryType, $paymentType, 'F', $project, $program, $source, '');
    }
}
