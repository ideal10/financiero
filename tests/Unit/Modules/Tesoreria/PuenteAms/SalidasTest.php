<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PuenteAms;

use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\SalidasSender;
use Modules\Tesoreria\PuenteAms\TipoSalida;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\ThrowawayDatabase;

/**
 * The messages financiero owes AMS: each is delivered once, in the order of
 * its document, and what fails is tried again, stops everything or waits for
 * staff, as its code says.
 */
final class SalidasTest extends TestCase
{
    use FakesAmsAnswers;
    use ThrowawayDatabase;

    public function test_a_message_is_delivered_with_what_was_queued(): void
    {
        $con = $this->outbox();
        $example = self::contractExample('payment_receipt');
        (new SalidasRepository($con))->queue(TipoSalida::PaymentReceipt, 'fin:receipt:501:0', 'invoice:1201', $example['request'], '123');
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $this->assertSame(['sent' => 1, 'failed' => 0], $this->sender($con)->flush());

        $this->assertSame(['POST /payment-receipts'], $this->amsPaths());
        $this->assertSame($example['request'], $this->amsBody(0));
        $row = $con->query('SELECT * FROM ams_salidas')->fetch_assoc();
        $this->assertSame(
            ['payment_receipt', 'enviado', '1', $example['content_hash'], '123', $this->amsCalls[0]['request']->getHeaderLine('X-Correlation-Id')],
            [$row['tipo'], $row['estado'], $row['intentos'], $row['huella'], $row['creado_por'], $row['correlacion']],
        );
        $this->assertSame(44, json_decode($row['respuesta'], true)['receipt_consecutive']);
        $this->assertNotNull($row['enviado_en']);
        $this->assertSame(['sent' => 0, 'failed' => 0], $this->sender($con)->flush());
    }

    public function test_the_same_message_is_not_queued_twice(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);

