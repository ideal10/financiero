<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\Voucher;

use App\Accounting\ClosedPeriod;
use App\Accounting\Voucher\InvalidVoucherWrite;
use App\Accounting\Voucher\LegacyVoucherDrafts;
use App\Accounting\Voucher\VoucherChangeRules;
use App\Accounting\Voucher\VoucherKey;
use App\Accounting\Voucher\VoucherLine;
use App\Accounting\Voucher\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The legacy helpers build a voucher line by line and write it, checked,
 * once complete.
 */
final class LegacyVoucherDraftsTest extends TestCase
{
    use ThrowawayDatabase;

    protected function setUp(): void
    {
        LegacyVoucherDrafts::reset();
    }

    public function test_the_lines_of_a_concept_go_to_the_debit_or_credit_side_and_the_voucher_is_written_once(): void
    {
        $con = $this->database();
        $key = new VoucherKey(17, 40);

        LegacyVoucherDrafts::open($key, '2026-03-10', 'EGRESO NOMINA');
        $draft = LegacyVoucherDrafts::get($key);
        $draft->addByConcept([['cuenta' => '250501', 'debito' => 'S'], ['cuenta' => '111005', 'debito' => 'N']], '01', 1500.5, '900', 'Pago nomina', ['warehouse_location' => '3', 'cadastral_code' => '1098']);

        $this->assertSame([], $con->query('SELECT * FROM comprobante_cab')->fetch_all(), 'Nothing is written before the voucher is saved.');

        $result = LegacyVoucherDrafts::saveForUser($key, $con, '1001');

        $this->assertSame(['status' => true, 'msg' => ''], $result);
        $this->assertSame([['17', '40', '2026-03-10', 'EGRESO NOMINA', '0', '1500.5', '1500.5', '1']], $con->query('SELECT tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([
            ['17 40', '250501', '900', '01', 'Pago nomina', '1500.5', '0', '2026', '3', '1098'],
            ['17 40', '111005', '900', '01', 'Pago nomina', '0', '1500.5', '2026', '3', '1098'],
        ], $con->query('SELECT id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito, vigencia, bodega_ubicacion, cedula_catastral FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_a_replacing_voucher_rewrites_the_stored_one(): void
    {
        $con = $this->database();
        $key = new VoucherKey(4, 7);
        LegacyVoucherDrafts::open($key, '2026-03-10', 'ANTES');
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('2', '900', '01', 'A', '0', '5'));
        LegacyVoucherDrafts::save($key, $con, $this->guard($con));

        LegacyVoucherDrafts::open($key, '2026-03-11', 'DESPUES', replaces: true);
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('3', '900', '01', 'B', '9', '0'));
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('4', '900', '01', 'B', '0', '9'));
        LegacyVoucherDrafts::save($key, $con, $this->guard($con));

        $this->assertSame([['2026-03-11', 'DESPUES']], $con->query('SELECT fecha, concepto FROM comprobante_cab')->fetch_all());
        $this->assertSame([['3'], ['4']], $con->query('SELECT cuenta FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_an_unbalanced_voucher_is_refused_with_the_message_to_show_and_forgotten(): void
    {
        $con = $this->database();
        $key = new VoucherKey(87, 3);
        LegacyVoucherDrafts::open($key, '2026-03-10', 'DECLARACION');
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));

        $this->assertSame(['status' => false, 'msg' => VoucherChangeRules::UNBALANCED], LegacyVoucherDrafts::saveForUser($key, $con, '1001'));
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);

        $this->expectExceptionObject(new InvalidVoucherWrite(LegacyVoucherDrafts::NOT_OPENED));
        LegacyVoucherDrafts::get($key);
    }

