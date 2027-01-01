<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial;

use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * What a predial cash receipt paid, and how it is reopened in financiero's
 * local copy. The annulment is in ReciboCajaAnnulmentTest.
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

    public function test_a_receipt_of_an_agreement_is_told_apart(): void
    {
        $annulment = $this->annulment();
        $this->con->query("INSERT INTO tesoabono VALUES (500, '201')");

        $this->assertSame([3, null], [$annulment->agreementOf(700), $annulment->agreementOf(500)]);
        $this->assertSame([true, false], [$annulment->isAgreementPayment(500), $annulment->isAgreementPayment(700)]);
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
                'CREATE TABLE tesoliquidapredial (idpredial INT PRIMARY KEY, codigocatastral VARCHAR(30), estado CHAR(1), ams_estado CHAR(1))',
                "INSERT INTO tesoliquidapredial VALUES (9001, 'C1', 'P', 'S'), (55, 'C9', 'P', NULL)",
                'CREATE TABLE tesoliquidapredial_det (idpredial INT, vigliquidada INT, estado CHAR(1))',
                "INSERT INTO tesoliquidapredial_det VALUES (9001, 2024, 'S'), (9001, 2025, 'S')",
                'CREATE TABLE tesoliquidapredial_desc (id_predial INT, estado CHAR(1))',
                'CREATE TABLE tesoprediosavaluos (codigocatastral VARCHAR(30), vigencia INT, pago CHAR(1))',
                "INSERT INTO tesoprediosavaluos VALUES ('C1', 2024, 'S'), ('C1', 2025, 'S'), ('C1', 2026, 'S')",
            ] as $sql
        ) {
            $con->query($sql);
        }

        return new ReciboPredialAnnulment($con);
    }

    private function value(string $sql): string
    {
        return (string) $this->con->query($sql)->fetch_row()[0];
    }
}