        $this->expectException(\mysqli_sql_exception::class);
        $this->receipt($con, 501);
    }

    public function test_a_failure_waits_longer_each_time_and_the_message_does_not_change(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);

        foreach ([30, 120, 600, 1800, 3600, 3600] as $attempt => $wait) {
            $this->amsWillRefuse('temporary.internal', 500, 'Error inesperado.');
            $this->sender($con)->flush();
            $this->assertRow($con, 501, 'pendiente', $attempt + 1, 'temporary.internal', $wait);
            $this->assertSame(['sent' => 0, 'failed' => 0], $this->sender($con)->flush(), 'it is not due yet');
            $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
        }

        $this->assertCount(6, $this->amsCalls);
        foreach (['Idempotency-Key', 'X-Correlation-Id'] as $header) {
            $this->assertCount(1, array_unique(array_map(static fn (array $call): string => $call['request']->getHeaderLine($header), (array) $this->amsCalls)));
        }
        $this->assertSame($this->amsBody(0), $this->amsBody(5));
    }

    public function test_the_wait_ams_asks_for_wins(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502, 'invoice:1202');
        $this->amsWillAnswer(429, [], ['Retry-After' => '777']);

        $this->sender($con)->flush();

        $this->assertRow($con, 501, 'pendiente', 1, 'temporary.rate_limited', 777);
        $this->assertRow($con, 502, 'pendiente', 0);
        $this->assertCount(1, $this->amsCalls);
    }

    /**
     * AMS is down, or does not take anything from this entity: the rest would
     * get the same.
     */
    public function test_a_silence_or_a_bridge_not_set_up_stops_the_flush(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502, 'invoice:1202');

        $this->amsWillNotAnswer();
        $this->sender($con)->flush();
        $this->assertRow($con, 501, 'pendiente', 1, 'temporary.unreachable', 30);

        $this->amsWillRefuse('config.token_invalid', 403);
        $this->sender($con)->flush();
        // The attempt does not count: it never reached the document.
        $this->assertRow($con, 502, 'pendiente', 0, 'config.token_invalid', 30);
        $this->assertCount(2, $this->amsCalls);
    }

    public function test_what_ams_refuses_waits_for_staff_and_the_rest_goes_on(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502);
        $this->amsWillAnswerAs('payment_receipt', 'document_paid');
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $this->assertSame(['sent' => 1, 'failed' => 1], $this->sender($con)->flush());

        $this->assertRow($con, 501, 'revisar', 1, 'data.document_paid');
        $this->assertSame('El documento ya está pagado.', $con->query('SELECT mensaje FROM ams_salidas WHERE id = 1')->fetch_row()[0]);
        $this->assertRow($con, 502, 'enviado', 1);
        $this->assertSame(['pending' => 0, 'failed' => 1, 'oldest_at' => null], (new SalidasRepository($con))->backlog());
    }

    /** An error of AMS with its trace may be longer than the column: half of it is not JSON. */
    public function test_an_answer_too_long_to_keep_is_not_cut(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502, 'invoice:1202');
        $this->amsWillAnswer(500, ['message' => 'Server Error', 'trace' => str_repeat('x', 70000)]);
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $this->assertSame(['sent' => 1, 'failed' => 0], $this->sender($con)->flush());

        $this->assertRow($con, 501, 'pendiente', 1, 'temporary.internal', 30);
        $this->assertSame(['AMS tuvo un error inesperado.', null], $con->query('SELECT mensaje, respuesta FROM ams_salidas WHERE id = 1')->fetch_row());
        $this->assertRow($con, 502, 'enviado', 1);
    }

    public function test_the_messages_of_a_document_keep_their_order(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->reversal($con, 501, wasTold: true);
        $this->receipt($con, 502, 'invoice:1202');
        $this->amsWillRefuse('temporary.internal', 500);
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $this->sender($con)->flush();

        // The annulment waits for its receipt; the other document does not.
        $this->assertSame(['fin:receipt:501:0', 'fin:receipt:502:0'], $this->sentKeys());
        $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->amsWillAnswerAs('payment_receipt_reversal', 'reversed');
        $this->sender($con)->flush();
        $this->assertSame(['fin:receipt:501:0', 'fin:receipt:501:0:reversal'], array_slice($this->sentKeys(), 2));
    }

    /**
     * A refused receipt that is annulled needs nobody any more.
     */
    #[DataProvider('reversalOutcomes')]
    public function test_an_accepted_annulment_closes_its_refused_receipt(string $outcome): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502);
        $this->amsWillAnswerAs('payment_receipt', 'document_paid');
        $this->amsWillAnswerAs('payment_receipt', 'document_paid');
        $this->sender($con)->flush();
        $this->reversal($con, 501, wasTold: true);
        $this->amsWillAnswerAs('payment_receipt_reversal', $outcome);

        $this->sender($con)->flush();

        $this->assertRow($con, 501, 'resuelto', 1, 'data.document_paid');
        $this->assertRow($con, 502, 'revisar', 1, 'data.document_paid');
        $this->assertRow($con, 501, 'enviado', 1, key: 'fin:receipt:501:0:reversal');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reversalOutcomes(): array
    {
        return ['reversed' => ['reversed'], 'nothing to reverse' => ['nothing_to_reverse']];
    }

    public function test_a_receipt_ams_never_heard_of_is_closed_with_its_annulment(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);

        $this->reversal($con, 501);

        $this->assertRow($con, 501, 'resuelto', 0);
        $this->assertRow($con, 501, 'resuelto', 0, key: 'fin:receipt:501:0:reversal');
        $this->assertSame(['sent' => 0, 'failed' => 0], $this->sender($con)->flush());
        $this->assertSame(['pending' => 0, 'failed' => 0, 'oldest_at' => null], (new SalidasRepository($con))->backlog());
    }

    /**
     * It may have arrived although nobody heard the answer.
     */
    public function test_a_receipt_that_was_tried_is_told_with_its_annulment(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->amsWillNotAnswer();
        $this->sender($con)->flush();

        $this->reversal($con, 501, wasTold: true);

        $this->assertSame(2, (new SalidasRepository($con))->backlog()['pending']);
    }

    public function test_two_requests_never_take_the_same_message(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $other = $this->secondConnection();

        $taken = (new SalidasRepository($con))->take();
        $this->assertSame('fin:receipt:501:0', $taken?->key);
        $this->assertNull((new SalidasRepository($other))->take());

        // Another message of the same document waits for the one on its way.
        $this->receipt($con, 502);
        $this->assertNull((new SalidasRepository($other))->take());
        $other->close();
    }

    public function test_what_a_request_took_and_left_is_taken_again(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        (new SalidasRepository($con))->take();
        $con->query('UPDATE ams_salidas SET proximo_intento = NOW() + INTERVAL 1 SECOND');
        $this->assertSame(['sent' => 0, 'failed' => 0], $this->sender($con)->flush());

        $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
        $this->amsWillAnswerAs('payment_receipt', 'replayed');

        $this->assertSame(['sent' => 1, 'failed' => 0], $this->sender($con)->flush());
        $this->assertRow($con, 501, 'enviado', 2);
    }

    /**
     * The cash desk does not wait for the turn of what its document owes, and
     * tells staff how it went.
     */
    public function test_the_desk_sends_what_its_document_owes_at_once(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502, 'invoice:1202');
        $this->amsWillNotAnswer();
        $this->sender($con)->deliver('invoice:1201');
        $this->assertSame('aviso a AMS pendiente', $this->sender($con)->notice('fin:receipt:501:0'));
        $this->assertLessThanOrEqual(5, $this->amsCalls[0]['options']['timeout']);

        $this->amsWillAnswerAs('payment_receipt', 'recorded');
        $this->sender($con)->deliver('invoice:1201');
        $this->assertSame('aviso a AMS enviado', $this->sender($con)->notice('fin:receipt:501:0'));
        $this->assertRow($con, 501, 'enviado', 2);
        $this->assertRow($con, 502, 'pendiente', 0);

        $this->amsWillAnswerAs('payment_receipt', 'document_paid');
        $this->sender($con)->deliver('invoice:1202');
        $this->assertSame('AMS rechazó el aviso y hay que revisarlo: El documento ya está pagado.', $this->sender($con)->notice('fin:receipt:502:0'));
        $this->assertSame('', $this->sender($con)->notice('fin:receipt:503:0'));
    }

    public function test_what_was_armed_leaves_only_if_nobody_closes_it(): void
    {
        $con = $this->outbox();
        $messages = new SalidasRepository($con);
        $rows = static fn (string $sql): array => $con->query($sql)->fetch_all();
        $arm = static fn (string $key, int $seconds = 600): bool => $messages->arm(TipoSalida::InvoiceAnnulment, $key, "desk:{$key}", [], '1010', $seconds);
        $this->assertTrue($arm('a'));
        $this->assertTrue($arm('b'));
        $this->assertSame(['sent' => 0, 'failed' => 0], $this->sender($con)->flush(), 'They are not due.');

        $con->query('UPDATE ams_salidas SET proximo_intento = NOW() + INTERVAL 5 SECOND');
        $this->assertTrue($arm('a'), 'Again: it has the whole time.');
        $this->assertSame([['a', '1'], ['b', '0']], $rows('SELECT llave, proximo_intento > NOW() + INTERVAL 590 SECOND FROM ams_salidas ORDER BY id'));

        $this->assertTrue($messages->disarm('a'));
        $this->assertFalse($messages->disarm('a'), 'Only once.');
        $this->assertFalse($arm('a'), 'It was closed.');

        $con->query('UPDATE ams_salidas SET proximo_intento = NOW()');
        $this->amsWillAnswerAs('invoice_annulment', 'recorded');
        $this->assertSame(['sent' => 1, 'failed' => 0], $this->sender($con)->flush());
        $this->assertSame([['a', 'resuelto'], ['b', 'enviado']], $rows('SELECT llave, estado FROM ams_salidas ORDER BY id'));
        $this->assertFalse($messages->disarm('b'), 'It left.');
        $this->assertFalse($arm('b'));
        $this->assertSame([['b', 'enviado']], $rows("SELECT llave, estado FROM ams_salidas WHERE llave = 'b'"));
    }

    public function test_a_broken_outbox_does_not_break_the_receipt(): void
    {
        $con = $this->throwawayDatabase();

        $this->sender($con)->deliver('invoice:1201');
        $this->assertSame('aviso a AMS pendiente', $this->sender($con)->notice('fin:receipt:501:0'));
    }

    public function test_the_backlog_has_the_age_of_the_oldest_pending_message(): void
    {
        $con = $this->outbox();
        $this->receipt($con, 501);
        $this->receipt($con, 502, 'invoice:1202');
        $con->query("UPDATE ams_salidas SET creado_en = NOW() - INTERVAL 2 HOUR, estado = 'revisar' WHERE id = 1");
        $con->query('UPDATE ams_salidas SET creado_en = NOW() - INTERVAL 1 HOUR WHERE id = 2');

        $backlog = (new SalidasRepository($con))->backlog();

        $this->assertSame([1, 1], [$backlog['pending'], $backlog['failed']]);
        $this->assertEqualsWithDelta(time() - 3600, strtotime((string) $backlog['oldest_at']), 5);
    }

    private function outbox(): mysqli
    {
        $con = $this->throwawayDatabase();
        (new SalidasRepository($con))->createTable();

        return $con;
    }

    private function sender(mysqli $con): SalidasSender
    {
        return new SalidasSender($con, $this->ams());
    }

    private function receipt(mysqli $con, int $receipt, string $group = 'invoice:1201'): void
    {
        (new SalidasRepository($con))->queue(TipoSalida::PaymentReceipt, "fin:receipt:{$receipt}:0", $group, ['receipt_number' => $receipt], '123');
    }

    private function reversal(mysqli $con, int $receipt, bool $wasTold = false): void
    {
        $key = "fin:receipt:{$receipt}:0";
        if ($wasTold) {
            $con->query("UPDATE ams_salidas SET intentos = GREATEST(intentos, 1) WHERE llave = '{$key}'");
        }
        $con->begin_transaction();
        (new SalidasRepository($con))->queueReversal(TipoSalida::PaymentReceiptReversal, "{$key}:reversal", $key, 'invoice:1201', ['receipt_key' => $key], '123');
        $con->commit();
    }

    /** @return list<string> */
    private function sentKeys(): array
    {
        return array_map(static fn (array $call): string => $call['request']->getHeaderLine('Idempotency-Key'), array_values((array) $this->amsCalls));
    }

    private function assertRow(mysqli $con, int $receipt, string $state, int $attempts, ?string $code = null, ?int $wait = null, ?string $key = null): void
    {
        $key ??= "fin:receipt:{$receipt}:0";
        $row = $con->query("SELECT estado, intentos, codigo, TIMESTAMPDIFF(SECOND, NOW(), proximo_intento) AS espera FROM ams_salidas WHERE llave = '{$key}'")->fetch_assoc();
        $this->assertSame([$state, $attempts, $code], [$row['estado'], (int) $row['intentos'], $row['codigo']], $key);
        if ($wait !== null) {
            $this->assertEqualsWithDelta($wait, (int) $row['espera'], 2, $key);
        }
    }
}
