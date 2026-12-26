<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaCalculator;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaLine;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCalculator;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-buscaconciliacion.php, quirks included,
 * except for the reconciliation's balances and difference, which are the
 * ones the Conciliación bancaria screen works out; each quirk has its own
 * test so a later fix is a deliberate change.
 */
final class ConciliacionBancariaCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK_A = '111005001';

    private const string BANK_B = '111005002';

    private const string SUPPLIERS = '240101001';

    public function test_the_bank_accounts_with_their_reconciliation_book_balance_and_statement(): void
    {
        $this->assertSame([
            [self::BANK_A, 'Banco A', 1000.0, 1000.0, 0.0, 1000.0, 'reconciled', 'extracto_a.pdf'],
            [self::BANK_B, 'Banco B', 0.0, 0.0, 0.0, 400.0, 'not_reconciled', ''],
        ], $this->rows($this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'))));
    }

    public function test_only_detail_accounts_under_1110_are_listed_inactive_ones_included(): void
    {
        $con = $this->database();
        $this->account($con, '111006001', 'Inactiva', 'auxiliar', 'N');
        $this->account($con, '1110', 'Mayor', 'Mayor');
        $this->account($con, '112005001', 'Otra', 'Auxiliar');
        foreach (['111006001', '1110', '112005001'] as $index => $account) {
            $this->voucher($con, 5, 100 + $index, '2026-10-05', [[$account, 50, 0]]);
        }

        $accounts = array_map(fn (ConciliacionBancariaLine $line): string => $line->account, $this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con));

        $this->assertSame([self::BANK_A, self::BANK_B, '111006001'], $accounts);
    }

    public function test_an_account_with_no_book_balance_and_no_movement_is_left_out_even_when_reconciled(): void
    {
        $con = $this->database();
        $this->account($con, '111005003', 'Banco C', 'Auxiliar');
        $this->reconciliation($con, '111005003', 10, 10, '2026-10-01', '2026-10-31');

        $accounts = array_map(fn (ConciliacionBancariaLine $line): string => $line->account, $this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con));

        $this->assertNotContains('111005003', $accounts);
    }

    public function test_an_account_that_moved_back_to_zero_in_the_period_is_listed(): void
    {
        $con = $this->database();
        $this->account($con, '111005003', 'Banco C', 'Auxiliar');
        $this->voucher($con, 5, 50, '2026-10-10', [['111005003', 300, 0]]);
        $this->voucher($con, 6, 51, '2026-10-11', [['111005003', 0, 300]]);

        $line = $this->find($this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con), '111005003');

        $this->assertSame(0.0, $line->bookBalance);
    }

    public function test_the_book_balance_runs_from_the_beginning_of_time_to_the_end_of_the_period(): void
    {
        $lines = $this->calculate(new ConciliacionBancariaCriteria('2026-09-01', '2026-09-30'));

        $this->assertSame(600.0, $this->find($lines, self::BANK_A)->bookBalance);
        $this->assertNull($this->find($lines, self::BANK_B));
    }

    public function test_annulled_vouchers_do_not_count_but_lines_of_any_status_do(): void
    {
        $con = $this->database();
        $this->voucher($con, 5, 60, '2026-10-20', [[self::BANK_B, 1000, 0]], status: '0');
        $this->voucher($con, 5, 61, '2026-10-20', [[self::BANK_B, 25, 0]], lineStatus: 'N');

        $this->assertSame(425.0, $this->find($this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con), self::BANK_B)->bookBalance);
    }

    public function test_the_reconciliation_and_the_statement_must_be_of_exactly_the_period(): void
    {
        $line = $this->find($this->calculate(new ConciliacionBancariaCriteria('2026-10-02', '2026-10-31')), self::BANK_A);

        $this->assertSame(['not_reconciled', ''], [$line->status->value, $line->statementFile]);
    }

    public function test_an_annulled_statement_is_not_linked(): void
    {
        $con = $this->database();
        $con->query("UPDATE cont_extractos_conciliacion SET estado = 'N'");

        $this->assertSame('', $this->find($this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con), self::BANK_A)->statementFile);
    }

    public function test_a_reconciliation_with_a_difference_is_in_progress(): void
    {
        $con = $this->database();
        $this->reconciliation($con, self::BANK_B, 550.5, 0, '2026-10-01', '2026-10-31');
        $this->reconcile($con, self::BANK_B, '5 2', '2026-10-01', '2026-10-31');

        $line = $this->find($this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con), self::BANK_B);

        $this->assertSame(['in_progress', 550.5, 400.0, 150.5], [$line->status->value, $line->statementBalance, $line->calculatedBalance, $line->difference]);
    }

    public function test_the_difference_is_the_one_the_reconciliation_works_out_now_not_the_saved_one(): void
    {
        $con = $this->database();
        /* Saved matching, with the October deposit checked. */
        $this->reconciliation($con, self::BANK_B, 400, 400, '2026-10-01', '2026-10-31');
        $this->reconcile($con, self::BANK_B, '5 2', '2026-10-01', '2026-10-31');
        $this->assertSame([400.0, 0.0, 'reconciled'], $this->calculatedDifferenceAndStatus($con, self::BANK_B));

        /* Then a 250 payment of the period, not checked: the bank does not have it yet, the statement should still say 400. */
        $this->voucher($con, 6, 70, '2026-10-25', [[self::BANK_B, 0, 250], [self::SUPPLIERS, 250, 0]]);
        $this->assertSame([400.0, 0.0, 'reconciled'], $this->calculatedDifferenceAndStatus($con, self::BANK_B));

        /* Checked as reconciled, the calculated balance is the book's 150 and the stored extractocalc (400) is ignored. */
        $this->reconcile($con, self::BANK_B, '6 70', '2026-10-01', '2026-10-31');
        $this->assertSame([150.0, 250.0, 'in_progress'], $this->calculatedDifferenceAndStatus($con, self::BANK_B));
    }

    public function test_the_difference_keeps_the_sign_and_tolerance_of_the_reconciliation(): void
    {
        $con = $this->database();
        $this->reconciliation($con, self::BANK_B, 400.75, 0, '2026-10-01', '2026-10-31');
        $this->reconcile($con, self::BANK_B, '5 2', '2026-10-01', '2026-10-31');
        $this->assertSame([400.0, 0.0, 'reconciled'], $this->calculatedDifferenceAndStatus($con, self::BANK_B));

        $con->query("UPDATE conciliacion_cab SET extractobanc = 399.5 WHERE cuenta = '".self::BANK_B."'");
        $this->assertSame([400.0, -0.5, 'in_progress'], $this->calculatedDifferenceAndStatus($con, self::BANK_B));
    }

    public function test_the_criteria_need_y_m_d_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ConciliacionBancariaCriteria('01/10/2026', '2026-10-31');
    }

    /**
     * @return list<ConciliacionBancariaLine>
     */
    private function calculate(ConciliacionBancariaCriteria $criteria, ?mysqli $con = null): array
    {
        $con ??= $this->database();

        return (new ConciliacionBancariaCalculator($this->throwawayConnection(), new ConciliacionCalculator($con)))->calculate($criteria);
    }

    /**
     * @return array{0: float, 1: float, 2: string}
     */
    private function calculatedDifferenceAndStatus(mysqli $con, string $account): array
    {
        $line = $this->find($this->calculate(new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), $con), $account);

        return [$line->calculatedBalance, $line->difference, $line->status->value];
    }

    /**
     * @param  list<ConciliacionBancariaLine>  $lines
     */
    private function find(array $lines, string $account): ?ConciliacionBancariaLine
    {
        foreach ($lines as $line) {
            if ($line->account === $account) {
                return $line;
            }
        }

        return null;
    }

    /**
     * @param  list<ConciliacionBancariaLine>  $lines
     * @return list<list<float|string>>
     */
    private function rows(array $lines): array
    {
        return array_map(fn (ConciliacionBancariaLine $line): array => [
            $line->account, $line->bankName, $line->statementBalance, $line->calculatedBalance,
            $line->difference, $line->bookBalance, $line->status->value, $line->statementFile,
        ], $lines);
    }

    private function account(mysqli $con, string $account, string $name, string $type, string $status = 'S'): void
    {
        $statement = $con->prepare('INSERT INTO cuentasnicsp (cuenta, nombre, tipo, estado) VALUES (?, ?, ?, ?)');
        $statement->bind_param('ssss', $account, $name, $type, $status);
        $statement->execute();
    }

    private function reconciliation(mysqli $con, string $account, float $statementBalance, float $calculatedBalance, string $from, string $to): void
    {
        $statement = $con->prepare("INSERT INTO conciliacion_cab (cuenta, extractobanc, extractocalc, diferencia, fecha, vigencia, periodo1, periodo2) VALUES (?, ?, ?, 0, ?, '2026', ?, ?)");
        $statement->bind_param('sddsss', $account, $statementBalance, $calculatedBalance, $to, $from, $to);
        $statement->execute();
    }

    private function reconcile(mysqli $con, string $account, string $voucher, string $from, string $to): void
    {
        $statement = $con->prepare("INSERT INTO conciliacion (id_comp, cuenta, id_det, valordeb, valorcred, fecha, vigencia, periodo1, periodo2) VALUES (?, ?, 0, 0, 0, ?, '2026', ?, ?)");
        $statement->bind_param('sssss', $voucher, $account, $to, $from, $to);
        $statement->execute();
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, array $lines, string $status = '1', string $lineStatus = 'S'): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, '', 0, 0, 0, 0, ?)");
        $statement->bind_param('iiss', $number, $type, $date, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, ?, ?, ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $year = substr($date, 0, 4);
            $statement->bind_param('ssddssii', $idComp, $line[0], $line[1], $line[2], $lineStatus, $year, $type, $number);
            $statement->execute();
        }
    }

    /**
     * Two bank accounts: A with 600 by 2025 and 400 more in October 2026,
     * reconciled for October with its statement uploaded; B with 400 in
     * October 2026 and no reconciliation.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(200) NOT NULL, naturaleza VARCHAR(10) NOT NULL DEFAULT \'\', centrocosto VARCHAR(2) NOT NULL DEFAULT \'\', tercero VARCHAR(2) NOT NULL DEFAULT \'\', tipo VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE conciliacion_cab (cuenta VARCHAR(10) NOT NULL, extractobanc DOUBLE NOT NULL, extractocalc DOUBLE NOT NULL, diferencia DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, id_conc DOUBLE NOT NULL AUTO_INCREMENT, PRIMARY KEY (id_conc))');
        $con->query('CREATE TABLE conciliacion (id_comp VARCHAR(20) NOT NULL, cuenta VARCHAR(10) NOT NULL, id_det DOUBLE NOT NULL, valordeb DOUBLE NOT NULL, valorcred DOUBLE NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, periodo1 DATE NOT NULL, periodo2 DATE NOT NULL, PRIMARY KEY (id_comp, cuenta, id_det))');
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, codigo VARCHAR(4) NOT NULL, id_cat INT NULL)');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(20), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(100), persona INT NOT NULL DEFAULT 2)');
        $con->query("CREATE TABLE cont_extractos_conciliacion (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(12) NOT NULL, archivo VARCHAR(100) NOT NULL, saldo DOUBLE NOT NULL, fechaini DATE NOT NULL, fechafin DATE NOT NULL, usuario VARCHAR(20) NOT NULL, creado DATE NOT NULL, estado ENUM('S','N') NOT NULL)");

        $this->account($con, self::BANK_B, 'Banco B', 'AUXILIAR');
        $this->account($con, self::BANK_A, 'Banco A', 'Auxiliar');
        $this->account($con, self::SUPPLIERS, 'Proveedores', 'Auxiliar');

        $this->voucher($con, 5, 1, '2025-03-10', [[self::BANK_A, 600, 0], [self::SUPPLIERS, 0, 600]]);
        $this->voucher($con, 5, 2, '2026-10-10', [[self::BANK_A, 400, 0], [self::BANK_B, 400, 0], [self::SUPPLIERS, 0, 800]]);

        $this->reconciliation($con, self::BANK_A, 1000, 1000, '2026-10-01', '2026-10-31');
        $this->reconcile($con, self::BANK_A, '5 1', '2026-10-01', '2026-10-31');
        $this->reconcile($con, self::BANK_A, '5 2', '2026-10-01', '2026-10-31');
        $con->query("INSERT INTO cont_extractos_conciliacion (cuenta, archivo, saldo, fechaini, fechafin, usuario, creado, estado) VALUES ('".self::BANK_A."', 'extracto_a.pdf', 1000, '2026-10-01', '2026-10-31', 'u', '2026-11-01', 'S')");

        return $con;
    }
}
