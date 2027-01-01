<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use AMS\Client;
use AMS\PropertyTax;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\FacturaVigenciasSaldadas;
use Exception;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * The AMS side of a local agreement payment (abono): the fiscal years it
 * settles become a paid authorized invoice of the agreement's account
 * statement, and reversing it takes the payment back and annuls the invoice.
 */
final class FacturaVigenciasSaldadasTest extends TestCase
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

    public function test_it_authorizes_an_invoice_for_the_settled_years_of_the_statement(): void
    {
        $invoice = $this->invoice([
            $this->json(['consecutive' => 41, 'assessments' => [
                ['id' => '01AAA', 'fiscal_year' => 2022],
                ['id' => '01BBB', 'fiscal_year' => 2023],
                ['id' => '01CCC', 'fiscal_year' => 2024],
            ]]),
            $this->json(['consecutive' => 512], 201),
        ]);

        $this->assertSame(512, $invoice->create('41', ['2024', 2022]));

        $this->assertRequest(0, 'GET', '/office/api/financiero/property-tax/account-statements/41');
        $this->assertRequest(1, 'POST', '/office/api/financiero/property-tax/authorized-invoices', [
            'account_statement_consecutive' => 41,
            'assessment_ids' => ['01AAA', '01CCC'],
        ]);
    }

    public function test_it_refuses_a_statement_that_is_not_a_consecutive_before_calling_ams(): void
    {
        $invoice = $this->invoice([]);

        try {
            $invoice->create('01JF3Q8Z5W6X7Y8Z9A0B1C2D3E', [2024]);
            $this->fail('An AMS id instead of a consecutive must be refused.');
        } catch (Exception $e) {
            $this->assertStringContainsString('tesoacuerdopredial.recibo', $e->getMessage());
        }

        $this->assertSame([], $this->sent);
    }

    public function test_it_refuses_years_the_statement_does_not_liquidate(): void
    {
        $invoice = $this->invoice([
            $this->json(['consecutive' => 41, 'assessments' => [['id' => '01AAA', 'fiscal_year' => 2022]]]),
        ]);

        $this->expectExceptionMessage('no liquida las vigencias 2023');

        try {
            $invoice->create(41, [2022, 2023]);
        } finally {
            $this->assertCount(1, $this->sent);
        }
    }

    public function test_it_records_the_payment_against_the_authorized_invoice(): void
    {
        $invoice = $this->invoice([$this->json(['consecutive' => 9], 201)]);

        $invoice->recordPayment(512, 1500.5, 3301);

        $this->assertRequest(0, 'POST', '/office/api/financiero/property-tax/payment-receipts', [
            'authorized_invoice_consecutive' => 512,
            'amount' => '1500.50',
            'financiero_receipt_number' => 3301,
        ]);
    }

    public function test_it_annuls_a_paid_invoice_of_the_same_property_and_years(): void
    {
        $invoice = $this->invoice([
            $this->json($this->document('paid')),
            $this->json(['reversed_at' => '2026-12-15 10:00:00']),
            $this->json(['deleted_at' => '2026-12-15 10:00:00']),
        ]);

        $document = $invoice->assertCanAnnul(512, '01-02-03', ['2023', '2022']);
        $invoice->annul($document);

        $this->assertRequest(0, 'GET', '/office/api/financiero/property-tax/documents/512');
        $this->assertRequest(1, 'DELETE', '/office/api/financiero/property-tax/invoices/512/payment-receipt');
        $this->assertRequest(2, 'DELETE', '/office/api/financiero/property-tax/invoices/512');
    }

    public function test_an_annulled_invoice_is_left_alone_and_an_open_one_is_only_deleted(): void
    {
        $invoice = $this->invoice([$this->json(['deleted_at' => '2026-12-15 10:00:00'])]);

        $invoice->annul($this->document('annulled'));
        $this->assertSame([], $this->sent);

        $invoice->annul($this->document('open'));
        $this->assertCount(1, $this->sent);
        $this->assertRequest(0, 'DELETE', '/office/api/financiero/property-tax/invoices/512');
    }

    public function test_it_will_not_annul_a_document_of_another_property_or_other_years(): void
    {
        foreach ([['01-09-09', [2022, 2023]], ['01-02-03', [2023]]] as [$code, $years]) {
            $invoice = $this->invoice([$this->json($this->document('paid'))]);

            try {
                $invoice->assertCanAnnul(512, $code, $years);
                $this->fail('A document that does not match the payment must not be annulled.');
            } catch (Exception $e) {
                $this->assertStringContainsString('no corresponde', $e->getMessage());
            }
        }
    }

    public function test_it_will_not_annul_a_paid_invoice_whose_payment_ams_never_recorded(): void
    {
        // A v0.1 invoice: paid, but without an AMS payment receipt to reverse.
        $invoice = $this->invoice([new Response(404, ['Content-Type' => 'application/json'], '{"code":"data.document_missing","message":"No existe."}')]);

        $this->expectExceptionMessage('no tiene registrado el pago de la liquidación 512');

        try {
            $invoice->annul($this->document('paid'));
        } finally {
            $this->assertCount(1, $this->sent);
        }
    }

    public function test_a_missing_document_is_reported_by_number(): void
    {
        $invoice = $this->invoice([new Response(404, ['Content-Type' => 'application/json'], '{"code":"data.document_missing","message":"No existe."}')]);

        $this->expectExceptionMessage('La liquidación 77 del abono no existe en AMS.');

        $invoice->assertCanAnnul(77, '01-02-03', [2022]);
    }

    public function test_discard_reverses_the_payment_only_when_it_was_recorded(): void
    {
        $invoice = $this->invoice([$this->json(['deleted_at' => 'x']), $this->json([]), $this->json(['deleted_at' => 'x'])]);

        $invoice->discard(512, false);
        $invoice->discard(513, true);

        $this->assertRequest(0, 'DELETE', '/office/api/financiero/property-tax/invoices/512');
        $this->assertRequest(1, 'DELETE', '/office/api/financiero/property-tax/invoices/513/payment-receipt');
        $this->assertRequest(2, 'DELETE', '/office/api/financiero/property-tax/invoices/513');
    }

    /**
     * @return array<string, mixed>
     */
    private function document(string $state): array
    {
        return [
            'document_type' => 'authorized_invoice',
            'consecutive' => 512,
            'state' => $state,
            'cadastral_code' => '01-02-03',
            'years' => [['fiscal_year' => 2022, 'total' => '700'], ['fiscal_year' => 2023, 'total' => '800']],
        ];
    }

    /**
     * @param array<string, mixed> $body
     */
    private function json(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($body));
    }

    /**
     * @param Response[] $responses
     */
    private function invoice(array $responses): FacturaVigenciasSaldadas
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new FacturaVigenciasSaldadas(new PropertyTax(new Client(new GuzzleClient(['handler' => $stack]))));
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
