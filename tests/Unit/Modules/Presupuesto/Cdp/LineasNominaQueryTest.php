<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\LineasNominaQuery;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use PHPUnit\Framework\TestCase;

final class LineasNominaQueryTest extends TestCase
{
    use CdpBasicoDatabase;
    use NominaCdpSeeds;

    public function test_it_adds_the_payments_of_a_contract_by_concept_and_reads_without_writing(): void
    {
        $this->payrollDatabase();
        $this->seedPayment(['devendias' => 600, 'saludemp' => 50]);
        $this->seedPayment(['devendias' => 400, 'saludemp' => 35]);
        $this->seedPayment(['tipopago' => '06', 'devendias' => 200, 'cedulanit' => '20', 'idfuncionario' => '6']);

        $lines = $this->query()->lines(668);

        $this->assertSame(
            [['ANA RUIZ PAZ', '01', 'SUELDO', 1000.0, self::SALARY_ACCOUNT], ['ANA RUIZ PAZ', 'S26', 'Aporte a salud', 85.0, self::HEALTH_ACCOUNT], ['LUIS DIAZ', '06', 'PRIMA DE SERVICIO', 200.0, self::BONUS_ACCOUNT]],
            array_map(static fn ($line): array => [$line->employeeName, $line->paymentCode, $line->paymentName, $line->value, $line->account], $lines),
        );
        $this->assertSame(0.0, (float) $this->db->table('humnomina_det')->sum('totaldev'));
    }

    public function test_the_salary_of_vacations_keeps_its_own_accrued_value(): void
    {
        $this->payrollDatabase();
        $this->seedPayment(['devendias' => 700, 'totaldev' => 0, 'detalle' => LineasNominaQuery::VACATION_SALARY]);
        $this->seedPayment(['devendias' => 300, 'totaldev' => 0]);

        $this->assertSame([300.0], array_column($this->query()->lines(668), 'value'));
    }

    public function test_a_concept_without_account_is_reported_instead_of_taking_an_account_without_concept(): void
    {
        $this->payrollDatabase();
        $this->seedPayment(['tipopago' => '40']);

        [$line] = $this->query()->lines(668);

        $this->assertSame('', $line->account);
        $this->assertStringContainsString('parametrizar la cuenta', $line->problem);
    }

    public function test_an_operating_line_gets_its_source_only_when_there_is_one(): void
    {
        $this->payrollDatabase();
        $this->seedPayment();
        $this->seedOperatingBudget(self::SALARY_ACCOUNT, self::SOURCE, 5000);
        $this->assertSame(self::SOURCE, $this->query()->lines(668)[0]->source);

        $this->seedModification('ccpet_adiciones', ['cuenta' => self::SALARY_ACCOUNT, 'fuente' => self::OTHER_SOURCE, 'valor' => 10]);
        $this->assertSame('', $this->query()->lines(668)[0]->source);
    }

    public function test_an_investment_line_keeps_the_payroll_source_only_if_its_project_has_it(): void
    {
        $this->payrollDatabase();
        $this->seedPayment(['ptto_salario' => 'I', 'bpin' => self::PROJECT, 'indicador_producto' => self::PROGRAM, 'fuente' => self::SOURCE]);
        $this->assertSame('', $this->query()->lines(668)[0]->source);

        $this->seedInvestmentBudget(self::SOURCE, 5000);
        [$line] = $this->query()->lines(668);
        $this->assertSame([self::SOURCE, self::PROJECT, self::PROGRAM, self::INVESTMENT_ACCOUNT], [$line->source, $line->project, $line->program, $line->account]);
    }

    public function test_the_rubros_bring_their_names_and_each_source_once_with_its_balance(): void
    {
        $this->payrollDatabase();
        $this->seedPayment();
        $this->seedOperatingBudget(self::SALARY_ACCOUNT, self::SOURCE, 5000);
        $this->seedModification('ccpet_adiciones', ['cuenta' => self::SALARY_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 100]);
        $this->seedCdpLine(['cuenta' => self::SALARY_ACCOUNT, 'fuente' => self::SOURCE, 'valor' => 1500]);

        $query = $this->query();
        $lines = $query->lines(668);
        $rubro = $query->rubros($lines, '2026')[$lines[0]->rubroKey()];

        $this->assertSame(['Sueldo básico', 'ADMINISTRACION CENTRAL'], [$rubro['account'], $rubro['budgetSection']]);
        $this->assertSame([['code' => self::SOURCE, 'name' => 'Libre destinación', 'balance' => 3600.0]], $rubro['sources']);
    }

    private function query(): LineasNominaQuery
    {
        return new LineasNominaQuery($this->db, new CdpBasicoCatalog($this->db), new SaldoRubroQuery($this->db));
    }
}
