<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\CuentasConcepto;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionContable;
use Modules\Tesoreria\RetencionPago\RetencionDefiniciones;
use Modules\Tesoreria\RetencionPago\RetencionParametrizacionCheck;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Las retenciones leídas de la base, sus cuentas vigentes y el asiento de la
 * obligación.
 */
final class RetencionContableTest extends TestCase
{
    use ThrowawayDatabase;
    use WithholdingDefinitionTables;

    public function test_a_definition_is_read_with_its_lines_by_id_and_by_code(): void
    {
        $definitions = RetencionDefiniciones::forMysqli($this->database());

        $own = $definitions->byId('5');
        $this->assertEquals($own, $definitions->byCode('01'));
        $this->assertSame(['01 - ICA', true, true, false], [$own->label(), $own->isActive(), $own->isOwn(), $own->isForThirdParties()]);
        $this->assertSame([['10', '20', '', 100.0, '1.1.01', '1.2.1', '16']], array_map(fn ($line): array => [$line->causationConcept, $line->incomeConcept, $line->sgrConcept, $line->percentage, $line->account, $line->source, $line->section], $own->lines));
        $this->assertSame([91.0, 9.0], $definitions->byId('6')->percentages());
        $this->assertNull($definitions->byId('01x'));
        $this->assertNull($definitions->byCode('99'));
        $this->assertSame(['01', '02'], array_map(fn ($definition): string => $definition->code, $definitions->all()));
    }

    public function test_the_account_is_the_latest_active_one_in_force_on_the_date_for_the_wanted_side(): void
    {
        $con = $this->database();
        $this->withholdingAccount($con, 'RI', '20', '4200', false, '2026-04-01');
        $this->withholdingAccount($con, 'RI', '20', '4300', false, '2026-01-01', status: 'N');
        $this->withholdingAccount($con, 'RI', '20', '1384', true, '2026-02-01');
        $this->withholdingAccount($con, 'RI', '20', '4900', false, '2026-02-01', '02');
        $accounts = CuentasConcepto::forMysqli($con);

        $this->assertSame('4100', $accounts->find(CuentasConcepto::INCOME, '20', '01', '2026-03-10', debit: false));
        $this->assertSame('1384', $accounts->find(CuentasConcepto::INCOME, '20', '01', '2026-03-10', debit: true));
        $this->assertSame('4200', $accounts->find(CuentasConcepto::INCOME, '20', '01', '2026-04-01', debit: false));
        $this->assertSame('4900', $accounts->find(CuentasConcepto::INCOME, '20', '02', '2026-03-10', debit: true));
        $this->assertSame('', $accounts->find(CuentasConcepto::INCOME, '20', '02', '2026-03-10', debit: true, strict: true));
        $this->assertSame('', $accounts->find(CuentasConcepto::INCOME, '20', '01', '2021-12-31', debit: false));
        $this->assertSame('', $accounts->find(CuentasConcepto::INCOME, '', '01', '2026-03-10', debit: false));
    }

    public function test_an_order_credits_the_income_debits_the_payables_and_recognizes_the_own_income(): void
    {
        $lines = $this->lines($this->database(), [['5', 'ICA', 101.0], ['6', 'TURISMO', 50.0]]);

        $this->assertSame([
            ['4100', '01', 'Descuento ICA', 0.0, 101.0],
            ['2401', '01', 'Causacion HONORARIOS', 67.0, 0.0],
            ['2402', '01', 'Causacion MATERIALES', 34.0, 0.0],
            ['1305', '01', 'Descuento ICA', 0.0, 101.0],
            ['1305', '01', 'Descuento ICA', 101.0, 0.0],
            ['2407', '01', 'Descuento TURISMO', 0.0, 46.0],
            ['2408', '01', 'Descuento TURISMO', 0.0, 4.0],
            ['2401', '01', 'Causacion HONORARIOS', 33.0, 0.0],
            ['2402', '01', 'Causacion MATERIALES', 17.0, 0.0],
        ], $lines);
        $this->assertSame(array_sum(array_column($lines, 3)), array_sum(array_column($lines, 4)));
    }

    public function test_each_cost_center_posts_its_own_share(): void
    {
        $con = $this->database();
        $this->withholdingAccount($con, 'RI', '20', '4102', false, costCenter: '02');
        $this->withholdingAccount($con, 'RE', '10', '1302', true, costCenter: '02');

        $lines = $this->lines($con, [['5', 'ICA', 100.0]], [$this->rubro('2401', 600.0, '01'), $this->rubro('2402', 400.0, '02')]);

        $this->assertSame([['4100', '01', 60.0], ['4102', '02', 40.0]], array_values(array_map(fn (array $line): array => [$line[0], $line[1], $line[4]], array_filter($lines, fn (array $line): bool => str_starts_with($line[0], '41')))));
        foreach (['01', '02'] as $costCenter) {
            $own = array_filter($lines, fn (array $line): bool => $line[1] === $costCenter);
            $this->assertSame(array_sum(array_column($own, 3)), array_sum(array_column($own, 4)));
        }
    }

    public function test_without_funds_the_causation_is_debited_and_the_sgr_credited(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoretenciones_det SET conceptosgr = '30' WHERE codigo = '01'");
        $this->withholdingAccount($con, 'SR', '30', '1904', false);

        $lines = $this->lines($con, [['5', 'ICA', 100.0]], [$this->rubro('2401', 600.0, '01')], withFunds: false);

        $this->assertSame([['1305', 100.0, 0.0], ['4100', 0.0, 100.0], ['2401', 100.0, 0.0], ['1904', 0.0, 100.0]], array_map(fn (array $line): array => [$line[0], $line[3], $line[4]], $lines));

        $con->query("UPDATE tesoretenciones_det SET conceptosgr = '-1' WHERE codigo = '01'");
        $this->assertRefused(sprintf(RetencionContable::SGR_INCOMPLETE, '01 - ICA'), $con, [['5', 'ICA', 100.0]], withFunds: false);
    }

