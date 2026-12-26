<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\CabeceraTotals;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteChangeRules;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\ThrowawayDatabase;

/**
 * The only writer of comprobante_cab and comprobante_det, on tables without
 * the production trigger and in strict mode, so every column must be filled
 * by the store itself.
 */
final class ComprobanteStoreTest extends TestCase
{
    use ThrowawayDatabase;

    /** Allowed to change documents dated on or after 2026-01-01. */
    private const string USER = '1001';

    public function test_it_creates_a_voucher_with_the_next_number_and_every_line_column(): void
    {
        $con = $this->database();
        $this->header($con, 6, 7, '2026-02-01');

        $stored = $this->store($con)->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));

        $this->assertSame([6, 8], [$stored->key->type, $stored->key->number]);
        $this->assertSame(
            [['8', '6', '2026-03-10', 'PAGO', '0', '0', '0', '0', '1']],
            $con->query("SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab WHERE id_comp = {$stored->headerId}")->fetch_all(),
        );
        $this->assertSame(
            [
                ['6 8', '111005001', '900', '01', 'BANCO', 'CH-1', '0', '150.5', '1', '2026', '6', '8', '0', '0', null, ''],
                ['6 8', '510101001', '900', '01', 'GASTO', '', '150.5', '0', '1', '2026', '6', '8', '3', '2', 'B1', '01-02'],
            ],
            $con->query('SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, bodega_ubicacion, cedula_catastral FROM comprobante_det ORDER BY id_det')->fetch_all(),
        );
    }

    public function test_the_header_totals_follow_the_caller_s_convention(): void
    {
        $con = $this->database();
        $store = $this->store($con);

        $store->create(5, 1, '2026-03-10', 'A', $this->lines(), CabeceraTotals::DebitCredit, $this->guard($con));
        $store->create(5, 2, '2026-03-10', 'B', $this->lines(), CabeceraTotals::Full, $this->guard($con));

        $this->assertSame(
            [['1', '0', '150.5', '150.5'], ['2', '150.5', '150.5', '150.5']],
            $con->query('SELECT numerotipo, total, total_debito, total_credito FROM comprobante_cab ORDER BY numerotipo')->fetch_all(),
        );
    }

    public function test_a_number_with_an_active_voucher_is_refused_but_an_annulled_one_is_not(): void
    {
        $con = $this->database();
        $this->header($con, 5, 10, '2026-03-01');
        $this->header($con, 5, 11, '2026-03-01', '0');
        $store = $this->store($con);

        $store->create(5, 11, '2026-03-10', 'NUEVO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));

        $this->expectExceptionObject(new InvalidComprobanteWrite('Ya existe el comprobante 5 número 10.'));
        $store->create(5, 10, '2026-03-10', 'DUPLICADO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));
    }

    public function test_unbalanced_or_empty_vouchers_are_refused(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $unbalanced = [ComprobanteLine::of('111005001', '900', '01', 'X', 100.0, 0.0), ComprobanteLine::of('510101001', '900', '01', 'Y', 0.0, 99.99)];

        foreach ([[$unbalanced, ComprobanteChangeRules::UNBALANCED], [[], ComprobanteChangeRules::NO_LINES]] as [$lines, $message]) {
            try {
                $store->create(6, null, '2026-03-10', 'X', $lines, CabeceraTotals::Zero, $this->guard($con));
                $this->fail('An invalid voucher was written.');
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_a_closed_period_or_a_missing_user_is_refused(): void
    {
        $con = $this->database();
        $store = $this->store($con);

        foreach ([[$this->guard($con), '2025-12-31', WriteGuard::CLOSED_PERIOD], [$this->guard($con, ''), '2026-03-10', WriteGuard::USER_REQUIRED], [$this->guard($con, '2002'), '2026-03-10', WriteGuard::CLOSED_PERIOD]] as [$guard, $date, $message]) {
            try {
                $store->create(6, null, $date, 'X', $this->lines(), CabeceraTotals::Zero, $guard);
                $this->fail('A write passed the closed period check.');
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_an_ams_electronic_payment_is_written_in_a_closed_period(): void
    {
        $con = $this->database();

        $this->store($con)->create(5, 40, '2025-06-01', 'PAGO PSE', $this->lines(), CabeceraTotals::Full, WriteGuard::amsElectronicPayment());

        $this->assertSame('1', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_rewriting_replaces_every_header_and_line_and_checks_the_stored_date(): void
    {
        $con = $this->database();
        $this->header($con, 11, 3, '2026-02-01', '0');
        $this->header($con, 11, 3, '2026-02-01');
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('11 3', 'VIEJA', '', '', '', '', 1, 0, '1', '2026', 0, 0, 0, 0, '')");
        $store = $this->store($con);

        $store->rewrite(new ComprobanteKey(11, 3), '2026-03-15', 'EGRESO', $this->lines(), CabeceraTotals::DebitCredit, $this->guard($con));

        $this->assertSame([['2026-03-15', 'EGRESO', '1']], $con->query('SELECT fecha, concepto, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([['111005001'], ['510101001']], $con->query('SELECT cuenta FROM comprobante_det ORDER BY id_det')->fetch_all());

        $this->header($con, 11, 4, '2025-12-01');
        $this->expectExceptionObject(new InvalidComprobanteWrite(WriteGuard::CLOSED_PERIOD));
        $store->rewrite(new ComprobanteKey(11, 4), '2026-03-15', 'MOVIDO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));
    }

    public function test_updating_replaces_the_lines_date_and_concept_of_the_active_voucher(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;

        $store->update($key, '2027-01-05', 'CORREGIDO', [ComprobanteLine::of('111005002', '', '', 'A', 0.0, 10.0), ComprobanteLine::of('510101001', '', '', 'B', 10.0, 0.0)], $this->guard($con));

        $this->assertSame([['2027-01-05', 'CORREGIDO']], $con->query('SELECT fecha, concepto FROM comprobante_cab')->fetch_all());
        $this->assertSame([['111005002', '2027'], ['510101001', '2027']], $con->query('SELECT cuenta, vigencia FROM comprobante_det ORDER BY id_det')->fetch_all());

        $store->updateHeader($key, '2027-01-06', 'OTRO', $this->guard($con));
        $store->replaceLines($key, $this->lines(), $this->guard($con));
        $this->assertSame([['2027-01-06', 'OTRO']], $con->query('SELECT fecha, concepto FROM comprobante_cab')->fetch_all());
        $this->assertSame([['111005001', '2027'], ['510101001', '2027']], $con->query('SELECT cuenta, vigencia FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_annulling_marks_the_header_and_every_line_keeping_the_amounts(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::DebitCredit, $this->guard($con))->key;

        $store->annul($key, $this->guard($con));

        $this->assertSame([['0', '150.5']], $con->query('SELECT estado, total_debito FROM comprobante_cab')->fetch_all());
        $this->assertSame([['0', '0', '150.5'], ['0', '150.5', '0']], $con->query('SELECT estado, valdebito, valcredito FROM comprobante_det ORDER BY id_det')->fetch_all());

        $this->expectExceptionObject(new InvalidComprobanteWrite(ComprobanteStore::ALREADY_ANNULLED));
        $store->annul($key, $this->guard($con));
    }

    public function test_deleting_removes_every_header_and_line(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;

        $store->delete($key, $this->guard($con));

        $this->assertSame(['0', '0'], [$con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0], $con->query('SELECT COUNT(*) FROM comprobante_det')->fetch_row()[0]]);
        $this->expectExceptionObject(new InvalidComprobanteWrite(ComprobanteStore::NOT_FOUND));
        $store->delete($key, $this->guard($con));
    }

    public function test_reassigning_moves_the_matching_lines_to_another_account(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;

        $this->assertSame(1, $store->reassignLines($key, '111005001', '111005009', $this->guard($con), cheque: 'CH-9', detailLike: '%BANCO%'));
        $this->assertSame(0, $store->reassignLines($key, '111005001', '111005010', $this->guard($con)));

        $this->assertSame([['111005009', 'CH-9'], ['510101001', '']], $con->query('SELECT cuenta, cheque FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_reassigning_the_third_party_changes_every_line_of_the_voucher_only(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;
        $store->create(6, null, '2026-03-11', 'OTRO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));
        $before = $con->query("SELECT cuenta, valdebito, valcredito, detalle FROM comprobante_det ORDER BY id_det")->fetch_all();

        $this->assertSame(2, $store->reassignThirdParty($key, '700', $this->guard($con)));

        $this->assertSame([['6 1'], ['6 1']], $con->query("SELECT id_comp FROM comprobante_det WHERE tercero = '700'")->fetch_all());
        $this->assertSame($before, $con->query("SELECT cuenta, valdebito, valcredito, detalle FROM comprobante_det ORDER BY id_det")->fetch_all());
    }

    public function test_a_reversal_has_the_type_plus_2000_and_the_lines_swapped(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(5, 12, '2026-03-10', 'RECIBO', $this->lines(), CabeceraTotals::Full, $this->guard($con))->key;

        $reversal = $store->addReversal($key, '2026-03-20', 'REVERSION', CabeceraTotals::Full, $this->guard($con));

        $this->assertSame('2005 12', $reversal->key->lineVoucherId());
        $this->assertSame(
            [['111005001', '150.5', '0'], ['510101001', '0', '150.5']],
            $con->query("SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE id_comp = '2005 12' ORDER BY id_det")->fetch_all(),
        );
        $this->assertSame('1', $con->query("SELECT estado FROM comprobante_cab WHERE tipo_comp = 5")->fetch_row()[0]);

        $this->expectExceptionObject(new InvalidComprobanteWrite('Ya existe el comprobante 2005 número 12.'));
        $store->addReversal($key, '2026-03-20', 'OTRA', CabeceraTotals::Full, $this->guard($con));
    }

    public function test_a_closed_reconciliation_marks_the_account_s_lines_and_reopening_clears_them(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $first = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;
        $second = $store->create(6, null, '2026-03-11', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;
        $store->create(6, null, '2026-03-12', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));

        $this->assertSame(2, $store->markReconciliationClosed(7, '111005001', [$first, $second]));
        $this->assertSame(
            [['6 1', '111005001', '7'], ['6 1', '510101001', null], ['6 2', '111005001', '7'], ['6 2', '510101001', null], ['6 3', '111005001', null], ['6 3', '510101001', null]],
            $con->query('SELECT id_comp, cuenta, conciliacion_cierre FROM comprobante_det ORDER BY id_det')->fetch_all(),
        );
        $this->assertTrue($store->reader()->isInClosedReconciliation($first));
        $this->assertFalse($store->reader()->isInClosedReconciliation(new ComprobanteKey(6, 3)));

        $this->assertSame(2, $store->clearReconciliationClosure(7));
        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_det WHERE conciliacion_cierre IS NOT NULL')->fetch_row()[0]);
        $store->annul($first, $this->guard($con));
    }

    public function test_a_voucher_in_a_closed_reconciliation_is_not_changed(): void
    {
        $con = $this->database();
        $store = $this->store($con);
        $key = $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con))->key;
        $store->markReconciliationClosed(7, '111005001', [$key]);
        $guard = $this->guard($con);

        $writes = [
            'rewrite' => fn () => $store->rewrite($key, '2026-03-10', 'OTRO', $this->lines(), CabeceraTotals::Zero, $guard),
            'update' => fn () => $store->update($key, '2026-03-10', 'OTRO', $this->lines(), $guard),
            'updateHeader' => fn () => $store->updateHeader($key, '2026-03-15', 'OTRO', $guard),
            'replaceLines' => fn () => $store->replaceLines($key, $this->lines(), $guard),
            'annul' => fn () => $store->annul($key, $guard),
            'delete' => fn () => $store->delete($key, $guard),
            'reassignLines' => fn () => $store->reassignLines($key, '111005001', '111005009', $guard),
            'reassignThirdParty' => fn () => $store->reassignThirdParty($key, '700', $guard),
        ];
        foreach ($writes as $name => $write) {
            try {
                $write();
                $this->fail("{$name} changed a voucher in a closed reconciliation.");
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage(), $name);
            }
        }

        $this->assertSame([['2026-03-10', 'PAGO', '1']], $con->query('SELECT fecha, concepto, estado FROM comprobante_cab')->fetch_all());
        $this->assertSame([['111005001', '1', '7'], ['510101001', '1', null]], $con->query('SELECT cuenta, estado, conciliacion_cierre FROM comprobante_det ORDER BY id_det')->fetch_all());
    }

    public function test_it_writes_inside_the_caller_s_transaction(): void
    {
        $con = $this->database();
        $store = $this->store($con);

        $con->begin_transaction();
        $store->create(6, null, '2026-03-10', 'PAGO', $this->lines(), CabeceraTotals::Zero, $this->guard($con));
        $con->rollback();

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
    }

    public function test_a_failed_write_leaves_nothing(): void
    {
        $con = $this->database();
        $tooLong = [ComprobanteLine::of(str_repeat('9', 30), '', '', 'X', 1.0, 0.0), ComprobanteLine::of('510101001', '', '', 'Y', 0.0, 1.0)];

        try {
            $this->store($con)->create(6, null, '2026-03-10', 'PAGO', $tooLong, CabeceraTotals::Zero, $this->guard($con));
            $this->fail('An account longer than the column was written.');
        } catch (RuntimeException) {
        }

        $this->assertSame('0', $con->query('SELECT COUNT(*) FROM comprobante_cab')->fetch_row()[0]);
    }

    private function store(mysqli $con): ComprobanteStore
    {
        return new ComprobanteStore($con);
    }

    private function guard(mysqli $con, string $user = self::USER): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), $user);
    }

    /**
     * @return list<ComprobanteLine>
     */
    private function lines(): array
    {
        return [
            ComprobanteLine::of('111005001', '900', '01', 'BANCO', 0.0, 150.5, ['cheque' => 'CH-1']),
            ComprobanteLine::of('510101001', '900', '01', 'GASTO', 150.5, 0.0, ['asset_number' => 3.0, 'quantity' => 2.0, 'warehouse_location' => 'B1', 'cadastral_code' => '01-02']),
        ];
    }

    private function header(mysqli $con, int $type, int $number, string $date, string $status = '1'): void
    {
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ({$number}, {$type}, '{$date}', 'PREVIO', 0, 0, 0, 0, '{$status}')");
    }

    /**
     * The voucher tables without their trigger, in strict mode, and user
     * 1001 allowed to change documents from 2026 on (2002 from 2027 on).
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1001', '2026-01-01', ''), ('PERMISO_MODIFICA_DOC', '2002', '2027-01-01', '')");

        return $con;
    }
}
