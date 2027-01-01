<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AcuerdoPredial;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\EstadosCuentaAms;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\FacturaVigenciasSaldadas;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\InvalidAbono;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Tests\Unit\FakesAmsAnswers;

/**
 * What AMS is asked for the fiscal years a payment settles. With the outbox
 * and the payment itself, in AbonoPredialRecorderTest.
 */
final class FacturaVigenciasSaldadasTest extends TestCase
{
    use FakesAmsAnswers;

    private const string KEY = '7b0e4b9e-0000-4000-8000-000000000001';

    private const array STATEMENT = ['consecutive' => 41, 'property' => ['cadastral_code' => '010000010001000'], 'year_amounts' => [], 'assessments' => [
        ['id' => '01AAA', 'fiscal_year' => 2022],
        ['id' => '01BBB', 'fiscal_year' => 2023],
        ['id' => '01CCC', 'fiscal_year' => 2024],
    ]];

    public function test_it_takes_the_settled_years_of_the_statement(): void
    {
        $this->amsWillAnswer(200, self::STATEMENT);

        $this->assertSame([2022 => '01AAA', 2024 => '01CCC'], $this->invoices()->assessments($this->agreement('41'), [2024, 2022]));

        $this->assertSame(['GET /account-statements/41'], $this->amsPaths());
    }

    /** AMS compares the order too when the same key comes back. */
    public function test_the_years_go_from_the_oldest_one_whatever_the_order_of_ams(): void
    {
        $this->amsWillAnswer(200, ['assessments' => array_reverse(self::STATEMENT['assessments'])] + self::STATEMENT);

        $this->assertSame([2022 => '01AAA', 2023 => '01BBB', 2024 => '01CCC'], $this->invoices()->assessments($this->agreement('41'), [2022, 2023, 2024]));
    }

    public function test_it_refuses_a_statement_that_is_not_a_consecutive_before_calling_ams(): void
    {
        foreach (['01JF3Q8Z5W6X7Y8Z9A0B1C2D3E', '', '0'] as $statement) {
            try {
                $this->invoices()->assessments($this->agreement($statement), [2024]);
                $this->fail('An AMS id instead of a consecutive must be refused.');
            } catch (InvalidAbono $e) {
                $this->assertStringContainsString('tesoacuerdopredial.recibo', $e->getMessage());
            }
        }

        $this->assertSame([], $this->amsPaths());
    }

    /**
     * @param  callable(self): void  $answer
     */
    #[DataProvider('unusableStatements')]
    public function test_it_says_why_a_statement_cannot_be_used(callable $answer, string $message): void
    {
        $answer($this);

        $this->expectExceptionObject(new InvalidAbono($message));
        $this->invoices()->assessments($this->agreement('41'), [2022, 2025]);
    }

    /**
     * @return array<string, array{callable, string}>
     */
    public static function unusableStatements(): array
    {
        return [
            'without one of the years' => [static fn (self $test) => $test->amsWillAnswer(200, self::STATEMENT), 'El estado de cuenta 41 de AMS no liquida las vigencias 2025.'],
            'that does not exist' => [static fn (self $test) => $test->amsWillRefuse('data.document_missing', 404), 'El estado de cuenta 41 no existe en AMS.'],
            'of an AMS from before the contract' => [static fn (self $test) => $test->amsWillAnswer(200, array_diff_key(self::STATEMENT, ['year_amounts' => 1])), 'El AMS de esta entidad todavía no está actualizado para los acuerdos de pago.'],
            'nobody answers for' => [static fn (self $test) => $test->amsWillNotAnswer(), 'AMS no responde. Intente de nuevo en unos minutos.'],
        ];
    }

    public function test_it_asks_for_the_invoice_as_the_contract_says(): void
    {
        $example = self::contractExample('authorized_invoice');
        $this->amsWillAnswerAs('authorized_invoice', 'recorded');

        $invoice = $this->create();

        $this->assertSame(['POST /authorized-invoices'], $this->amsPaths());
        $this->assertSame($example['request'], $this->amsBody(0));
        $this->assertSame($example['headers']['Idempotency-Key'], $this->amsCalls[0]['request']->getHeaderLine('Idempotency-Key'));
        $this->assertSame(
            [DocumentoPredial::AUTHORIZED_INVOICE, 1203, 25800000, '010000010001000', '900000001', '2026-12-30', 'Años liquidados: 2025 2026'],
            [$invoice->type, $invoice->consecutive, $invoice->total, $invoice->cadastralCode, $invoice->payer, $invoice->issuedAt, $invoice->concept],
        );
    }