    public function test_it_refuses_what_it_cannot_post_complete(): void
    {
        $con = $this->database();

        $this->assertRefused(RetencionContable::ABOVE_ORDER, $con, [['5', 'ICA', 1000.5]]);
        $this->assertRefused('La retención X no existe.', $con, [['99', 'X', 1.0]]);
        $this->assertRefused('La retención 01 - ICA no se puede contabilizar: el concepto de ingreso 20 no tiene cuenta contable vigente al 31/12/2021 en el centro de costo 01.', $con, [['5', 'ICA', 1.0]], date: '2021-12-31');
        $con->query("UPDATE tesoretenciones_det SET porcentaje = 90 WHERE codigo = '01'");
        $this->assertRefused('Los porcentajes suman 90 y deben sumar 100.', $con, [['5', 'ICA', 1.0]]);
        $this->assertSame([], $this->lines($con, [['5', 'ICA', 0.0]]));
    }

    public function test_what_is_owed_to_the_third_party_is_what_the_order_credited(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoretenciones_det SET destino = IF(porcentaje = 91, 'D', 'M') WHERE codigo = '02'");
        $withholding = RetencionDefiniciones::forMysqli($con)->byId('6');
        $rubros = [$this->rubro('2401', 666.0, '01'), $this->rubro('2402', 334.0, '01')];
        $accounting = RetencionContable::forMysqli($con);

        $this->assertSame([['account' => '2407', 'cost_center' => '01', 'value' => 46.0], ['account' => '2408', 'cost_center' => '01', 'value' => 4.0]], $accounting->incomeShares($withholding, 50.0, $rubros, '2026-03-10'));
        $this->assertSame([['account' => '2408', 'cost_center' => '01', 'value' => 4.0]], $accounting->incomeShares($withholding, 50.0, $rubros, '2026-03-10', 'M'));
    }

    public function test_the_check_reads_the_catalogs(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO ccpetprogramarclasificadores (cuenta, clasificadores) VALUES ('1.1.01', '2')");
        $con->query('DELETE FROM ccpet_fuentes_cuipo');
        $this->withholdingAccount($con, 'RI', '77', '4177', false, status: 'N');
        $con->query("UPDATE tesoretenciones_det SET conceptoingreso = '77' WHERE codigo = '02' AND porcentaje = 9");

        $diagnoses = RetencionParametrizacionCheck::forMysqli($con)->diagnose(RetencionDefiniciones::forMysqli($con)->all());

        $this->assertSame(['La cuenta presupuestal 1.1.01 requiere cuenta clasificadora.'], $diagnoses['01']->errors);
        $this->assertSame(['La fuente 1.2.1 no existe en el catálogo de fuentes.'], $diagnoses['01']->warnings);
        $this->assertSame(['El concepto de ingreso 77 no existe o no tiene cuenta contable activa.'], $diagnoses['02']->errors);
    }

    /**
     * 01 ICA (id 5), propia; 02 TURISMO (id 6), de terceros en 91 % y 9 %.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createConceptAccountsTable($con);
        $this->createWithholdingDefinitionTables($con);
        $con->query('CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50) NOT NULL)');
        $con->query("INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2.1')");
        $con->query("INSERT INTO cuentasingresosccpetseleccionadas (codigo) VALUES ('1.1.01')");
        $this->defineWithholding($con, 5, '01', 'ICA', [['causation' => '10', 'income' => '20', 'account' => '1.1.01', 'source' => '1.2.1']], thirdParties: '0');
        $this->defineWithholding($con, 6, '02', 'TURISMO', [['income' => '21', 'percentage' => 91.0], ['income' => '22', 'percentage' => 9.0]]);
        $this->withholdingAccount($con, 'RE', '10', '1305', true);
        $this->withholdingAccount($con, 'RI', '20', '4100', false);
        $this->withholdingAccount($con, 'RI', '21', '2407', false);
        $this->withholdingAccount($con, 'RI', '22', '2408', false);

        return $con;
    }

    /**
     * @return array{account: string, name: string, value: float, cost_center: string}
     */
    private function rubro(string $account, float $value, string $costCenter): array
    {
        return ['account' => $account, 'name' => $account === '2401' ? 'HONORARIOS' : 'MATERIALES', 'value' => $value, 'cost_center' => $costCenter];
    }

    /**
     * @param  list<array{string, string, float}>  $withholdings  id, nombre y valor
     * @param  list<array{account: string, name: string, value: float, cost_center: string}>|null  $rubros
     * @return list<array{string, string, string, float, float}>
     */
    private function lines(mysqli $con, array $withholdings, ?array $rubros = null, string $date = '2026-03-10', bool $withFunds = true): array
    {
        return array_map(array_values(...), RetencionContable::forMysqli($con)->orderLines(
            $rubros ?? [$this->rubro('2401', 666.0, '01'), $this->rubro('2402', 334.0, '01')],
            array_map(fn (array $withholding): array => array_combine(['id', 'name', 'value'], $withholding), $withholdings),
            $date,
            $withFunds,
        ));
    }

    /**
     * @param  list<array{string, string, float}>  $withholdings
     */
    private function assertRefused(string $message, mysqli $con, array $withholdings, string $date = '2026-03-10', bool $withFunds = true): void
    {
        try {
            $this->lines($con, $withholdings, date: $date, withFunds: $withFunds);
            $this->fail('Se contabilizó: '.$message);
        } catch (InvalidRetencionPago $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }
}
