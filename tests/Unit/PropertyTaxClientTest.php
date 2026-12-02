<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\Client;
use AMS\PropertyTax;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

require_once __DIR__ . '/../../vendor/autoload.php';

/**
 * The AMS read routes financiero calls instead of its gen-1 tables: each
 * client method hits its route with the expected query or body.
 */
final class PropertyTaxClientTest extends TestCase
{
    /** @var array<int, array{request: RequestInterface}> */
    private $sent = [];

    protected function setUp(): void
    {
        foreach (['AMS_SCHEME' => 'http', 'AMS_HOST' => 'ams.test', 'AMS_PORT' => '80', 'AMS_TOKEN' => 'secret'] as $key => $value) {
            $_ENV[$key] = $value;
        }

        $_SERVER['HTTP_HOST'] = 'demo.financiero.test';
    }

    public function test_documents_are_read_by_consecutive_in_batches_and_by_filters(): void
    {
        $client = $this->client(3);

        $client->getDocument(7);
        $client->lookupDocuments([7, 8]);
        $client->listDocuments(['issued_from' => '2026-03-01', 'issued_to' => '2026-03-31', 'state' => 'paid'], 'abc');

        $this->assertRequest(0, 'GET', '/private/api/financiero/property-tax/documents/7');
        $this->assertRequest(1, 'POST', '/private/api/financiero/property-tax/documents/lookup', ['consecutives' => [7, 8]]);
        $this->assertRequest(2, 'GET', '/private/api/financiero/property-tax/documents');
        parse_str($this->sent[2]['request']->getUri()->getQuery(), $query);
        $this->assertSame(['issued_from' => '2026-03-01', 'issued_to' => '2026-03-31', 'state' => 'paid', 'cursor' => 'abc'], $query);
    }

    public function test_agreement_payments_debts_directory_history_and_settlements(): void
    {
        $client = $this->client(8);

        $client->lookupAgreementPayments([254]);
        $client->listAgreementPayments('2026-05-10', '2026-05-10');
        $client->getPropertyDebt('01-02-03', '2026-06-01');
        $client->listPropertyDebts(['code_from' => '01', 'minimum_total' => 1500]);
        $client->searchPropertyDirectory(['owner_name' => 'ana']);
        $client->lookupProperties(['01-02-03'], [2023]);
        $client->getPropertyHistory('01-02-03');
        $client->listSettlements('forgiveness', '2026-05-01', '2026-05-31');

        $this->assertRequest(0, 'POST', '/private/api/financiero/property-tax/agreement-payments/lookup', ['consecutives' => [254]]);
        $this->assertRequest(1, 'GET', '/private/api/financiero/property-tax/agreement-payments');
        $this->assertRequest(2, 'GET', '/private/api/financiero/property-tax/property-debt');
        $this->assertRequest(3, 'GET', '/private/api/financiero/property-tax/property-debts');
        $this->assertRequest(4, 'GET', '/private/api/financiero/property-tax/property-directory');
        $this->assertRequest(5, 'POST', '/private/api/financiero/property-tax/property-directory/lookup', ['cadastral_codes' => ['01-02-03'], 'fiscal_years' => [2023]]);
        $this->assertRequest(6, 'GET', '/private/api/financiero/property-tax/property-directory/history');
        $this->assertRequest(7, 'GET', '/private/api/financiero/property-tax/settlements');
        $this->assertSame('cadastral_code=01-02-03&as_of=2026-06-01', $this->sent[2]['request']->getUri()->getQuery());
    }

    public function test_a_payment_receipt_carries_the_local_receipt_number_and_the_allocation(): void
    {
        $client = $this->client(2);

        $client->recordPaymentReceipt('1310', 7);
        $client->recordPaymentReceipt('800', 7, null, 48266, [['fiscal_year' => 2023, 'concept' => 'property', 'amount' => '800']]);

        $this->assertRequest(0, 'POST', '/private/api/financiero/property-tax/payment-receipts', ['invoice_consecutive' => 7, 'amount' => '1310']);
        $this->assertRequest(1, 'POST', '/private/api/financiero/property-tax/payment-receipts', [
            'invoice_consecutive' => 7,
            'amount' => '800',
            'financiero_receipt_number' => 48266,
            'allocation' => [['fiscal_year' => 2023, 'concept' => 'property', 'amount' => '800']],
        ]);
    }

    private function client(int $responses): PropertyTax
    {
        $stack = HandlerStack::create(new MockHandler(array_fill(0, $responses, new Response(200, [], '{}'))));
        $stack->push(Middleware::history($this->sent));

        return new PropertyTax(new Client(new GuzzleClient(['handler' => $stack])));
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function assertRequest(int $index, string $method, string $path, ?array $body = null): void
    {
        $request = $this->sent[$index]['request'];

        $this->assertSame($method, $request->getMethod());
        $this->assertSame('demo.ams.test', $request->getUri()->getHost());
        $this->assertSame($path, $request->getUri()->getPath());
        $this->assertSame('Bearer secret', $request->getHeaderLine('Authorization'));

        if ($body !== null) {
            $this->assertSame($body, json_decode((string) $request->getBody(), true));
        }
    }
}
