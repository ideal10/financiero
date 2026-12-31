<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\BalancePruebaTerceros;

use Modules\Contabilidad\BalancePrueba\BalancePruebaCriteria;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosCalculator;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosEntry;
use Modules\Contabilidad\BalancePruebaTerceros\BalancePruebaTercerosResult;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-balanceportercero.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change. The
 * account rows are the trial balance's (see TrialBalanceCalculatorTest).
 */
final class BalancePruebaTercerosCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string TAX = '410507001';

    public function test_it_reads_the_active_levels(): void
    {
        $this->assertSame([1 => 1, 2 => 2, 3 => 4, 4 => 6, 5 => 9], (new BalancePruebaTercerosCalculator($this->database()))->levels());
    }

    public function test_it_lists_the_trial_balance_with_the_third_parties_under_each_account_at_the_report_level(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'));

        $this->assertSame([
            ['1', 'ACTIVOS', 1300.0, 400.0, 0.0, 1700.0],
            ['11', 'EFECTIVO', 1300.0, 400.0, 0.0, 1700.0],
            ['1110', 'DEPOSITOS', 1300.0, 400.0, 0.0, 1700.0],
            ['111005', 'CUENTA CORRIENTE', 1300.0, 400.0, 0.0, 1700.0],
            ['111005001', 'BANCO UNO', 1300.0, 400.0, 0.0, 1700.0],
            ['1001', 'ANA MARIA PEREZ', 0.0, 250.0, 0.0, 0.0],
            ['2002', 'EMPRESA SAS', 0.0, 150.0, 0.0, 0.0],
            ['4', 'INGRESOS', -1300.0, 0.0, 400.0, -1700.0],
            ['41', 'INGRESOS FISCALES', -1300.0, 0.0, 400.0, -1700.0],
            ['4105', 'IMPUESTOS', -1300.0, 0.0, 400.0, -1700.0],
            ['410507', 'PREDIAL', -1300.0, 0.0, 400.0, -1700.0],
            ['410507001', 'PREDIAL UNIFICADO', -1300.0, 0.0, 400.0, -1700.0],
            ['1001', 'ANA MARIA PEREZ', 0.0, 0.0, 250.0, 0.0],
            ['2002', 'EMPRESA SAS', 0.0, 0.0, 150.0, 0.0],
        ], $this->rows($result));
        $this->assertSame([0.0, 400.0, 400.0, 0.0], [$result->balance->totalOpeningBalance, $result->balance->totalDebits, $result->balance->totalCredits, $result->balance->totalClosingBalance], 'The third parties are not in the totals.');
    }

    public function test_only_the_accounts_at_the_report_level_list_third_parties_and_only_with_that_exact_code(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(4, '2026-03-01', '2026-03-31'));

        $this->assertSame(['1', '11', '1110', '111005', '4', '41', '4105', '410507'], array_column($this->rows($result), 0), 'No voucher line is on a 6 digit account.');
    }

    public function test_the_third_parties_count_the_voucher_types_the_account_row_leaves_out_but_not_101_to_103(): void
    {
        $con = $this->database();
        foreach ([7, 13, 19, 100, 104] as $number => $type) {
            $this->voucher($con, $type, $number + 1, '2026-03-20', [[self::BANK, '3003', 10, 0], [self::TAX, '3003', 0, 10]]);
        }
        foreach ([101, 102, 103] as $number => $type) {
            $this->voucher($con, $type, $number + 1, '2026-03-20', [[self::BANK, '4004', 10, 0], [self::TAX, '4004', 0, 10]]);
        }

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);

        $this->assertSame(['1001' => 250.0, '2002' => 150.0, '3003' => 50.0], $this->debitsByThirdParty($result, self::BANK));
        $this->assertSame(400.0, $this->line($result, self::BANK)?->debits, 'The account row keeps the trial balance rules.');
    }

    public function test_the_third_parties_count_negative_lines_the_account_row_leaves_out(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 60, '2026-03-12', [[self::BANK, '1001', -50, 0], [self::TAX, '1001', 0, -50]]);

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);

        $this->assertSame(['1001' => 200.0, '2002' => 150.0], $this->debitsByThirdParty($result, self::BANK));
        $this->assertSame(400.0, $this->line($result, self::BANK)?->debits);
    }

    public function test_the_closing_vouchers_never_count_in_the_account_rows_and_reversals_are_never_left_out(): void
    {
        $con = $this->database();
        $this->voucher($con, 13, 1, '2026-03-31', [[self::TAX, '1001', 400, 0], [self::BANK, '1001', 0, 400]]);
        $this->voucher($con, 2005, 2, '2026-03-20', [[self::BANK, '2002', 0, 150], [self::TAX, '2002', 150, 0]]);

        $line = $this->line($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', includeClosing: true, withoutReversals: true), $con), self::BANK);

        $this->assertSame([400.0, 150.0], [$line?->debits, $line?->credits], 'The legacy screen had neither Cierre nor Sin reversión.');
    }

    public function test_the_cost_centers_filter_the_third_parties_too(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31', costCenters: ['02']));

        $this->assertSame(['2002' => 150.0], $this->debitsByThirdParty($result, self::BANK));
        $this->assertSame(150.0, $this->line($result, self::BANK)?->debits);
    }

    public function test_the_third_parties_leave_out_annulled_vouchers_and_other_periods(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 90, '2026-04-01', [[self::BANK, '1001', 70, 0], [self::TAX, '1001', 0, 70]]);

        $this->assertSame(['1001' => 250.0, '2002' => 150.0], $this->debitsByThirdParty($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), self::BANK));
    }

    public function test_an_account_with_only_an_opening_balance_lists_no_third_parties(): void
    {
        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-04-01', '2026-04-30'));

        $this->assertSame([1700.0, 0.0], [$this->line($result, self::BANK)?->openingBalance, $this->line($result, self::BANK)?->debits]);
        $this->assertSame([], $this->debitsByThirdParty($result, self::BANK));
    }

    public function test_the_third_parties_follow_their_date_and_on_the_same_date_their_document(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 92, '2026-03-02', [[self::BANK, '9002', 5, 0], [self::TAX, '9002', 0, 5]]);
        $this->voucher($con, 5, 93, '2026-03-02', [[self::BANK, '9001', 5, 0], [self::TAX, '9001', 0, 5]]);

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);
        $line = $this->line($result, self::BANK);

        $this->assertSame(['9001', '9002', '1001', '2002'], array_map(fn (BalancePruebaTercerosEntry $entry): string => $entry->thirdParty, $line === null ? [] : $result->thirdPartiesOf($line)));
    }

    public function test_a_third_party_goes_by_its_first_date_in_the_account(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 95, '2026-03-30', [[self::BANK, '9001', 5, 0], [self::TAX, '9001', 0, 5]]);
        $this->voucher($con, 5, 96, '2026-03-02', [[self::BANK, '9001', 5, 0]]);

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);
        $order = fn (string $account): array => array_map(
            fn (BalancePruebaTercerosEntry $entry): string => $entry->thirdParty,
            ($line = $this->line($result, $account)) === null ? [] : $result->thirdPartiesOf($line),
        );

        $this->assertSame(['9001', '1001', '2002'], $order(self::BANK));
        $this->assertSame(['1001', '2002', '9001'], $order(self::TAX));
    }

    public function test_an_account_the_balance_does_not_show_between_the_others_lists_no_third_parties(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 97, '2026-03-15', [['222222222', '1001', 5, 0], ['222222', '1001', 0, 5]]);

        $result = $this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con);

        $this->assertNull($this->line($result, '222222222'));
        $this->assertSame([self::BANK, self::TAX], array_map(strval(...), array_keys($result->thirdParties)));
    }

    public function test_a_third_party_without_a_record_has_no_name(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 91, '2026-03-25', [[self::BANK, '9999', 5, 0], [self::TAX, '9999', 0, 5]]);

        $entries = $this->entries($this->calculate(new BalancePruebaCriteria(5, '2026-03-01', '2026-03-31'), $con), self::BANK);

        $this->assertSame(['9999', ''], [$entries['9999']->thirdParty, $entries['9999']->thirdPartyName]);
    }

    private function calculate(BalancePruebaCriteria $criteria, ?mysqli $con = null): BalancePruebaTercerosResult
    {
        return (new BalancePruebaTercerosCalculator($con ?? $this->database()))->calculate($criteria);
    }

    private function line(BalancePruebaTercerosResult $result, string $code): ?BalancePruebaLine
    {
        foreach ($result->balance->lines as $line) {
            if ($line->accountCode === $code) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @return array<string, BalancePruebaTercerosEntry>
     */
    private function entries(BalancePruebaTercerosResult $result, string $code): array
    {
        $line = $this->line($result, $code);
        $entries = [];
        foreach ($line === null ? [] : $result->thirdPartiesOf($line) as $entry) {
            $entries[$entry->thirdParty] = $entry;
        }
        ksort($entries, SORT_STRING);

        return $entries;
    }

    /**
     * @return array<string, float>
     */
    private function debitsByThirdParty(BalancePruebaTercerosResult $result, string $code): array
    {
        return array_map(fn (BalancePruebaTercerosEntry $entry): float => $entry->debits, $this->entries($result, $code));
    }

    /**
     * @return list<array{0: string, 1: string, 2: float, 3: float, 4: float, 5: float}>
     */
    private function rows(BalancePruebaTercerosResult $result): array
    {
        return array_map(fn (BalancePruebaLine $line): array => [$line->accountCode, $line->accountName, $line->openingBalance, $line->debits, $line->credits, $line->closingBalance], $result->rows());
    }

    /**
     * @param  list<array{0: string, 1: string, 2: float|int, 3: float|int, 4?: string}>  $lines  account, third party, debit, credit, cost center
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', '', 0, 0, 0, 0, '{$status}')");
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, ?, ?, '', '', ?, ?, 'S', ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $costCenter = $line[4] ?? '01';
            $year = substr($date, 0, 4);
            $statement->bind_param('ssssddsii', $idComp, $line[0], $line[1], $costCenter, $line[2], $line[3], $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * The trial balance's chart and vouchers (an opening voucher, a February
     * receipt, two March receipts of two third parties and cost centers, and
     * an annulled one) and two third parties.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);

        $con->query('CREATE TABLE nivelesctas (id_nivel INT, digitos INT, estado VARCHAR(1), nombre VARCHAR(20), posiciones INT)');
        $con->query("INSERT INTO nivelesctas VALUES (1, 1, 'S', '', 1), (2, 1, 'S', '', 2), (3, 2, 'S', '', 4), (4, 2, 'S', '', 6), (5, 3, 'S', '', 9), (6, 3, 'N', '', 12)");
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) PRIMARY KEY, nombre VARCHAR(400), naturaleza VARCHAR(10), centrocosto VARCHAR(1), tercero VARCHAR(1), tipo VARCHAR(10), estado VARCHAR(1))');
        $con->query("INSERT INTO cuentasnicsp VALUES
            ('1', 'ACTIVOS', '', '', '', 'Mayor', 'S'), ('11', 'EFECTIVO', '', '', '', 'Mayor', 'S'), ('1110', 'DEPOSITOS', '', '', '', 'Mayor', 'S'),
            ('111005', 'CUENTA CORRIENTE', '', '', '', 'Mayor', 'S'), ('111005001', 'BANCO UNO', '', '', '', 'Auxiliar', 'S'),
            ('4', 'INGRESOS', '', '', '', 'Mayor', 'S'), ('41', 'INGRESOS FISCALES', '', '', '', 'Mayor', 'S'), ('4105', 'IMPUESTOS', '', '', '', 'Mayor', 'S'),
            ('410507', 'PREDIAL', '', '', '', 'Mayor', 'S'), ('410507001', 'PREDIAL UNIFICADO', '', '', '', 'Auxiliar', 'S')");
        $con->query('CREATE TABLE tipo_comprobante (codigo INT, nombre VARCHAR(50))');
        $con->query("INSERT INTO tipo_comprobante VALUES (5, 'Recibo'), (13, 'Cierre'), (102, 'Saldo inicial')");
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2), nombre VARCHAR(50), estado VARCHAR(1), entidad VARCHAR(1))');
        $con->query("INSERT INTO centrocosto VALUES ('01', 'Central', 'S', 'S'), ('02', 'Salud', 'S', 'S'), ('05', 'Concejo', 'S', 'N')");
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('1001', 'ANA', 'MARIA', 'PEREZ', '', ''), ('2002', '', '', '', '', 'EMPRESA SAS')");

        $this->voucher($con, 102, 1, '2018-01-01', [[self::BANK, '', 1000, 0], [self::TAX, '', 0, 1000]]);
        $this->voucher($con, 5, 1, '2026-02-10', [[self::BANK, '1001', 300, 0], [self::TAX, '1001', 0, 300]]);
        $this->voucher($con, 5, 2, '2026-03-10', [[self::BANK, '1001', 250, 0], [self::TAX, '1001', 0, 250]]);
        $this->voucher($con, 5, 3, '2026-03-11', [[self::BANK, '2002', 150, 0, '02'], [self::TAX, '2002', 0, 150, '02']]);
        $this->voucher($con, 5, 4, '2026-03-12', [[self::BANK, '1001', 999, 0], [self::TAX, '1001', 0, 999]], '0');

        return $con;
    }
}
