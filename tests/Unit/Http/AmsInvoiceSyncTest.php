<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use Closure;
use Modules\Tesoreria\PuenteAms\AvisoReciboCaja;
use Modules\Tesoreria\PuenteAms\CopiaLiquidacion;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\TipoSalida;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\CashReceiptTables;
use Tests\Unit\RunsMigration;

/**
 * api/property-tax-liquidations.php with the revision of the contract: which
 * message stays when they arrive late, repeated or crossed, and the state of
 * the copy. Without it, see AmsWriteEndpointsTest.
 */
final class AmsInvoiceSyncTest extends TestCase
{
    use CashReceiptTables;
    use FakesAmsAnswers;
    use RunsMigration;
    use ServesApiScripts;

    private const string STORED = "SELECT totaliquida, estado, ams_revision, (SELECT GROUP_CONCAT(DISTINCT estado) FROM tesoliquidapredial_det WHERE idpredial = 1201), (SELECT GROUP_CONCAT(pago ORDER BY vigencia) FROM tesoprediosavaluos) FROM tesoliquidapredial WHERE idpredial = 1201";

    public function test_the_copy_is_answered_as_the_contract_says(): void
    {
        $con = $this->serve();
        ['request' => $invoice, 'answers' => $answers] = self::contractExample('invoice_sync');
        $expected = array_column($answers, 'body', 'name');

        $this->assertAnswer(200, $expected['synced'], $this->send($invoice));
        $this->assertSame([['270000', 'S', '1', 'S', 'N,N,N']], $this->rows($con, self::STORED));
        $this->assertSame([['invoice', '01JGF0000000000000000000NV', '1']], $this->rows($con, 'SELECT ams_document_type, ams_document_id, ABS(TIMESTAMPDIFF(SECOND, ams_synced_at, NOW())) < 10 FROM tesoliquidapredial'));

        $this->send([...$invoice, 'revision' => 3, 'state' => 'P']);
        $this->assertAnswer(200, $expected['superseded'], $this->send($invoice));
        $this->assertAnswer(409, $expected['document_number_taken'], $this->send([...$invoice, 'revision' => 4, 'document_id' => '01JGF0000000000000000000XX']));
        $this->assertAnswer(422, $expected['payer_missing'], $this->send([...$invoice, 'revision' => 4, 'payer_identification' => null]));
        $this->assertSame([['270000', 'P', '3', 'S', 'S,S,N']], $this->rows($con, self::STORED));
    }

    /** Each message carries the whole document, so the one in between may be lost. */
    public function test_each_state_is_reached_from_any_other(): void
    {
        $con = $this->serve();
        $revision = 0;
        $paid = ['S' => 'N,N,N', 'P' => 'S,S,N', 'N' => 'N,N,N'];

        foreach (str_split('PSNPNSPP') as $state) {
            $total = (string) (270000 + ++$revision);
            $this->assertAnswer(200, ['outcome' => 'synced', 'state' => $state, 'revision' => $revision, 'skipped' => false, 'message' => 'Copia actualizada.'], $this->send($this->invoice(['revision' => $revision, 'state' => $state], $total)));
            $this->assertSame([[$total, $state, (string) $revision, $state === 'N' ? 'N' : 'S', $paid[$state]]], $this->rows($con, self::STORED), "{$revision} {$state}");
        }
    }

