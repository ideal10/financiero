<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The legacy helpers build a voucher line by line and write it, checked,
 * once complete.
 */
final class LegacyComprobanteDraftsTest extends TestCase
{
    use ThrowawayDatabase;

    protected function setUp(): void
    {
        LegacyComprobanteDrafts::reset();
    }

    public function test_the_lines_of_every_open_voucher_can_be_checked_before_writing(): void
    {
        $this->assertSame([], LegacyComprobanteDrafts::lines());

        foreach ([40, 41] as $number) {
            LegacyComprobanteDrafts::open(new ComprobanteKey(17, $number), '2026-03-10', 'EGRESO NOMINA')
                ->add(ComprobanteLine::of('111005', '900', '01', "Egreso {$number}", 0, $number));
        }

        $this->assertSame(['Egreso 40', 'Egreso 41'], array_column(LegacyComprobanteDrafts::lines(), 'detail'));
    }

    public function test_the_lines_of_a_concept_go_to_the_debit_or_credit_side_and_the_voucher_is_written_once(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(17, 40);

        LegacyComprobanteDrafts::open($key, '2026-03-10', 'EGRESO NOMINA');
        $draft = LegacyComprobanteDrafts::get($key);
        $draft->addByConcept([['cuenta' => '250501', 'debito' => 'S'], ['cuenta' => '111005', 'debito' => 'N']], '01', 1500.5, '900', 'Pago nomina', ['warehouse_location' => '3', 'cadastral_code' => '1098']);

        $this->assertSame([], $con->query('SELECT * FROM comprobante_cab')->fetch_all(), 'Nothing is written before the voucher is saved.');

        $result = LegacyComprobanteDrafts::saveForUser($key, $con, '1001');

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
        $key = new ComprobanteKey(4, 7);
        LegacyComprobanteDrafts::open($key, '2026-03-10', 'ANTES');
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('2', '900', '01', 'A', '0', '5'));
        LegacyComprobanteDrafts::save($key, $con, $this->guard($con));

