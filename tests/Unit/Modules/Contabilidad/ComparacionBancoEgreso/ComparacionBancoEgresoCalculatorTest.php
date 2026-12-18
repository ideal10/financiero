<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionBancoEgreso;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCalculator;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoEntry;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoStatus;
use InvalidArgumentException;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-comparabancoegreso.php, quirks included;
 * each quirk has its own test so a later fix is a deliberate change.
 */
final class ComparacionBancoEgresoCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private const string SUPPLIERS = '240101001';

    public function test_a_disbursement_that_matches_its_bank_credits(): void
    {
        $con = $this->database();
        $this->disbursement($con, 10, '2026-03-05', 1500, order: 1, concept: 'Pago proveedor');
        $this->voucher($con, 10, [[self::SUPPLIERS, 1500, 0], [self::BANK, 0, 1500]]);

        $this->assertSame([[
            'disbursement_id' => '10',
            'date' => '2026-03-05',
            'payment_method' => 'CSF',
            'concept' => 'Pago proveedor',
            'treasury_amount' => 1500.0,
            'treasury_amount_formatted' => '1.500,00',
            'accounting_amount' => 1500.0,
            'accounting_amount_formatted' => '1.500,00',
            'difference' => 0.0,
            'difference_formatted' => '0,00',
            'status' => '',
            'voucher_category' => '3',
            'voucher_type_code' => '6',
            'voucher_number' => '10',
        ]], array_map(fn (ComparacionBancoEgresoEntry $entry): array => $entry->toArray(), $this->calculate($con, '2026-03-01', '2026-03-31')));
    }

    public function test_the_amounts_are_formatted_as_the_legacy_screen_printed_them(): void
    {
        $con = $this->database();
        $this->disbursement($con, 11, '2026-03-05', 1234567.891);
        $this->voucher($con, 11, [[self::BANK, 0, 1000000]]);

        $row = $this->calculate($con, '2026-03-05', '2026-03-05')[0]->toArray();

        $this->assertSame(['1.234.567,89', '1.000.000,00', '234.567,89'], [$row['treasury_amount_formatted'], $row['accounting_amount_formatted'], $row['difference_formatted']]);
    }

    public function test_only_the_credits_to_bank_accounts_of_the_type_6_voucher_count(): void
    {
        $con = $this->database();
        $this->disbursement($con, 12, '2026-03-05', 700);
        $this->voucher($con, 12, [[self::BANK, 0, 400], [self::BANK, 0, 300], [self::BANK, 50, 0], [self::SUPPLIERS, 0, 900], ['1105', 0, 100]]);
        $this->voucher($con, 12, [[self::BANK, 0, 999]], type: 5);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([800.0, -100.0, ComparacionBancoEgresoStatus::Difference], [$entry->accountingAmount, $entry->difference, $entry->status]);
    }

    public function test_both_amounts_are_rounded_to_two_decimals_before_they_are_compared(): void
    {
        $con = $this->database();
        $this->disbursement($con, 13, '2026-03-05', 100.004);
        $this->voucher($con, 13, [[self::BANK, 0, 99.996]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([100.0, 100.0, 0.0, ComparacionBancoEgresoStatus::Matching], [$entry->treasuryAmount, $entry->accountingAmount, $entry->difference, $entry->status]);
    }

    public function test_only_the_disbursements_of_movement_201_dated_in_the_period_count(): void
    {
        $con = $this->database();
        $this->disbursement($con, 20, '2026-02-28', 10);
        $this->disbursement($con, 21, '2026-03-01', 10);
        $this->disbursement($con, 22, '2026-03-31', 10);
        $this->disbursement($con, 23, '2026-04-01', 10);
        $this->disbursement($con, 21, '2026-03-10', 10, movement: '401');

        $this->assertSame(['21', '22'], $this->ids($this->calculate($con, '2026-03-01', '2026-03-31')));
    }

    public function test_the_rows_come_in_the_order_the_database_reads_the_disbursements(): void
    {
        $con = $this->database();
        $this->disbursement($con, 32, '2026-03-01', 10);
        $this->disbursement($con, 30, '2026-03-03', 10);
        $this->disbursement($con, 31, '2026-03-02', 10);

        $this->assertSame(['30', '31', '32'], $this->ids($this->calculate($con, '2026-03-01', '2026-03-31')));
    }

    public function test_a_disbursement_with_no_voucher_is_annulled_and_does_not_open(): void
    {
        $con = $this->database();
        $this->disbursement($con, 40, '2026-03-05', 250);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame(
            [0.0, 250.0, ComparacionBancoEgresoStatus::Annulled, '', '', ''],
            [$entry->accountingAmount, $entry->difference, $entry->status, $entry->voucherCategory, $entry->voucherTypeCode, $entry->voucherNumber],
        );
    }

    public function test_a_voucher_with_no_bank_line_is_taken_as_no_voucher(): void
    {
        $con = $this->database();
        $this->disbursement($con, 41, '2026-03-05', 250);
        $this->voucher($con, 41, [[self::SUPPLIERS, 250, 0]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([ComparacionBancoEgresoStatus::Annulled, ''], [$entry->status, $entry->voucherCategory]);
    }

    public function test_an_annulled_disbursement_or_voucher_is_annulled_even_when_the_amounts_agree(): void
    {
        $con = $this->database();
        $this->disbursement($con, 42, '2026-03-05', 90, status: 'N');
        $this->voucher($con, 42, [[self::BANK, 0, 90]]);
        $this->disbursement($con, 43, '2026-03-05', 90);
        $this->voucher($con, 43, [[self::BANK, 0, 90]], status: '0');

        $this->assertSame(
            [ComparacionBancoEgresoStatus::Annulled, ComparacionBancoEgresoStatus::Annulled],
            $this->statuses($this->calculate($con, '2026-03-05', '2026-03-05')),
        );
    }

    public function test_a_reversed_disbursement_is_reversed_while_its_voucher_is_active_and_annulled_otherwise(): void
    {
        $con = $this->database();
        $this->disbursement($con, 44, '2026-03-05', 90, status: 'R');
        $this->voucher($con, 44, [[self::BANK, 0, 80]]);
        $this->disbursement($con, 45, '2026-03-05', 90, status: 'R');
        $this->voucher($con, 45, [[self::BANK, 0, 90]], status: '0');

        $this->assertSame(
            [ComparacionBancoEgresoStatus::Reversed, ComparacionBancoEgresoStatus::Annulled],
            $this->statuses($this->calculate($con, '2026-03-05', '2026-03-05')),
        );
    }

    public function test_an_order_without_fund_transfer_is_ssf_over_every_other_colour(): void
    {
        $con = $this->database();
        $this->disbursement($con, 50, '2026-03-05', 90, order: 2);
        $this->disbursement($con, 51, '2026-03-05', 90, status: 'R', order: 2);
        $this->voucher($con, 51, [[self::BANK, 0, 90]]);

        $entries = $this->calculate($con, '2026-03-05', '2026-03-05');

        $this->assertSame([ComparacionBancoEgresoStatus::WithoutFunds, ComparacionBancoEgresoStatus::WithoutFunds], $this->statuses($entries));
        $this->assertSame(['SSF', 'SSF'], array_map(fn (ComparacionBancoEgresoEntry $entry): string => $entry->paymentMethod, $entries));
    }

    public function test_the_payment_method_is_that_of_the_first_row_of_the_order_and_csf_with_no_row(): void
    {
        $con = $this->database();
        $this->disbursement($con, 52, '2026-03-05', 90, order: 3);
        $this->disbursement($con, 53, '2026-03-05', 90, order: 99);

        $this->assertSame(['SSF', 'CSF'], array_map(
            fn (ComparacionBancoEgresoEntry $entry): string => $entry->paymentMethod,
            $this->calculate($con, '2026-03-05', '2026-03-05'),
        ));
    }

    public function test_a_repeated_voucher_header_multiplies_the_bank_credits(): void
    {
        $con = $this->database();
        $this->disbursement($con, 60, '2026-03-05', 100);
        $this->voucher($con, 60, [[self::BANK, 0, 100]]);
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (60, 6, '2026-03-05', '', 0, 0, 0, 0, '1')");

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([200.0, ComparacionBancoEgresoStatus::Difference], [$entry->accountingAmount, $entry->status]);
    }

    public function test_the_voucher_opens_by_the_first_type_whose_code_is_6_as_a_number(): void
    {
        $con = $this->database();
        $con->query("UPDATE tipo_comprobante SET codigo = '06', id_cat = '7' WHERE codigo = '6'");
        $this->disbursement($con, 61, '2026-03-05', 100);
        $this->voucher($con, 61, [[self::BANK, 0, 100]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame(['7', '6', '61'], [$entry->voucherCategory, $entry->voucherTypeCode, $entry->voucherNumber]);
    }

    public function test_the_voucher_does_not_open_when_type_6_has_no_row(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM tipo_comprobante WHERE codigo = '6'");
        $this->disbursement($con, 62, '2026-03-05', 100);
        $this->voucher($con, 62, [[self::BANK, 0, 100]]);

        $entry = $this->calculate($con, '2026-03-05', '2026-03-05')[0];

        $this->assertSame([ComparacionBancoEgresoStatus::Matching, '', '', ''], [$entry->status, $entry->voucherCategory, $entry->voucherTypeCode, $entry->voucherNumber]);
    }

    public function test_the_criteria_need_y_m_d_dates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ComparacionBancoEgresoCriteria('2026/01/01', '2026-03-31');
    }

    /**
     * @return list<ComparacionBancoEgresoEntry>
     */
    private function calculate(mysqli $con, string $dateFrom, string $dateTo): array
    {
        return (new ComparacionBancoEgresoCalculator($this->throwawayConnection()))->calculate(new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
    }

    /**
     * @param  list<ComparacionBancoEgresoEntry>  $entries
     * @return list<string>
     */
    private function ids(array $entries): array
    {
        return array_map(fn (ComparacionBancoEgresoEntry $entry): string => $entry->disbursementId, $entries);
    }

    /**
     * @param  list<ComparacionBancoEgresoEntry>  $entries
     * @return list<ComparacionBancoEgresoStatus>
     */
    private function statuses(array $entries): array
    {
        return array_map(fn (ComparacionBancoEgresoEntry $entry): ComparacionBancoEgresoStatus => $entry->status, $entries);
    }

    private function disbursement(mysqli $con, int $id, string $date, float $amount, string $status = 'S', int $order = 1, string $concept = '', string $movement = '201'): void
    {
        $statement = $con->prepare('INSERT INTO tesoegresos (id_egreso, id_orden, fecha, valorpago, estado, concepto, tipo_mov) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $statement->bind_param('iisdsss', $id, $order, $date, $amount, $status, $concept, $movement);
        $statement->execute();
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $number, array $lines, string $status = '1', int $type = 6): void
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
     * The disbursement and payment order tables with the legacy keys, and
     * three payment orders: 1 with funds, 2 without, and 3 whose first row
     * (movement 201) is without funds and whose reversal row is with funds.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT, nombre VARCHAR(300), estado VARCHAR(1), codigo VARCHAR(4), fijo VARCHAR(1), id_cat VARCHAR(5), tipo_movimiento INT)');
        $con->query("INSERT INTO tipo_comprobante VALUES (1, 'Recibo', 'S', '5', 'S', '2', 0), (2, 'Egreso', 'S', '6', 'S', '3', 0)");
        $con->query("CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, valorpago DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, concepto LONGTEXT NOT NULL, tipo_mov VARCHAR(3) NOT NULL, PRIMARY KEY (id_egreso, tipo_mov))");
        $con->query("CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, tipo_mov VARCHAR(3) NOT NULL DEFAULT '', medio_pago INT(1) NOT NULL, PRIMARY KEY (id_orden, tipo_mov))");
        $con->query("INSERT INTO tesoordenpago VALUES (1, '201', 1), (2, '201', 2), (3, '201', 2), (3, '401', 1)");

        return $con;
    }
}