    /** The years a lost copy left behind must not stop the new one, which AMS would send forever. */
    public function test_a_lost_copy_is_written_over_what_was_left_of_it(): void
    {
        $con = $this->serve();
        $this->send($this->invoice());
        $con->query('DELETE FROM tesoliquidapredial');

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'S', 'revision' => 2], $this->send($this->invoice(['revision' => 2])));
        $this->assertSame([['270000', 'S', '2', 'S', 'N,N,N']], $this->rows($con, self::STORED));
    }

    public function test_the_same_message_again_changes_nothing(): void
    {
        $con = $this->serve();
        $this->send($this->invoice());
        // The cash desk collected it, and AMS has the receipt, before the repeat of a message whose answer was lost.
        (new CopiaLiquidacion($con))->mark(1201, 'P');

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'P', 'revision' => 1, 'skipped' => false, 'replayed' => true], $this->send($this->invoice()));
        $this->assertSame([['270000', 'P', '1', 'S', 'S,S,N']], $this->rows($con, self::STORED));
    }

    /** AMS restored from a backup counts again: it has to go on from what is held here. */
    public function test_the_same_revision_with_another_content_is_superseded(): void
    {
        $con = $this->serve();
        $this->send($this->invoice(['revision' => 2]));

        foreach ([['revision' => 2, 'state' => 'N'], ['revision' => 1]] as $restored) {
            $this->assertAnswer(200, ['outcome' => 'superseded', 'revision' => 2, 'state' => 'S', 'skipped' => true], $this->send($this->invoice($restored)));
        }
        $this->assertSame([['270000', 'S', '2', 'S', 'N,N,N']], $this->rows($con, self::STORED));
        $this->assertAnswer(200, ['outcome' => 'synced', 'revision' => 3, 'state' => 'N'], $this->send($this->invoice(['revision' => 3, 'state' => 'N'])));
    }

    public function test_a_number_is_of_one_document(): void
    {
        $con = $this->serve();
        $this->send($this->invoice(['document_id' => null]));
        $this->assertAnswer(200, ['outcome' => 'synced'], $this->send($this->invoice(['revision' => 2])));
        $this->assertAnswer(200, ['outcome' => 'synced'], $this->send($this->invoice(['revision' => 3, 'document_id' => null])));

        // Not even an older one: that revision counts the changes of another document.
        foreach ([1, 4] as $revision) {
            $this->assertAnswer(409, ['code' => 'data.document_number_taken', 'retryable' => false], $this->send($this->invoice(['revision' => $revision, 'document_id' => '01JGF0000000000000000000XX'])));
        }
        $this->assertSame([['01JGF0000000000000000000NV', '3']], $this->rows($con, 'SELECT ams_document_id, ams_revision FROM tesoliquidapredial'));
    }

    public function test_what_the_desk_collected_stays_paid_until_ams_has_the_receipt(): void
    {
        $con = $this->serve();
        $this->send($this->invoice());
        $messages = new SalidasRepository($con);
        $queue = fn (string $group): mixed => $messages->queue(TipoSalida::PaymentReceipt, "k:{$group}", $group, [], 'ana');
        (new CopiaLiquidacion($con))->mark(1201, 'P');
        $queue(AvisoReciboCaja::group('invoice', 1201));

        foreach (['pendiente', 'enviando', 'revisar'] as $index => $status) {
            $con->query("UPDATE ams_salidas SET estado = '{$status}'");
            $revision = $index + 2;
            $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'P', 'revision' => $revision, 'skipped' => false], $this->send($this->invoice(['revision' => $revision], '270001')));
            $this->assertSame([['270001', 'P', (string) $revision, 'S', 'S,S,N']], $this->rows($con, self::STORED), $status);
        }
        $this->assertAnswer(200, ['state' => 'P', 'message' => 'Copia actualizada; sigue pagada mientras AMS recibe su recibo de caja.'], $this->send([...self::contractExample('invoice_sync_deleted')['request'], 'consecutive' => 1201, 'revision' => 5]));

        $con->query("UPDATE ams_salidas SET estado = 'enviado'");
        $queue(AvisoReciboCaja::group('authorized_invoice', 1201));
        $queue(AvisoReciboCaja::group('invoice', 1202));
        $this->assertAnswer(200, ['state' => 'S', 'revision' => 6], $this->send($this->invoice(['revision' => 6])));
        $this->assertSame([['270000', 'S', '6', 'S', 'N,N,N']], $this->rows($con, self::STORED));
    }

    /** One nobody collected here is not paid only because something of it has still to be told. */
    /** Annulled in AMS while its receipt was on its way: that is its state once the receipt is annulled. */
    public function test_a_document_annulled_meanwhile_is_not_opened_when_its_receipt_is_annulled(): void
    {
        $con = $this->serve();
        $copy = new CopiaLiquidacion($con);
        $this->send($this->invoice());
        $copy->mark(1201, 'P');
        (new SalidasRepository($con))->queue(TipoSalida::PaymentReceipt, 'k', AvisoReciboCaja::group('invoice', 1201), [], 'ana');
        $this->assertAnswer(200, ['state' => 'P'], $this->send($this->invoice(['revision' => 2, 'state' => 'N'])));

        $copy->reopen(1201);
        $this->assertSame([['270000', 'N', '2', 'N', 'N,N,N']], $this->rows($con, self::STORED));

        $this->send($this->invoice(['revision' => 3]));
        $copy->mark(1201, 'P');
        $copy->reopen(1201);
        $this->assertSame([['270000', 'S', '3', 'S', 'N,N,N']], $this->rows($con, self::STORED));
    }

    public function test_an_undelivered_notice_does_not_pay_an_open_copy(): void
    {
        $con = $this->serve();
        $this->send($this->invoice());
        (new SalidasRepository($con))->queue(TipoSalida::PaymentReceiptReversal, 'k', AvisoReciboCaja::group('invoice', 1201), [], 'ana');

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'S'], $this->send($this->invoice(['revision' => 2])));
    }

    /** AMS said it was paid after the cash desk annulled the receipt, and takes the annulment before this side reads its answer. */
    public function test_an_undelivered_annulment_does_not_keep_a_copy_paid(): void
    {
        $con = $this->serve();
        $this->send($this->invoice(['state' => 'P']));
        (new SalidasRepository($con))->queue(TipoSalida::PaymentReceiptReversal, 'k', AvisoReciboCaja::group('invoice', 1201), [], 'ana');
        $con->query("UPDATE ams_salidas SET estado = 'enviando'");

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'S'], $this->send($this->invoice(['revision' => 2])));
        $this->assertSame([['270000', 'S', '2', 'S', 'N,N,N']], $this->rows($con, self::STORED));
    }

    public function test_a_message_waits_for_the_cash_desk_that_is_collecting(): void
    {
        $con = $this->serve();
        $this->send($this->invoice());
        $desk = $this->secondConnection();
        $desk->begin_transaction();
        (new CopiaLiquidacion($desk))->mark(1201, 'P');
        (new SalidasRepository($desk))->queue(TipoSalida::PaymentReceipt, 'k', AvisoReciboCaja::group('invoice', 1201), [], 'ana');
        $this->commitShortly($desk);

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'P', 'revision' => 2], $this->send($this->invoice(['revision' => 2], '270001')));
        $this->assertSame([['270001', 'P', '2', 'S', 'S,S,N']], $this->rows($con, self::STORED));
    }

    /** Two workers of AMS send two new invoices at once, and each holds the gap the other inserts into. */
    public function test_a_new_invoice_that_meets_another_is_saved_all_the_same(): void
    {
        $con = $this->serve();
        $con->begin_transaction();
        // MariaDB undoes the one that has written less.
        foreach (range(1, 50) as $number) {
            $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => 'X', 'vigencia' => '2026', 'pago' => 'N', 'tot' => $number]);
        }
        (new CopiaLiquidacion($con))->lock(1202);

        $answer = $this->startSending($this->invoice());
        $this->waitUntilOneIsBlocked($con);
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 1202, 'estado' => 'S']);
        $con->query("DELETE FROM tesoprediosavaluos WHERE codigocatastral = 'X'");
        $con->commit();

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'S', 'revision' => 1, 'replayed' => false], $answer());
        $this->assertSame([['270000', 'S', '1', 'S', 'N,N,N']], $this->rows($con, self::STORED));
    }

    public function test_a_document_deleted_in_ams_is_annulled(): void
    {
        $con = $this->serve();
        ['request' => $deleted, 'answers' => $answers] = self::contractExample('invoice_sync_deleted');

        $this->assertAnswer(200, $answers[0]['body'], $this->send($deleted));
        $this->assertSame([], $this->rows($con, 'SELECT idpredial FROM tesoliquidapredial'), 'It was never copied.');

        $this->send($this->invoice(['state' => 'P']));
        $this->assertAnswer(200, [...$answers[0]['body'], 'consecutive' => 1201], $this->send([...$deleted, 'consecutive' => 1201]));
        $this->assertSame([['270000', 'N', '2', 'N', 'N,N,N']], $this->rows($con, self::STORED));
        $this->assertSame([['01JGF0000000000000000000NV']], $this->rows($con, 'SELECT ams_document_id FROM tesoliquidapredial'));
        $this->assertAnswer(200, ['outcome' => 'superseded', 'revision' => 2, 'state' => 'N'], $this->send($this->invoice()));
    }

    /**
     * A closed invoice from before the whole pesos goes out with what its
     * years lack, or have over, in the total of the latest one.
     */
    #[DataProvider('closedInvoices')]
    public function test_a_closed_invoice_may_carry_a_difference_in_its_latest_year(string $state, string $total, string $latest): void
    {
        $con = $this->serve();
        $this->send($this->invoice());
        $invoice = $this->invoice(['revision' => 2, 'state' => $state, 'total' => $total]);
        $invoice['years'][1]['total'] = $latest;

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => $state, 'revision' => 2], $this->send($invoice));
        $this->assertSame([[$total, $state]], $this->rows($con, 'SELECT totaliquida, estado FROM tesoliquidapredial'));
        $this->assertSame([['138000'], [$latest]], $this->rows($con, 'SELECT totaliquidavig FROM tesoliquidapredial_det ORDER BY vigliquidada'));
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch'], $this->send([...$invoice, 'revision' => 3, 'total' => '1']));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function closedInvoices(): iterable
    {
        yield 'paid, short' => ['P', '270013', '132013'];
        yield 'annulled, over' => ['N', '269990', '131990'];
        yield 'annulled, less than its first year' => ['N', '137000', '-1000'];
    }

    /**
     * @param  array<string, mixed>  $wrong
     */
    #[DataProvider('wrongMessages')]
    public function test_a_message_that_is_not_one_is_refused(array $wrong): void
    {
        $con = $this->serve();

        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->send($this->invoice($wrong)));
        $this->assertSame([], $this->rows($con, 'SELECT idpredial FROM tesoliquidapredial'));
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function wrongMessages(): iterable
    {
        yield 'revision 0' => [['revision' => 0]];
        yield 'a revision that is not a number' => [['revision' => 'x']];
        yield 'another type' => [['document_type' => 'account_statement']];
        yield 'another state' => [['state' => 'paid']];
        yield 'deleted and open' => [['deleted' => true]];
        yield 'no number' => [['consecutive' => null]];
        yield 'no years' => [['years' => []]];
    }

    /** What the previous releases copied has no revision, so the first one is newer. */
    public function test_a_copy_without_a_revision_takes_the_first_that_comes(): void
    {
        $con = $this->serve();
        $this->assertAnswer(200, ['outcome' => 'synced', 'skipped' => false], $this->call('property-tax-liquidations', array_diff_key($this->invoice(), ['revision' => 1])));
        $this->assertSame([['270000', 'S', '', 'S', 'N,N,N']], $this->rows($con, self::STORED));
        $con->query("UPDATE tesoliquidapredial SET ams_document_id = NULL, estado = 'P'");

        $this->assertAnswer(200, ['outcome' => 'synced', 'state' => 'N', 'revision' => 1], $this->send($this->invoice(['state' => 'N'])));
    }

    public function test_the_columns_are_added_before_the_migration(): void
    {
        $con = $this->serve();
        $con->query('ALTER TABLE tesoliquidapredial DROP COLUMN ams_huella, DROP COLUMN ams_estado');
        $con->query('DROP TABLE IF EXISTS ams_salidas');

        $this->assertAnswer(200, ['outcome' => 'synced'], $this->send($this->invoice()));

        $column = fn (): array => $this->rows($con, "SHOW COLUMNS FROM tesoliquidapredial WHERE Field IN ('ams_huella', 'ams_estado')");
        $added = $column();
        $this->assertCount(2, $added);
        $con->query('ALTER TABLE tesoliquidapredial DROP COLUMN ams_huella, DROP COLUMN ams_estado');
        $this->migrate($con, '2026_12_31_000189_add_huella_to_tesoliquidapredial');
        $this->migrate($con, '2026_12_31_000190_add_ams_estado_to_tesoliquidapredial');
        $this->assertSame($added, $column());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  string|null  $total  another total than the example's, which its latest year takes too
     * @return array<string, mixed>
     */
    private function invoice(array $overrides = [], ?string $total = null): array
    {
        $invoice = self::contractExample('invoice_sync')['request'];
        if ($total !== null) {
            $invoice['total'] = $total;
            $invoice['years'][1]['total'] = (string) ((int) $total - 138000);
        }

        return [...$invoice, ...$overrides];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{0: int, 1: array<mixed>}
     */
    private function send(array $body): array
    {
        $key = "invoice:{$body['consecutive']}:sync:{$body['revision']}";

        return $this->call('property-tax-liquidations', $body, headers: ["Idempotency-Key: {$key}", 'X-Bridge-Contract: 1']);
    }

    /**
     * Sends it without waiting for the answer, which the returned function reads.
     *
     * @param  array<string, mixed>  $body
     * @return Closure(): array{0: int, 1: array<mixed>}
     */
    private function startSending(array $body): Closure
    {
        $json = json_encode($body, JSON_THROW_ON_ERROR);
        $connection = stream_socket_client("tcp://{$this->address}");
        $this->assertNotFalse($connection);
        fwrite($connection, implode("\r\n", [
            'POST /api/property-tax-liquidations.php HTTP/1.0', 'Authorization: Bearer '.self::TOKEN, 'X-Bridge-Contract: 1',
            "Idempotency-Key: invoice:{$body['consecutive']}:sync:{$body['revision']}", 'Content-Type: application/json', 'Content-Length: '.strlen($json), '', $json,
        ]));

        return static function () use ($connection): array {
            [$head, $answer] = explode("\r\n\r\n", (string) stream_get_contents($connection), 2);

            return [(int) explode(' ', $head)[1], (array) json_decode($answer, true)];
        };
    }

    /** Until another connection to the test's database waits for a lock. */
    private function waitUntilOneIsBlocked(mysqli $con): void
    {
        for ($attempt = 0; $attempt < 40; $attempt++) {
            if ($this->rows($con, "SELECT 1 FROM information_schema.INNODB_TRX t JOIN information_schema.PROCESSLIST p ON p.ID = t.trx_mysql_thread_id WHERE t.trx_state = 'LOCK WAIT' AND p.DB = DATABASE()") !== []) {
                return;
            }
            // The table is only read again when nobody has asked for it in a tenth of a second.
            usleep(150_000);
        }
        $this->fail('The message did not wait for the lock.');
    }

    private function serve(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        foreach (['2025', '2026', '2027'] as $year) {
            $this->insert($con, 'tesoprediosavaluos', ['codigocatastral' => '010000010001000', 'vigencia' => $year, 'pago' => 'N']);
        }
        $this->serveScripts();

        return $con;
    }
}
