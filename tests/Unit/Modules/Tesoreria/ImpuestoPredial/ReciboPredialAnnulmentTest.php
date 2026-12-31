<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial;

use AMS\ApiException;
use AMS\PropertyTax;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Stands in for AMS's invoice-payment reversal: records the invoices asked
 * for and answers with the status it is told to.
 */
final class FakeAmsInvoicePayments extends PropertyTax
{
    /** @var array<int, int> */
    public $reversed = [];

    /** @var int */
    public $status = 200;

    public function __construct()
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function reverseInvoicePayment(int $invoiceConsecutive): array
    {
        $this->reversed[] = $invoiceConsecutive;

        if ($this->status !== 200) {
            throw new ApiException('AMS answered ' . $this->status, $this->status);
        }

        return [];
    }
}

/**
 * Annulling a predial cash receipt (teso-anularecibocaja.php,
 * teso-buscarecibocaja.php, cont-buscarecibocaja-reflejar.php): AMS first,
 * then financiero's local copy.
 */
final class ReciboPredialAnnulmentTest extends TestCase
{
    use ThrowawayDatabase;

    /** Receipt 500 paid liquidation (AMS invoice) 9001. */
    private const LIQUIDATION_RECEIPT = [500, 0, '2026-11-01', 2026, 9001, 'banco', '', '', 0, 'S', '1'];

    /** Receipt 700 paid an installment of gen-1 agreement 3; its id_recaudo is not an invoice. */
    private const AGREEMENT_RECEIPT = [700, 0, '2026-11-01', 2026, 55, 'banco', '', '', 0, 'S', '1'];

    /** Receipt 800 is an ICA receipt. */
    private const ICA_RECEIPT = [800, 0, '2026-11-01', 2026, 9001, 'banco', '', '', 0, 'S', '2'];

    /** @var FakeAmsInvoicePayments */
    private $ams;

    public function test_a_liquidation_receipt_reverses_its_invoice_payment_in_ams(): void
    {
        $annulment = $this->annulment();

        $this->assertNull($annulment->reverseInAms(self::LIQUIDATION_RECEIPT));
        $this->assertSame([9001], $this->ams->reversed);
    }

    public function test_an_invoice_ams_has_no_receipt_for_can_still_be_annulled(): void
    {
        $annulment = $this->annulment();
        $this->ams->status = 404;

        $this->assertNull($annulment->reverseInAms(self::LIQUIDATION_RECEIPT));
    }

    public function test_an_ams_failure_blocks_the_annulment(): void
    {
        $annulment = $this->annulment();
        $this->ams->status = 503;

        $this->assertSame('No se pudo reversar el pago en AMS, intente de nuevo.', $annulment->reverseInAms(self::LIQUIDATION_RECEIPT));
    }

    public function test_agreement_and_non_predial_receipts_never_reach_ams(): void
    {
        $annulment = $this->annulment();
        $this->ams->status = 503;

        $this->assertSame(3, $annulment->agreementOf(700));
        $this->assertNull($annulment->reverseInAms(self::AGREEMENT_RECEIPT));
        $this->assertNull($annulment->reverseInAms(self::ICA_RECEIPT));
        $this->assertSame([], $this->ams->reversed);
    }

    /** Reflejar recibo de caja has no check of its own: it stops at the message. */
    public function test_the_receipt_of_an_agreement_payment_is_refused(): void
    {
        $annulment = $this->annulment();
        $this->con->query("INSERT INTO tesoabono VALUES (500, '201')");

        $this->assertSame('El recibo 500 es de un abono a un acuerdo de pago de predial: se anula reversando el abono.', $annulment->reverseInAms(self::LIQUIDATION_RECEIPT));
        $this->assertSame([], $this->ams->reversed);
    }

    public function test_reopening_a_liquidation_marks_only_its_years_unpaid(): void
    {
        $annulment = $this->annulment();

        $annulment->reopenLocally(self::LIQUIDATION_RECEIPT);

        $this->assertSame('S', $this->value("SELECT estado FROM tesoliquidapredial WHERE idpredial = 9001"));
        $this->assertSame('N,N,S', $this->value("SELECT GROUP_CONCAT(pago ORDER BY vigencia) FROM tesoprediosavaluos WHERE codigocatastral = 'C1'"));
    }

    public function test_reopening_an_agreement_receipt_takes_back_one_installment(): void
    {
        $annulment = $this->annulment();

        $annulment->reopenLocally(self::AGREEMENT_RECEIPT);
        $annulment->reopenLocally(self::ICA_RECEIPT);

        $this->assertSame('1', $this->value('SELECT cuota_pagada FROM tesoacuerdopredial WHERE idacuerdo = 3'));
        $this->assertSame('P', $this->value('SELECT estado FROM tesoliquidapredial WHERE idpredial = 55'));
        $this->assertSame('P', $this->value('SELECT estado FROM tesoliquidapredial WHERE idpredial = 9001'));
    }

    private function annulment(): ReciboPredialAnnulment
    {
        $con = $this->throwawayDatabase();

        foreach (
            [
                'CREATE TABLE tesoacuerdopredial (idacuerdo INT PRIMARY KEY, recibo VARCHAR(200), cuota_pagada INT, abono DOUBLE,
                    valor_pago DOUBLE, cuotas INT)',
                "INSERT INTO tesoacuerdopredial VALUES (3, '690,700,710', 2, 200, 300, 3), (4, '7000', 0, 0, 100, 1)",
                'CREATE TABLE tesoabono (recibo INT, tipomovimiento VARCHAR(3))',
                'CREATE TABLE tesoreciboscaja (id_recibos INT, origen_tipo VARCHAR(30))',
                'CREATE TABLE tesoliquidapredial (idpredial INT PRIMARY KEY, codigocatastral VARCHAR(30), estado CHAR(1))',
                "INSERT INTO tesoliquidapredial VALUES (9001, 'C1', 'P'), (55, 'C9', 'P')",
                'CREATE TABLE tesoliquidapredial_det (idpredial INT, vigliquidada INT)',
                'INSERT INTO tesoliquidapredial_det VALUES (9001, 2024), (9001, 2025)',
                'CREATE TABLE tesoprediosavaluos (codigocatastral VARCHAR(30), vigencia INT, pago CHAR(1))',
                "INSERT INTO tesoprediosavaluos VALUES ('C1', 2024, 'S'), ('C1', 2025, 'S'), ('C1', 2026, 'S')",
            ] as $sql
        ) {
            $con->query($sql);
        }

        $this->ams = new FakeAmsInvoicePayments();

        return new ReciboPredialAnnulment($con, $this->ams);
    }

    private function value(string $sql): string
    {
        return (string) $this->con->query($sql)->fetch_row()[0];
    }
}