    /**
     * @param  callable(self): void  $answer
     */
    #[DataProvider('refusals')]
    public function test_it_says_why_there_is_no_invoice(callable $answer, string $message, bool $isKeySpent): void
    {
        $answer($this);

        try {
            $this->create();
            $this->fail('There is no invoice.');
        } catch (InvalidAbono $e) {
            $this->assertSame([$message, $isKeySpent], [$e->getMessage(), $e->isKeySpent]);
        }
    }

    /**
     * @return array<string, array{callable, string, bool}>
     */
    public static function refusals(): array
    {
        $as = static fn (string $name): callable => static fn (self $test) => $test->amsWillAnswerAs('authorized_invoice', $name);
        $silence = 'AMS no responde. Intente de nuevo en unos minutos.';

        return [
            'silence' => [static fn (self $test) => $test->amsWillNotAnswer(), $silence, false],
            'an error' => [$as('internal'), $silence, false],
            'a bad token' => [$as('token_invalid'), 'El token no es el de esta entidad.', false],
            'years in another document' => [$as('years_not_open'), 'Una de las vigencias ya está pagada o en otro documento.', true],
            'it was annulled before it arrived' => [$as('booking_reversed'), 'La reversión de este registro ya se recibió.', true],
            'the same key for something else' => [$as('idempotency_conflict'), 'El abono cambió desde el intento anterior, que se anuló: guárdelo otra vez.', true],
            'amounts that do not add up' => [
                static fn (self $test) => $test->amsWillAnswer(201, ['amount' => '1'] + self::contractExample('authorized_invoice')['answers'][0]['body']),
                'AMS creó la liquidación con datos que no se pueden recaudar: Los totales de las vigencias (258000) no suman el total de la factura 1.',
                true,
            ],
        ];
    }

    public function test_it_checks_the_document_before_a_reversal(): void
    {
        $this->amsWillAnswer(200, $this->document('paid'));

        $this->assertSame(['type' => 'authorized_invoice', 'state' => 'paid'], $this->invoices()->check(512, '01-02-03', [2023, 2022]));

        $this->assertSame(['GET /documents/512'], $this->amsPaths());
    }

    public function test_it_will_not_annul_a_document_of_another_property_or_other_years(): void
    {
        foreach ([['01-09-09', [2022, 2023]], ['01-02-03', [2023]]] as [$code, $years]) {
            $this->amsWillAnswer(200, $this->document('paid'));

            try {
                $this->invoices()->check(512, $code, $years);
                $this->fail('A document that does not match the payment must not be annulled.');
            } catch (InvalidAbono $e) {
                $this->assertStringContainsString('no corresponde', $e->getMessage());
            }
        }
    }

    public function test_a_document_that_cannot_be_checked_is_not_annulled(): void
    {
        $this->amsWillRefuse('data.document_missing', 404);
        $this->amsWillNotAnswer();

        foreach ([77 => 'La liquidación 77 del abono no existe en AMS.', 78 => 'AMS no responde. Intente de nuevo en unos minutos.', 0 => 'El abono no tiene liquidación (cierre) que anular en AMS.'] as $number => $message) {
            try {
                $this->invoices()->check($number, '01-02-03', [2022]);
                $this->fail("It went on with {$number}.");
            } catch (InvalidAbono $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function document(string $state): array
    {
        return [
            'ok' => true, 'outcome' => 'ready', 'document_type' => 'authorized_invoice', 'consecutive' => 512, 'state' => $state,
            'cadastral_code' => '01-02-03', 'years' => [['fiscal_year' => 2022, 'total' => '700'], ['fiscal_year' => 2023, 'total' => '800']],
        ];
    }

    private function create(): DocumentoPredial
    {
        $assessments = array_combine([2025, 2026], self::contractExample('authorized_invoice')['request']['assessment_ids']);

        return $this->invoices()->create(self::KEY, $this->agreement('300'), $assessments, 'Años liquidados: 2025 2026', '2026-12-30');
    }

    private function agreement(string $statement): AcuerdoPredial
    {
        $agreement = (new ReflectionClass(AcuerdoPredial::class))->newInstanceWithoutConstructor();
        foreach (['cadastralCode' => '010000010001000', 'payer' => '900000001', 'statement' => $statement] as $property => $value) {
            (new ReflectionClass(AcuerdoPredial::class))->getProperty($property)->setValue($agreement, $value);
        }

        return $agreement;
    }

    /** None of this reaches the database. */
    private function invoices(): FacturaVigenciasSaldadas
    {
        return new FacturaVigenciasSaldadas(new mysqli(), $this->ams(), new EstadosCuentaAms($this->amsPropertyTax()));
    }
}
