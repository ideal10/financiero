<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Chip;

use Modules\Contabilidad\Chip\ValidarCuentas\ValidacionCuentas;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Each legacy quirk of cont-validarcuentaschip.php that the calculator keeps.
 */
final class ValidacionCuentasTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_balances_the_period_and_lists_the_accounts_the_cgn_lacks(): void
    {
        $con = $this->validationDatabase();
        // Opening voucher of any date, previous movements from 2018 and the period.
        $this->voucher($con, 102, '2030-01-01', [['110501', 100, 0]]);
        $this->voucher($con, 1, '2017-12-31', [['110501', 1000, 0]]);
        $this->voucher($con, 1, '2025-06-01', [['110501', 10, 0]]);
        $this->voucher($con, 19, '2026-03-31', [['110501', 0, 4]]);
        $this->voucher($con, 1, '2026-01-15', [['113205', 5, 0]]);
        $this->voucher($con, 7, '2026-01-15', [['113205', 500, 0]]);

        $result = $this->validate(1, '10103');

        $rows = [];
        foreach ($result['lines'] as $line) {
            $rows[$line['account']] = [$line['name'], $line['opening'], $line['debit'], $line['credit'], $line['closing']];
        }
        $this->assertSame(['Caja', 110.0, 0.0, 4.0, 106.0], $rows['110501']);
        $this->assertSame(['ACTIVOS', 110.0, 5.0, 4.0, 111.0], $rows['1']);
        $this->assertSame([['account' => '113205', 'name' => 'Restringido']], $result['missing']);
        $this->assertSame([110.0, 5.0, 4.0, 111.0], array_values($result['totals']));
    }

    public function test_an_account_outside_the_chart_shows_only_with_opening_and_movements(): void
    {
        $con = $this->validationDatabase();
        $this->voucher($con, 1, '2026-01-15', [['119999', 55, 0], ['119998', 56, 0]]);
        $this->voucher($con, 102, '2018-01-01', [['119998', 0, 6], ['119997', 9, 0]]);

        $result = $this->validate(1, '10103');

        $accounts = array_column($result['lines'], 'account');
        $this->assertContains('119998', $accounts);
        $this->assertNotContains('119999', $accounts);
        $this->assertNotContains('119997', $accounts);
        // Hidden or not, they all add up into their parents.
        $this->assertSame([3.0, 111.0], [$result['lines'][0]['opening'], $result['lines'][0]['debit']]);
    }

    public function test_an_account_as_long_as_a_level_is_added_into_itself(): void
    {
        $con = $this->validationDatabase();
        $this->voucher($con, 1, '2026-01-15', [['1105', 10, 0]]);
        $this->voucher($con, 102, '2018-01-01', [['1105', 1, 0]]);

        $result = $this->validate(1, '10103');

        $rows = array_column($result['lines'], 'debit', 'account');
        $this->assertSame(20.0, $rows['1105']);
    }

    public function test_a_name_that_broke_the_legacy_sql_hides_its_account(): void
    {
        $con = $this->validationDatabase();
        $con->query("UPDATE cuentasnicsp SET nombre = 'Caja d''oro' WHERE cuenta = '110501'");
        $this->voucher($con, 1, '2026-01-15', [['110501', 10, 0]]);

        $this->assertNotContains('110501', array_column($this->validate(1, '10103')['lines'], 'account'));
    }

    public function test_lines_without_cost_center_do_not_count(): void
    {
        $con = $this->validationDatabase();
        $this->voucher($con, 1, '2026-01-15', [['110501', 10, 0]], null);

        $this->assertSame([], $this->validate(1, '10103')['lines']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validate(int $id, string $code): array
    {
        return (new ValidacionCuentas($this->throwawayConnection()))->of(2026, new PeriodoChip($id, $code, 'Ene-Mar'));
    }

    /**
     * @param  list<array{string, int|float, int|float}>  $lines
     */
    private function voucher(mysqli $con, int $type, string $date, array $lines, ?string $costCenter = '01'): void
    {
        $number = (int) $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0] + 1;
        $con->query("INSERT INTO comprobante_cab VALUES ({$type}, {$number}, '{$date}', '1')");
        $center = $costCenter === null ? 'NULL' : "'{$costCenter}'";
        foreach ($lines as [$account, $debit, $credit]) {
            $con->query("INSERT INTO comprobante_det VALUES ('{$account}', {$center}, {$debit}, {$credit}, {$type}, {$number})");
        }
    }

    private function validationDatabase(): mysqli
    {
        $con = $this->throwawayDatabase();
        foreach ([
            'CREATE TABLE nivelesctas (id_nivel INT, posiciones INT, estado VARCHAR(1))',
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(20), nombre VARCHAR(400), tipo VARCHAR(10), estado VARCHAR(1), naturaleza VARCHAR(10))',
            'CREATE TABLE chipcuentas (cuenta VARCHAR(10), nombre VARCHAR(250))',
            'CREATE TABLE tipo_comprobante (codigo INT)',
            'CREATE TABLE comprobante_cab (tipo_comp INT, numerotipo DOUBLE, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE comprobante_det (cuenta VARCHAR(10), centrocosto VARCHAR(2) NULL, valdebito DOUBLE, valcredito DOUBLE, tipo_comp INT, numerotipo DOUBLE)',
            "INSERT INTO nivelesctas VALUES (1, 1, 'S'), (2, 2, 'S'), (3, 4, 'S'), (4, 6, 'S'), (5, 9, 'S')",
            "INSERT INTO cuentasnicsp VALUES ('1', 'ACTIVOS', 'Mayor', 'S', 'DEBITO'), ('11', 'EFECTIVO', 'Mayor', 'S', 'DEBITO'), ('110501', 'Caja', 'Auxiliar', 'S', 'DEBITO'), ('113205', 'Restringido', 'Auxiliar', 'S', 'DEBITO')",
            "INSERT INTO chipcuentas VALUES ('110501', 'Caja')",
            'INSERT INTO tipo_comprobante VALUES (102)',
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