    public function test_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $key = new VoucherKey(88, 3);
        LegacyVoucherDrafts::open($key, '2025-12-31', 'RECIBO');
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('2', '900', '01', 'A', '0', '5'));

        $this->assertSame(['status' => false, 'msg' => WriteGuard::CLOSED_PERIOD], LegacyVoucherDrafts::saveForUser($key, $con, '1001'));
    }

    public function test_every_open_voucher_is_written_in_the_callers_transaction_or_none(): void
    {
        $con = $this->database();
        foreach ([1, 2] as $number) {
            $key = new VoucherKey(17, $number);
            LegacyVoucherDrafts::open($key, '2026-03-10', "EGRESO {$number}");
            LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));
            LegacyVoucherDrafts::get($key)->add(new VoucherLine('2', '900', '01', 'A', '0', $number === 1 ? '5' : '4'));
        }

        $con->begin_transaction();
        try {
            LegacyVoucherDrafts::saveAll($con, $this->guard($con));
            $this->fail('The unbalanced second voucher should have been refused.');
        } catch (InvalidVoucherWrite $e) {
            $con->rollback();
            $this->assertSame(VoucherChangeRules::UNBALANCED, $e->getMessage());
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
        $this->expectExceptionObject(new InvalidVoucherWrite(LegacyVoucherDrafts::NOT_OPENED));
        LegacyVoucherDrafts::get(new VoucherKey(17, 1));
    }

    public function test_saving_all_writes_them_in_the_order_they_were_opened(): void
    {
        $con = $this->database();
        foreach ([9, 4] as $number) {
            $key = new VoucherKey(4, $number);
            LegacyVoucherDrafts::open($key, '2026-03-10', 'CAUSACION');
            LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));
            LegacyVoucherDrafts::get($key)->add(new VoucherLine('2', '900', '01', 'A', '0', '5'));
        }

        $stored = LegacyVoucherDrafts::saveAll($con, $this->guard($con));

        $this->assertSame([9, 4], array_map(static fn ($voucher): int => $voucher->key->number, $stored));
        $this->assertSame([['9'], ['4']], $con->query('SELECT numerotipo FROM comprobante_cab ORDER BY id_comp')->fetch_all());
    }

    public function test_a_forgotten_voucher_is_not_written(): void
    {
        $key = new VoucherKey(4, 1);
        LegacyVoucherDrafts::open($key, '2026-03-10', 'CAUSACION');
        LegacyVoucherDrafts::forget($key);

        $this->assertSame([], LegacyVoucherDrafts::saveAll($this->database(), WriteGuard::amsElectronicPayment()));
    }

    public function test_annulling_sets_the_header_and_lines_to_zero_and_a_document_without_voucher_passes(): void
    {
        $con = $this->database();
        $key = new VoucherKey(88, 5);
        LegacyVoucherDrafts::open($key, '2026-03-10', 'RECIBO');
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('2', '900', '01', 'A', '0', '5'));
        LegacyVoucherDrafts::save($key, $con, $this->guard($con));

        $this->assertSame(['status' => true, 'msg' => ''], LegacyVoucherDrafts::annulForUser($key, $con, '1001'));
        $this->assertSame([['0', '5']], $con->query('SELECT estado, total_debito FROM comprobante_cab')->fetch_all());
        $this->assertSame([['0', '5', '0'], ['0', '0', '5']], $con->query('SELECT estado, valdebito, valcredito FROM comprobante_det ORDER BY id_det')->fetch_all());

        $this->assertSame(['status' => true, 'msg' => ''], LegacyVoucherDrafts::annulForUser(new VoucherKey(88, 6), $con, '1001'));
    }

    public function test_annulling_in_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $key = new VoucherKey(87, 5);
        LegacyVoucherDrafts::open($key, '2026-03-10', 'DECLARACION');
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('1', '900', '01', 'A', '5', '0'));
        LegacyVoucherDrafts::get($key)->add(new VoucherLine('2', '900', '01', 'A', '0', '5'));
        LegacyVoucherDrafts::save($key, $con, $this->guard($con));
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");

        $this->assertSame(['status' => false, 'msg' => WriteGuard::CLOSED_PERIOD], LegacyVoucherDrafts::annulForUser($key, $con, '1001'));
        $this->assertSame('1', $con->query('SELECT estado FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_lines_cannot_be_added_to_a_voucher_that_was_not_opened(): void
    {
        $this->expectExceptionObject(new InvalidVoucherWrite(LegacyVoucherDrafts::NOT_OPENED));

        LegacyVoucherDrafts::get(new VoucherKey(17, 99));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new ClosedPeriod($con), '1001');
    }

    /**
     * The voucher tables, with user 1001 allowed to change documents dated
     * from 2026.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1001', '2026-01-01')");

        return $con;
    }
}
