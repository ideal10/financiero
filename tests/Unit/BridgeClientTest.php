<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\BridgeAnswer;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What financiero sends AMS with the bridge contract, and how it reads what
 * comes back: only the outcome a message expects means that AMS has it.
 */
final class BridgeClientTest extends TestCase
{
    use FakesAmsAnswers;

    public function test_a_message_carries_the_contract_its_key_and_its_correlation(): void
    {
        $this->amsWillAnswerAs('payment_receipt', 'recorded');

        $answer = $this->ams()->post('/property-tax/payment-receipts', ['consecutive' => 1201], 'fin:receipt:501:0', '01JGF0000000000000000000CR', ['recorded'], 5);

        $this->assertTrue($answer->isDone());
        $this->assertSame(44, $answer->body['receipt_consecutive'] ?? null);
        $this->assertSame(['POST /payment-receipts'], $this->amsPaths());
        $request = $this->amsCalls[0]['request'];
        $this->assertSame(
            ['fin:receipt:501:0', '01JGF0000000000000000000CR', '1', 'Bearer secret'],
            array_map($request->getHeaderLine(...), ['Idempotency-Key', 'X-Correlation-Id', 'X-Bridge-Contract', 'Authorization']),
        );
        $this->assertSame(['consecutive' => 1201], $this->amsBody(0));
        $this->assertSame([5.0, 3.0, false], [$this->amsCalls[0]['options']['timeout'], $this->amsCalls[0]['options']['connect_timeout'], $this->amsCalls[0]['options']['allow_redirects']]);
    }

    public function test_a_read_carries_the_contract_and_a_silence_is_an_answer(): void
    {
        $this->amsWillNotAnswer();

        $answer = $this->ams()->get('/property-tax/documents/7', ['ready'], 5);

        $this->assertSame(['temporary.unreachable', 'AMS no responde.', false], [$answer->code, $answer->message, $answer->isDone()]);
        $this->assertSame(['1', ''], [$this->amsCalls[0]['request']->getHeaderLine('X-Bridge-Contract'), $this->amsCalls[0]['request']->getHeaderLine('Idempotency-Key')]);
    }

    public function test_without_a_token_nothing_is_called(): void
    {
        $_ENV['AMS_TOKEN'] = '';

        $answer = $this->ams()->get('/property-tax/documents/7', ['ready'], 5);

        $this->assertSame([true, []], [$answer->isConfig(), $this->amsPaths()]);
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('failures')]
    public function test_anything_but_the_expected_outcome_is_a_failure(string $code, int $status, string $body, array $headers = [], ?int $retryAfter = null): void
    {
        $answer = BridgeAnswer::read(new Response($status, $headers, $body), ['recorded']);

        $this->assertSame([false, $code, $retryAfter], [$answer->isDone(), $answer->code, $answer->retryAfter]);
        $this->assertNotSame('', $answer->message);
        $this->assertSame([str_starts_with($code, 'config.'), str_starts_with($code, 'data.')], [$answer->isConfig(), $answer->isData()]);
    }

    /**
     * @return array<string, array{0: string, 1: int, 2: string, 3?: array<string, string>, 4?: int}>
     */
    public static function failures(): array
    {
        return [
            'a page' => ['temporary.unreadable', 200, '<html></html>'],
            'nothing' => ['temporary.unreadable', 204, ''],
            'a redirect to the login' => ['temporary.unreadable', 302, ''],
            'the outcome of another message' => ['temporary.unreadable', 200, '{"ok":true,"outcome":"reversed"}'],
            'an old success' => ['temporary.unreadable', 201, '{"message":"Pago registrado."}'],
            'a refusal with a code' => ['data.document_paid', 409, '{"ok":false,"code":"data.document_paid","message":"Ya está pagado."}'],
            'a code of another kind' => ['temporary.unreadable', 409, '{"ok":false,"code":"other.thing"}'],
            'a refusal with the status of a success' => ['data.document_paid', 200, '{"ok":false,"code":"data.document_paid"}'],
            'a success with a code' => ['data.document_paid', 200, '{"ok":true,"outcome":"reversed","code":"data.document_paid"}'],
            'a validation of an old AMS' => ['temporary.unreadable', 422, '{"message":"Falta un dato."}'],
            'no token' => ['config.token_invalid', 401, '{}'],
            'an AMS without the endpoint' => ['config.endpoint_missing', 404, '<html></html>'],
            'an error' => ['temporary.internal', 500, '{"message":"Server Error"}'],
            'maintenance' => ['temporary.internal', 503, '', ['Retry-After' => '120'], 120],
            'too many calls' => ['temporary.rate_limited', 429, '{}', ['Retry-After' => '999999'], 86400],
            'a wait that already passed' => ['temporary.rate_limited', 429, '{}', ['Retry-After' => 'Wed, 21 Oct 2015 07:28:00 GMT']],
        ];
    }
}