        LegacyComprobanteDrafts::open($key, '2026-03-11', 'DESPUES', replaces: true);
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('3', '900', '01', 'B', '9', '0'));
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('4', '900', '01', 'B', '0', '9'));
        LegacyComprobanteDrafts::save($key, $con, $this->guard($con));

        $this->assertSame([['2026-03-11', 'DESPUES']], $con->query('SELECT fecha, concepto FROM comprobante_cab')->fetch_all());
        $this->assertSame([['3'], ['4']], $con->query('SELECT cuenta FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_an_unbalanced_voucher_is_refused_with_the_message_to_show_and_forgotten(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(87, 3);
        LegacyComprobanteDrafts::open($key, '2026-03-10', 'DECLARACION');
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));

        $this->assertSame(['status' => false, 'msg' => ComprobanteChangeRules::UNBALANCED], LegacyComprobanteDrafts::saveForUser($key, $con, '1001'));
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);

        $this->expectExceptionObject(new InvalidComprobanteWrite(LegacyComprobanteDrafts::NOT_OPENED));
        LegacyComprobanteDrafts::get($key);
    }

    public function test_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(88, 3);
        LegacyComprobanteDrafts::open($key, '2025-12-31', 'RECIBO');
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('2', '900', '01', 'A', '0', '5'));

        $this->assertSame(['status' => false, 'msg' => WriteGuard::CLOSED_PERIOD], LegacyComprobanteDrafts::saveForUser($key, $con, '1001'));
    }

    public function test_every_open_voucher_is_written_in_the_callers_transaction_or_none(): void
    {
        $con = $this->database();
        foreach ([1, 2] as $number) {
            $key = new ComprobanteKey(17, $number);
            LegacyComprobanteDrafts::open($key, '2026-03-10', "EGRESO {$number}");
            LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));
            LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('2', '900', '01', 'A', '0', $number === 1 ? '5' : '4'));
        }

        $con->begin_transaction();
        try {
            LegacyComprobanteDrafts::saveAll($con, $this->guard($con));
            $this->fail('The unbalanced second voucher should have been refused.');
        } catch (InvalidComprobanteWrite $e) {
            $con->rollback();
            $this->assertSame(ComprobanteChangeRules::UNBALANCED, $e->getMessage());
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
        $this->expectExceptionObject(new InvalidComprobanteWrite(LegacyComprobanteDrafts::NOT_OPENED));
        LegacyComprobanteDrafts::get(new ComprobanteKey(17, 1));
    }

    public function test_saving_all_writes_them_in_the_order_they_were_opened(): void
    {
        $con = $this->database();
        foreach ([9, 4] as $number) {
            $key = new ComprobanteKey(4, $number);
            LegacyComprobanteDrafts::open($key, '2026-03-10', 'CAUSACION');
            LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));
            LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('2', '900', '01', 'A', '0', '5'));
        }

        $stored = LegacyComprobanteDrafts::saveAll($con, $this->guard($con));

        $this->assertSame([9, 4], array_map(static fn ($voucher): int => $voucher->key->number, $stored));
        $this->assertSame([['9'], ['4']], $con->query('SELECT numerotipo FROM comprobante_cab ORDER BY id_comp')->fetch_all());
    }

    public function test_a_forgotten_voucher_is_not_written(): void
    {
        $key = new ComprobanteKey(4, 1);
        LegacyComprobanteDrafts::open($key, '2026-03-10', 'CAUSACION');
        LegacyComprobanteDrafts::forget($key);

        $this->assertSame([], LegacyComprobanteDrafts::saveAll($this->database(), WriteGuard::amsElectronicPayment()));
    }

    public function test_annulling_sets_the_header_and_lines_to_zero_and_a_document_without_voucher_passes(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(88, 5);
        LegacyComprobanteDrafts::open($key, '2026-03-10', 'RECIBO');
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('2', '900', '01', 'A', '0', '5'));
        LegacyComprobanteDrafts::save($key, $con, $this->guard($con));

        $this->assertSame(['status' => true, 'msg' => ''], LegacyComprobanteDrafts::annulForUser($key, $con, '1001'));
        $this->assertSame([['0', '5']], $con->query('SELECT estado, total_debito FROM comprobante_cab')->fetch_all());
        $this->assertSame([['0', '5', '0'], ['0', '0', '5']], $con->query('SELECT estado, valdebito, valcredito FROM comprobante_det ORDER BY id_det')->fetch_all());

        $this->assertSame(['status' => true, 'msg' => ''], LegacyComprobanteDrafts::annulForUser(new ComprobanteKey(88, 6), $con, '1001'));
    }

    public function test_reflecting_rewrites_the_voucher_and_annuls_it_when_the_document_is_annulled(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(10, 3039);
        $this->openTransfer($key, 'ANTES', 5.0);
        LegacyComprobanteDrafts::save($key, $con, $this->guard($con));

        $this->openTransfer($key, 'ACTIVO', 7.0);
        $this->assertSame(['status' => true, 'msg' => ''], LegacyComprobanteDrafts::reflectForUser($key, $con, '1001', true));
        $this->assertSame([['ACTIVO', '1']], $con->query('SELECT concepto, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([['7', '1'], ['0', '1']], $con->query('SELECT valdebito, estado FROM comprobante_det ORDER BY id_det')->fetch_all());

        $this->openTransfer($key, 'ANULADO', 7.0);
        $this->assertSame(['status' => true, 'msg' => ''], LegacyComprobanteDrafts::reflectForUser($key, $con, '1001', false));
        $this->assertSame([['ANULADO', '0']], $con->query('SELECT concepto, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([['7', '0'], ['0', '0']], $con->query('SELECT valdebito, estado FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_reflecting_inside_the_caller_s_transaction_leaves_it_open(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(10, 3039);
        $this->openTransfer($key, 'DENTRO', 7.0);

        $con->begin_transaction();
        $this->assertSame(['status' => true, 'msg' => ''], LegacyComprobanteDrafts::reflectForUser($key, $con, '1001', true));
        $this->assertSame('1', $con->query('SELECT @@in_transaction')->fetch_row()[0]);
        $con->rollback();

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_reflecting_a_voucher_in_a_closed_reconciliation_is_refused_and_keeps_it(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(10, 3039);
        $this->openTransfer($key, 'ANTES', 5.0);
        LegacyComprobanteDrafts::save($key, $con, $this->guard($con));
        (new ComprobanteStore($con))->markReconciliationClosed(4, '111005001', [$key]);

        $this->openTransfer($key, 'DESPUES', 7.0);

        $this->assertSame(['status' => false, 'msg' => ComprobanteStore::IN_CLOSED_RECONCILIATION], LegacyComprobanteDrafts::reflectForUser($key, $con, '1001', false));
        $this->assertSame([['ANTES', '1']], $con->query('SELECT concepto, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([['111005001', '5', '4'], ['111005002', '0', null]], $con->query('SELECT cuenta, valdebito, conciliacion_cierre FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_annulling_in_a_closed_period_is_refused(): void
    {
        $con = $this->database();
        $key = new ComprobanteKey(87, 5);
        LegacyComprobanteDrafts::open($key, '2026-03-10', 'DECLARACION');
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('1', '900', '01', 'A', '5', '0'));
        LegacyComprobanteDrafts::get($key)->add(new ComprobanteLine('2', '900', '01', 'A', '0', '5'));
        LegacyComprobanteDrafts::save($key, $con, $this->guard($con));
        $con->query("UPDATE dominios SET valor_final = '2026-06-01'");

        $this->assertSame(['status' => false, 'msg' => WriteGuard::CLOSED_PERIOD], LegacyComprobanteDrafts::annulForUser($key, $con, '1001'));
        $this->assertSame('1', $con->query('SELECT estado FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_lines_cannot_be_added_to_a_voucher_that_was_not_opened(): void
    {
        $this->expectExceptionObject(new InvalidComprobanteWrite(LegacyComprobanteDrafts::NOT_OPENED));

        LegacyComprobanteDrafts::get(new ComprobanteKey(17, 99));
    }

    /**
     * Opens a bank transfer voucher that replaces the stored one: one bank
     * account to another for $amount.
     */
    private function openTransfer(ComprobanteKey $key, string $concept, float $amount): void
    {
        LegacyComprobanteDrafts::open($key, '2026-03-10', $concept, replaces: true);
        LegacyComprobanteDrafts::get($key)->add(ComprobanteLine::of('111005001', '900', '01', 'Traslado', $amount, 0.0));
        LegacyComprobanteDrafts::get($key)->add(ComprobanteLine::of('111005002', '900', '01', 'Traslado', 0.0, $amount));
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), '1001');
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
