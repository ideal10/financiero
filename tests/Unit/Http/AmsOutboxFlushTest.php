<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\TipoSalida;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * api/ams-outbox-flush.php, with which AMS asks for what financiero owes it.
 * How each message is delivered is in SalidasTest.
 */
final class AmsOutboxFlushTest extends TestCase
{
    use ServesApiScripts;
    use ThrowawayDatabase;

    public function test_it_sends_what_is_due_and_says_what_is_left(): void
    {
        $con = $this->throwawayDatabase();
        // Nobody listens there, so AMS never answers.
        $this->serveScripts(['AMS_SCHEME' => 'http', 'AMS_HOST' => '127.0.0.1', 'AMS_PORT' => '1', 'AMS_TOKEN' => 'secret']);
        $empty = json_decode((string) file_get_contents(__DIR__.'/../../Fixtures/AmsBridge/v1/outbox_flush.json'), true)['answers'][0]['body'];

        // The entity's first call, before any migration.
        $this->assertAnswer(200, [...$empty, 'sent' => 0], $this->call('ams-outbox-flush', '{}'));

        (new SalidasRepository($con))->queue(TipoSalida::PaymentReceipt, 'fin:receipt:501:0', 'invoice:1201', ['receipt_number' => 501], '123');
        $answer = $this->call('ams-outbox-flush', '{}');

        $this->assertAnswer(200, ['outcome' => 'flushed', 'sent' => 0, 'failed' => 0, 'pending' => 1], $answer);
        $this->assertEqualsWithDelta(time(), strtotime($answer[1]['oldest_at']), 10);
        $this->assertSame(['pendiente', '1'], $con->query('SELECT estado, intentos FROM ams_salidas')->fetch_row());
        $this->assertSame(['pending' => 1, 'failed' => 0, 'oldest_at' => $answer[1]['oldest_at']], $this->call('health')[1]['outbox']);

        $this->assertAnswer(401, ['code' => 'config.token_missing'], $this->call('ams-outbox-flush', '{}', null));
        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->call('ams-outbox-flush'));
    }
}
