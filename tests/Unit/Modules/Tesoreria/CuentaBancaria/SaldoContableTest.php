<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CuentaBancaria;

use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use mysqli;
use mysqli_sql_exception;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * La cuenta 111005 (123-45) empieza con 1.000 en el comprobante inicial de 2018.
 */
final class SaldoContableTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_balance_is_the_opening_voucher_plus_the_active_movements_since_2018(): void
    {
        $con = $this->bank();
        $this->voucher($con, 5, 1, '2026-02-01', 500);
        $this->voucher($con, 6, 1, '2026-02-02', -200);
        // Lo que el Balance de prueba tampoco cuenta.
        $this->voucher($con, 6, 2, '2026-02-02', -200, status: '0');
        $this->voucher($con, 5, 2, '2017-06-01', 7000);
        $this->voucher($con, 7, 1, '2013-01-01', 7000);
        $this->voucher($con, 19, 1, '2026-02-02', 7000);
        $this->voucher($con, 104, 1, '2018-01-01', 7000);
        $con->query("INSERT INTO centrocosto (id_cc, entidad) VALUES ('05', 'N')");
        $this->voucher($con, 5, 3, '2026-02-02', 7000, costCenter: '05');

        $this->assertSame(['111005' => 1300.0], $this->funds()->of(['111005', '111006']));
        $this->assertSame(
            [['account' => '111005', 'number' => '123-45', 'balance' => 1300.0], ['account' => '111006', 'number' => '678', 'balance' => 0.0]],
            $this->funds()->withBalances([['account' => '111005', 'number' => '123-45'], ['account' => '111006', 'number' => '678']]),
        );
        $this->assertSame([], $this->funds()->withBalances([]));
        $this->assertSame(
            [['year' => '2026', 'debit' => 500.0, 'credit' => 200.0, 'vouchers' => 2], ['year' => '2018', 'debit' => 1000.0, 'credit' => 0.0, 'vouchers' => 1]],
            $this->funds()->byYear('111005'),
        );
    }

    public function test_without_the_nicsp_opening_type_the_opening_voucher_is_type_7(): void
    {
        $con = $this->bank();
        $con->query('DELETE FROM tipo_comprobante');
        $this->voucher($con, 7, 1, '2013-01-01', 40);

        $this->assertSame(['111005' => 40.0], $this->funds()->of(['111005']));
    }

    public function test_up_to_the_last_cent_can_be_paid(): void
    {
        $this->bank();

        $this->assertSame('', $this->funds()->refusal(['111005' => 1000.0], '2026-03-10'));
        $this->assertSame(
            'La cuenta bancaria 123-45 (111005) no tiene saldo contable para este comprobante: tiene en libros $1,000.00 y se necesitan $1,000.01. Registre primero los ingresos que falten o elija otra cuenta.',
            $this->funds()->refusal(['111005' => 1000.01], '2026-03-10'),
        );
        $this->assertStringContainsString('tiene en libros $0.00', $this->funds()->refusal(['111006' => 1.0], '2026-03-10'));
    }

    public function test_a_later_income_does_not_pay_and_a_later_payment_already_took_its_part(): void
    {
        $con = $this->bank();
        $this->voucher($con, 5, 1, '2026-04-01', 500);

        $this->assertStringContainsString('al 10/03/2026 tenía en libros $1,000.00', $this->funds()->refusal(['111005' => 1200.0], '2026-03-10'));
        $this->assertSame('', $this->funds()->refusal(['111005' => 1200.0], '2026-04-01'));

        $this->voucher($con, 6, 1, '2026-05-01', -1400);
        $this->assertStringContainsString('tiene en libros $100.00', $this->funds()->refusal(['111005' => 200.0], '2026-04-01'));
    }

    public function test_only_the_bank_accounts_with_money_going_out_are_checked(): void
    {
        $this->bank();
        $lines = [
            ComprobanteLine::of('240101', '900', '01', 'Por pagar', 9000, 0),
            ComprobanteLine::of('199001', '900', '01', 'Medio de pago', 0, 9000),
            ComprobanteLine::of('111006', '900', '01', 'Entra', 50, 0),
            ComprobanteLine::of('111005', '900', '01', 'Sale', 0, 700),
            ComprobanteLine::of('111005', '900', '02', 'Sale', 0, 400),
            ComprobanteLine::of('111005', '900', '02', 'Vuelve', 100, 0),
        ];

        $outgoing = SaldoContable::outgoing($lines);

        $this->assertEquals(['240101' => -9000.0, '199001' => 9000.0, '111006' => -50.0, '111005' => 1000.0], $outgoing);
        $this->assertSame('', $this->funds()->refusal($outgoing, '2026-03-10'));
    }

    public function test_when_editing_its_own_money_does_not_count_and_the_unchanged_is_not_checked(): void
    {
        $con = $this->bank();
        $this->voucher($con, 15, 3, '2026-03-10', -900);
        $own = new ComprobanteKey(15, 3);

        $this->assertStringContainsString('tiene en libros $100.00', $this->funds()->refusal(['111005' => 1000.0], '2026-03-10'));
        $this->assertSame('', $this->funds()->refusal(['111005' => 1000.0], '2026-03-10', $own));
        $this->assertStringContainsString('tiene en libros $1,000.00', $this->funds()->refusal(['111005' => 1000.5], '2026-03-10', $own));

        // Uno viejo sin saldo: se puede corregir si no saca más, ni antes, ni de otra cuenta.
        $this->voucher($con, 15, 4, '2026-03-10', -5000);
        $old = new ComprobanteKey(15, 4);
        $this->assertSame('', $this->funds()->refusal(['111005' => 5000.0], '2026-03-11', $old));
        $this->assertNotSame('', $this->funds()->refusal(['111005' => 5000.0], '2026-03-09', $old));
        $this->assertNotSame('', $this->funds()->refusal(['111005' => 5000.01], '2026-03-10', $old));
        $this->assertNotSame('', $this->funds()->refusal(['111006' => 5000.0], '2026-03-10', $old));
    }

    public function test_the_account_is_held_until_the_payment_ends_so_two_cannot_spend_the_same_balance(): void
    {
        $con = $this->bank();
        $other = new mysqli((string) getenv('PROPERTY_TAX_TEST_DB_HOST'), (string) getenv('PROPERTY_TAX_TEST_DB_USER'), (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'), (string) $this->database, (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306));
        $other->query('SET SESSION innodb_lock_wait_timeout = 1');

        $con->begin_transaction();
        $this->assertSame('', $this->funds()->refusalToSave($con, ['111005' => 800.0], '2026-03-10'));
        $other->begin_transaction();
        // Lee antes de esperar: aun así debe ver el pago que se confirme después.
        $other->query('SELECT * FROM comprobante_det')->fetch_all();
        try {
            $this->funds()->refusalToSave($other, ['111005' => 800.0], '2026-03-10');
            $this->fail('El segundo pago no esperó al primero.');
        } catch (mysqli_sql_exception $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        }
        $this->voucher($con, 6, 1, '2026-03-10', -800);
        $con->commit();

        $this->assertStringContainsString('tiene en libros $200.00', $this->funds()->refusalToSave($other, ['111005' => 800.0], '2026-03-10'));
        $other->rollback();
        $other->close();
    }

    private function funds(): SaldoContable
    {
        return new SaldoContable($this->throwawayConnection());
    }

    private function bank(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, ncuentaban VARCHAR(50) NOT NULL)');
        $con->query("INSERT INTO tesobancosctas VALUES ('111005', '123-45'), ('111006', '678')");
        $this->seedBankFunds($con, ['111005'], 1000);

        return $con;
    }

    /**
     * @param  float  $value  lo que entra a la cuenta 111005; negativo si sale
     */
    private function voucher(mysqli $con, int $type, int $number, string $date, float $value, string $status = '1', string $costCenter = '01'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, estado) VALUES ({$number}, {$type}, '{$date}', '{$status}')");
        $con->query('INSERT INTO comprobante_det (cuenta, valdebito, valcredito, tipo_comp, numerotipo, centrocosto) VALUES (\'111005\', '.max($value, 0).', '.max(-$value, 0).", {$type}, {$number}, '{$costCenter}')");
    }
}
