<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionBancoEgresoNomina;

use Modules\Contabilidad\ComparacionBancoEgreso\DisbursementComparisonCriteria;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\PayrollDisbursementComparisonCalculator;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\PayrollDisbursementComparisonEntry;
use Modules\Contabilidad\ComparacionBancoEgresoNomina\PayrollDisbursementComparisonStatus;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-comparabancoegresonomina.php, quirks
 * included; each quirk has its own test so a later fix is a deliberate change.
 */
final class PayrollDisbursementComparisonCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string PAYROLL = '250501001';

    public function test_a_disbursement_that_matches_its_bank_credits(): void
    {
        $con = $this->database();
        $this->disbursement($con, 10, '2026-03-05', [1000, 500], concept: 'Nómina marzo');
        $this->voucher($con, 10, [[self::PAYROLL, 1500, 0], [self::BANK, 0, 1500]]);

        $this->assertSame([[
            'disbursement_id' => '10',
            'date' => '2026-03-05',
            'payment_method' => 'CSF',
            'concept' => 'Nómina marzo',
            'treasury_amount' => 1500.0,
            'treasury_amount_formatted' => '1.500,00',
            'accounting_amount' => 1500.0,
            'accounting_amount_formatted' => '1.500,00',
            'difference' => 0.0,
            'difference_formatted' => '0,00',
            'status' => '',
            'is_reversed_text' => false,
            'voucher_category' => '4',
            'voucher_type_code' => '17',
            'voucher_number' => '10',
        ]], array_map(fn (PayrollDisbursementComparisonEntry $entry): array => $entry->toArray(), $this->calculate($con, '2026-03-01', '2026-03-31')));
    }

    public function test_both_amounts_are_rounded_to_whole_pesos_before_they_are_compared(): void
    {
        $con = $this->database();
        $this->disbursement($con, 11, '2026-03-05', [100.4]);
        $this->voucher($con, 11, [[self::BANK, 0, 99.6]]);
        $this->disbursement($con, 12, '2026-03-05', [1234567.6]);
        $this->voucher($con, 12, [[self::BANK, 0, 1000000.2]]);

        [$formatted, $rounded] = array_map(fn (PayrollDisbursementComparisonEntry $entry): array => $entry->toArray(), $this->calculate($con, '2026-03-05', '2026-03-05'));

        $this->assertSame([100.0, 100.0, 0.0, ''], [$rounded['treasury_amount'], $rounded['accounting_amount'], $rounded['difference'], $rounded['status']]);
        $this->assertSame(['1.234.568,00', '1.000.000,00', '234.568,00'], [$formatted['treasury_amount_formatted'], $formatted['accounting_amount_formatted'], $formatted['difference_formatted']]);
    }

    public function test_the_treasury_amount_sums_every_detail_line(): void
    {
        $con = $this->database();
        $this->disbursement($con, 13, '2026-03-05', [300, 200, 100], detailStatus: 'N');

        $this->assertSame(600.0, $this->calculate($con, '2026-03-05', '2026-03-05')[0]->treasuryAmount);
    }

    public function test_only_the_credits_to_bank_accounts_of_the_type_17_voucher_count(): void
    {
        $con = $this->database();
        $this->disbursement($con, 14, '2026-03-05', [700]);
        $this->voucher($con, 14, [[self::BANK, 0, 400], [self::BANK, 0, 300], [self::BANK, 50, 0], [self::PAYROLL, 0, 900], ['1105', 0, 100]]);
        $this->voucher($con, 14, [[self::BANK, 0, 999]], type: 6);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([800.0, -100.0, PayrollDisbursementComparisonStatus::Difference], [$entry->accountingAmount, $entry->difference, $entry->status]);
    }

    public function test_only_disbursements_with_detail_lines_in_the_period_are_listed_from_the_last_id(): void
    {
        $con = $this->database();
        $this->disbursement($con, 22, '2026-03-31', [100]);
        $this->disbursement($con, 20, '2026-03-01', [100]);
        $this->disbursement($con, 21, '2026-03-10', []);
        $this->disbursement($con, 23, '2026-04-01', [100]);
        $this->disbursement($con, 19, '2026-02-28', [100]);

        $this->assertSame(['22', '20'], $this->ids($this->calculate($con, '2026-03-01', '2026-03-31')));
    }

    public function test_a_reversed_disbursement_is_never_marked_with_differences(): void
    {
        $con = $this->database();
        $this->disbursement($con, 30, '2026-03-05', [500], status: 'R', paymentMethod: 'SSF');
        $this->voucher($con, 30, [[self::BANK, 0, 100]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([400.0, PayrollDisbursementComparisonStatus::WithoutFunds], [$entry->difference, $entry->status]);
    }

    public function test_the_status_must_match_that_of_the_voucher(): void
    {
        $con = $this->database();
        $this->disbursement($con, 40, '2026-03-05', [100]);
        $this->voucher($con, 40, [[self::BANK, 0, 100]], status: '0');
        $this->disbursement($con, 41, '2026-03-05', [100], status: 'N');
        $this->voucher($con, 41, [[self::BANK, 0, 100]]);
        $this->disbursement($con, 42, '2026-03-05', [100], status: 'N');
        $this->voucher($con, 42, [[self::BANK, 0, 100]], status: '0');
        $this->disbursement($con, 43, '2026-03-05', [100], status: 'R');
        $this->voucher($con, 43, [[self::BANK, 0, 100]]);

        $this->assertSame([
            PayrollDisbursementComparisonStatus::StatusMismatch,
            PayrollDisbursementComparisonStatus::Matching,
            PayrollDisbursementComparisonStatus::StatusMismatch,
            PayrollDisbursementComparisonStatus::StatusMismatch,
        ], $this->statuses($this->calculate($con, '2026-03-05', '2026-03-05')));
    }

    public function test_the_status_mismatch_covers_the_differences(): void
    {
        $con = $this->database();
        $this->disbursement($con, 44, '2026-03-05', [300]);
        $this->voucher($con, 44, [[self::BANK, 0, 100]], status: '0');

        $this->assertSame(PayrollDisbursementComparisonStatus::StatusMismatch, $this->calculate($con, '2026-03-05', '2026-03-05')[0]->status);
    }

    public function test_quirk_a_voucher_without_bank_lines_reads_as_not_active(): void
    {
        $con = $this->database();
        $this->disbursement($con, 50, '2026-03-05', [100]);
        $this->voucher($con, 50, [[self::PAYROLL, 0, 100]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame(
            [0.0, 100.0, PayrollDisbursementComparisonStatus::StatusMismatch, '', '', ''],
            [$entry->accountingAmount, $entry->difference, $entry->status, $entry->voucherCategory, $entry->voucherTypeCode, $entry->voucherNumber],
        );
    }

    public function test_quirk_repeated_headers_count_each_line_once_per_header(): void
    {
        $con = $this->database();
        $this->disbursement($con, 51, '2026-03-05', [100]);
        $this->voucher($con, 51, [[self::BANK, 0, 100]]);
        $this->voucher($con, 51, []);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([200.0, PayrollDisbursementComparisonStatus::Difference], [$entry->accountingAmount, $entry->status]);
    }

    public function test_quirk_ssf_covers_every_other_status(): void
    {
        $con = $this->database();
        $this->disbursement($con, 60, '2026-03-05', [300], paymentMethod: 'SSF');
        $this->voucher($con, 60, [[self::BANK, 0, 100]], status: '0');

        $this->assertSame(PayrollDisbursementComparisonStatus::WithoutFunds, $this->calculate($con, '2026-03-05', '2026-03-05')[0]->status);
    }

    public function test_a_reversed_disbursement_is_written_in_red_unless_its_voucher_is_active(): void
    {
        $con = $this->database();
        $this->disbursement($con, 70, '2026-03-05', [100], status: 'R');
        $this->voucher($con, 70, [[self::BANK, 0, 100]], status: '0');
        $this->disbursement($con, 71, '2026-03-05', [100], status: 'R');
        $this->voucher($con, 71, [[self::BANK, 0, 100]]);
        $this->disbursement($con, 72, '2026-03-05', [100], status: 'N');

        $this->assertSame([false, false, true], array_map(
            fn (PayrollDisbursementComparisonEntry $entry): bool => $entry->isReversedText,
            $this->calculate($con, '2026-03-05', '2026-03-05'),
        ));
    }

    public function test_the_voucher_does_not_open_when_type_17_has_no_row(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM tipo_comprobante WHERE codigo = '17'");
        $this->disbursement($con, 80, '2026-03-05', [100]);
        $this->voucher($con, 80, [[self::BANK, 0, 100]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([PayrollDisbursementComparisonStatus::Matching, '', '', ''], [$entry->status, $entry->voucherCategory, $entry->voucherTypeCode, $entry->voucherNumber]);
    }

    /**
     * @return list<PayrollDisbursementComparisonEntry>
     */
    private function calculate(mysqli $con, string $dateFrom, string $dateTo): array
    {
        return (new PayrollDisbursementComparisonCalculator($con))->calculate(new DisbursementComparisonCriteria($dateFrom, $dateTo));
    }

    /**
     * @param  list<PayrollDisbursementComparisonEntry>  $entries
     * @return list<string>
     */
    private function ids(array $entries): array
    {
        return array_map(fn (PayrollDisbursementComparisonEntry $entry): string => $entry->disbursementId, $entries);
    }

    /**
     * @param  list<PayrollDisbursementComparisonEntry>  $entries
     * @return list<PayrollDisbursementComparisonStatus>
     */
    private function statuses(array $entries): array
    {
        return array_map(fn (PayrollDisbursementComparisonEntry $entry): PayrollDisbursementComparisonStatus => $entry->status, $entries);
    }

    /**
     * @param  list<float|int>  $detailValues  one detail line each
     */
    private function disbursement(mysqli $con, int $id, string $date, array $detailValues, string $status = 'S', string $paymentMethod = 'CSF', string $concept = '', string $detailStatus = 'S'): void
    {
        $statement = $con->prepare("INSERT INTO tesoegresosnomina (id_egreso, fecha, estado, concepto, medio_pago, tipo_mov) VALUES (?, ?, ?, ?, ?, '201')");
        $statement->bind_param('issss', $id, $date, $status, $concept, $paymentMethod);
        $statement->execute();
        foreach ($detailValues as $value) {
            $amount = (float) $value;
            $statement = $con->prepare('INSERT INTO tesoegresosnomina_det (id_egreso, valor, estado) VALUES (?, ?, ?)');
            $statement->bind_param('ids', $id, $amount, $detailStatus);
            $statement->execute();
        }
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $number, array $lines, string $status = '1', int $type = 17): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, '2026-03-05', '', 0, 0, 0, 0, ?)");
        $statement->bind_param('iis', $number, $type, $status);
        $statement->execute();
        foreach ($lines as $line) {
            $statement = $con->prepare("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES (?, ?, '1001', '01', '', '', ?, ?, 'S', '2026', ?, ?, 0, 0, '')");
            $idComp = "{$type} {$number}";
            $statement->bind_param('ssddii', $idComp, $line[0], $line[1], $line[2], $type, $number);
            $statement->execute();
        }
    }

    /**
     * The payroll disbursement tables with the legacy columns the report
     * reads, and the voucher types 6 and 17.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Egreso', 'S', '6', 'S', '3', 0), (2, 'Egreso de nómina', 'S', '17', 'S', '4', 0)");
        $con->query("CREATE TABLE tesoegresosnomina (id_egreso DOUBLE NOT NULL, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(500) NOT NULL, medio_pago ENUM('CSF','SSF') NOT NULL, tipo_mov ENUM('201','401') NOT NULL, PRIMARY KEY (id_egreso))");
        $con->query('CREATE TABLE tesoegresosnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');

        return $con;
    }
}
