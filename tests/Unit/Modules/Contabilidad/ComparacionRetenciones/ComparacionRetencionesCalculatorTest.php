<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRetenciones;

use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesCalculator;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesCriteria;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesEntry;
use Modules\Contabilidad\ComparacionRetenciones\ComparacionRetencionesMode;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces cont-comparacxp.php and cont-comparaegresocxp.php,
 * quirks included; each quirk has its own test so a later fix is a deliberate
 * change.
 */
final class ComparacionRetencionesCalculatorTest extends TestCase
{
    use ThrowawayDatabase;
    use PagoTables;

    public function test_an_obligation_that_matches_its_voucher(): void
    {
        $con = $this->database();
        $this->order($con, 7, '2026-03-05', 'Pago de servicios', withholdings: 200, lines: [1000, 500], accounts: [['2401', '2436']]);
        $this->voucherLine($con, '11', 7, '2401', debit: 1500);
        $this->voucherLine($con, '11', 7, '2436', debit: 200);

        $this->assertSame([[
            'document_id' => '7',
            'date' => '2026-03-05',
            'concept' => 'Pago de servicios',
            'payment_method' => null,
            'treasury_total' => 1500.0,
            'treasury_total_formatted' => '1.500,00',
            'voucher_total' => 1500.0,
            'voucher_total_formatted' => '1.500,00',
            'treasury_withholdings' => 200.0,
            'treasury_withholdings_formatted' => '200,00',
            'voucher_withholdings' => 200.0,
            'voucher_withholdings_formatted' => '200,00',
            'status' => '',
            'status_label' => '',
            'voucher_category' => '2',
            'voucher_type' => '11',
        ]], $this->arrays($this->calculate($con, ComparacionRetencionesMode::Payable)));
    }

    public function test_an_obligation_whose_total_or_withholdings_differ_is_a_difference(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', 'Total', withholdings: 0, lines: [1000], accounts: [['2401', '2436']]);
        $this->voucherLine($con, '11', 1, '2401', debit: 900);
        $this->order($con, 2, '2026-03-05', 'Retenciones', withholdings: 100, lines: [1000], accounts: [['2401', '2436']]);
        $this->voucherLine($con, '11', 2, '2401', debit: 1000);
        $this->order($con, 3, '2026-03-05', 'Igual', withholdings: 0, lines: [1000], accounts: [['2401', '2436']]);
        $this->voucherLine($con, '11', 3, '2401', debit: 1000);

        $this->assertSame(['difference', 'difference', ''], array_map(fn (ComparacionRetencionesEntry $entry): string => $entry->status->value, $this->calculate($con, ComparacionRetencionesMode::Payable)));
    }

    public function test_quirk_the_accounting_withholdings_of_an_obligation_are_the_debit_of_the_credit_accounts(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 300, lines: [1000], accounts: [['2401', '2436']]);
        $this->voucherLine($con, '11', 1, '2401', debit: 1000);
        $this->voucherLine($con, '11', 1, '2436', debit: 50, credit: 300);

        $entry = $this->calculate($con, ComparacionRetencionesMode::Payable)[0];

        $this->assertSame([50.0, 'difference'], [$entry->voucherWithholdings, $entry->status->value]);
    }

    public function test_a_reversed_obligation_is_reversed_whatever_its_amounts(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [1000], accounts: [['2401', '2436']], status: 'R');

        $this->assertSame('reversed', $this->calculate($con, ComparacionRetencionesMode::Payable)[0]->status->value);
    }

    public function test_quirk_the_obligation_amounts_are_compared_without_rounding(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [1000.004], accounts: [['2401', '2436']]);
        $this->voucherLine($con, '11', 1, '2401', debit: 1000);

        $entry = $this->calculate($con, ComparacionRetencionesMode::Payable)[0];

        $this->assertSame(['difference', '1.000,00', '1.000,00'], [$entry->status->value, $entry->toArray()['treasury_total_formatted'], $entry->toArray()['voucher_total_formatted']]);
    }

    public function test_only_the_positive_lines_of_the_order_count_and_only_movement_201(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [1000, -300, 0], accounts: [['2401', '2436']]);
        $con->query("INSERT INTO tesoordenpago_det (id_orden, valor, tipo_mov) VALUES (1, 700, '401')");
        $this->voucherLine($con, '11', 1, '2401', debit: 1000);
        $this->order($con, 2, '2026-03-05', 'Reversión', withholdings: 0, lines: [5], accounts: [], movement: '401');

        $entries = $this->calculate($con, ComparacionRetencionesMode::Payable);

        $this->assertSame(['1'], array_map(fn (ComparacionRetencionesEntry $entry): string => $entry->documentId, $entries));
        $this->assertSame([1000.0, ''], [$entries[0]->treasuryTotal, $entries[0]->status->value]);
    }

    public function test_an_account_repeated_in_the_accounting_counts_once_and_other_voucher_types_do_not_count(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [1000], accounts: [['2401', '2436'], ['2401', '2436']]);
        $this->voucherLine($con, '11', 1, '2401', debit: 600);
        $this->voucherLine($con, '11', 1, '2401', debit: 400);
        $this->voucherLine($con, '6', 1, '2401', debit: 999);

        $this->assertSame([1000.0, 0.0], [$this->calculate($con, ComparacionRetencionesMode::Payable)[0]->voucherTotal, $this->calculate($con, ComparacionRetencionesMode::Payable)[0]->voucherWithholdings]);
    }

    public function test_an_order_without_lines_or_accounting_has_zeros(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [], accounts: []);

        $entry = $this->calculate($con, ComparacionRetencionesMode::Payable)[0];

        $this->assertSame([0.0, 0.0, 0.0, 0.0, ''], [$entry->treasuryTotal, $entry->voucherTotal, $entry->treasuryWithholdings, $entry->voucherWithholdings, $entry->status->value]);
    }

    public function test_the_period_is_inclusive_filters_only_with_both_dates_and_an_inverted_one_lists_nothing(): void
    {
        $con = $this->database();
        foreach ([[1, '2026-02-28'], [2, '2026-03-01'], [3, '2026-03-31'], [4, '2026-04-01']] as [$id, $date]) {
            $this->order($con, $id, $date, '', withholdings: 0, lines: [], accounts: []);
        }
        $ids = fn (ComparacionRetencionesCriteria $criteria): array => array_map(fn (ComparacionRetencionesEntry $entry): string => $entry->documentId, $this->calculate($con, ComparacionRetencionesMode::Payable, $criteria));

        $this->assertSame(['2', '3'], $ids(new ComparacionRetencionesCriteria('2026-03-01', '2026-03-31')));
        $this->assertSame(['1', '2', '3', '4'], $ids(new ComparacionRetencionesCriteria()));
        $this->assertSame(['1', '2', '3', '4'], $ids(new ComparacionRetencionesCriteria('2026-03-01')));
        $this->assertSame([], $ids(new ComparacionRetencionesCriteria('2026-03-31', '2026-03-01')));
    }

    public function test_a_voucher_type_without_a_category_row_opens_nothing(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM tipo_comprobante WHERE codigo = '11'");
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [], accounts: []);

        $entry = $this->calculate($con, ComparacionRetencionesMode::Payable)[0];

        $this->assertSame(['', ''], [$entry->voucherCategory, $entry->voucherType]);
    }

    public function test_a_disbursement_that_matches_its_voucher(): void
    {
        $con = $this->database();
        $this->order($con, 7, '2026-03-05', 'Obligación', withholdings: 200, lines: [1000, 500], accounts: [['2401', '2436']]);
        $this->disbursement($con, 40, 7, '2026-03-06', 'Pago de la obligación 7', total: 1300);
        $this->voucherLine($con, '6', 40, '2436', debit: 1500);
        $this->voucherLine($con, '6', 40, '111005001', credit: 1100);

        $this->assertSame([[
            'document_id' => '40',
            'date' => '2026-03-06',
            'concept' => 'Pago de la obligación 7',
            'payment_method' => 'CSF',
            'treasury_total' => 1500.0,
            'treasury_total_formatted' => '1.500,00',
            'voucher_total' => 1500.0,
            'voucher_total_formatted' => '1.500,00',
            'treasury_withholdings' => 200.0,
            'treasury_withholdings_formatted' => '200,00',
            'voucher_withholdings' => 200.0,
            'voucher_withholdings_formatted' => '200,00',
            'status' => '',
            'status_label' => '',
            'voucher_category' => '2',
            'voucher_type' => '6',
        ]], $this->arrays($this->calculate($con, ComparacionRetencionesMode::Disbursement)));
    }

    public function test_un_pago_parcial_se_compara_con_lo_que_pago_y_retuvo(): void
    {
        $con = $this->database();
        $this->order($con, 7, '2026-03-05', 'Obligación', withholdings: 200, lines: [1000, 500], accounts: [['2401', '2436']]);
        $this->disbursement($con, 40, 7, '2026-03-06', 'Primer pago', total: 750);
        $con->query('INSERT INTO tesoegresos_det (id_egreso, id_orden_det, id_orden, valor_bruto, valor_retencion, valor_neto) VALUES (40, 1, 7, 500, 100, 400), (40, 2, 7, 250, 0, 250)');
        $this->voucherLine($con, '6', 40, '2401', debit: 750);
        $this->voucherLine($con, '6', 40, '111005001', credit: 650);

        $entry = $this->calculate($con, ComparacionRetencionesMode::Disbursement)[0]->toArray();

        $this->assertSame([750.0, 100.0], [$entry['treasury_total'], $entry['treasury_withholdings']]);
    }

    public function test_a_disbursement_that_differs_is_ssf_unless_it_is_paid_with_funds(): void
    {
        $con = $this->database();
        foreach ([[1, 1], [2, 2], [3, 0]] as [$id, $method]) {
            $this->order($con, $id, '2026-03-05', '', withholdings: 0, lines: [1000], accounts: [['2401', '2436']], method: $method);
            $this->disbursement($con, 10 + $id, $id, '2026-03-05', '', total: 0);
        }

        $this->assertSame(
            [['CSF', 'difference'], ['SSF', 'without_funds'], ['SSF', 'without_funds']],
            array_map(fn (ComparacionRetencionesEntry $entry): array => [$entry->paymentMethod, $entry->status->value], $this->calculate($con, ComparacionRetencionesMode::Disbursement)),
        );
    }

    public function test_a_disbursement_that_matches_is_not_painted_whatever_its_payment_method(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [], accounts: [], method: 2);
        $this->disbursement($con, 11, 1, '2026-03-05', '', total: 0);

        $this->assertSame(['SSF', ''], [$this->calculate($con, ComparacionRetencionesMode::Disbursement)[0]->paymentMethod, $this->calculate($con, ComparacionRetencionesMode::Disbursement)[0]->status->value]);
    }

    public function test_the_disbursement_amounts_are_compared_rounded_to_cents(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [1000.004], accounts: [['2401', '2436']]);
        $this->disbursement($con, 11, 1, '2026-03-05', '', total: 0);
        $this->voucherLine($con, '6', 11, '2436', debit: 1000);
        $this->order($con, 2, '2026-03-05', '', withholdings: 0, lines: [1000.02], accounts: [['2401', '2436']]);
        $this->disbursement($con, 12, 2, '2026-03-05', '', total: 0);
        $this->voucherLine($con, '6', 12, '2436', debit: 1000);

        $this->assertSame(['', 'difference'], array_map(fn (ComparacionRetencionesEntry $entry): string => $entry->status->value, $this->calculate($con, ComparacionRetencionesMode::Disbursement)));
    }

    public function test_quirk_a_disbursement_is_never_reversed_because_the_order_id_is_compared_with_r(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [1000], accounts: [['2401', '2436']], status: 'R');
        $this->disbursement($con, 11, 1, '2026-03-05', '', total: 0);

        $this->assertSame('difference', $this->calculate($con, ComparacionRetencionesMode::Disbursement)[0]->status->value);
    }

    public function test_the_accounting_withholdings_of_a_disbursement_are_its_total_minus_the_credit_of_the_1110_accounts(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-03-05', '', withholdings: 0, lines: [], accounts: []);
        $this->disbursement($con, 11, 1, '2026-03-05', '', total: 1000.456);
        $this->voucherLine($con, '6', 11, '111005001', credit: 400);
        $this->voucherLine($con, '6', 11, '1110', credit: 100);
        $this->voucherLine($con, '6', 11, '1112', credit: 999);
        $this->voucherLine($con, '11', 11, '111005001', credit: 777);
        $this->disbursement($con, 12, 1, '2026-03-05', '', total: 250);

        $withholdings = array_map(fn (ComparacionRetencionesEntry $entry): float => $entry->voucherWithholdings, $this->calculate($con, ComparacionRetencionesMode::Disbursement));

        $this->assertSame([500.46, 250.0], $withholdings);
    }

    public function test_the_disbursement_vouchers_are_found_by_the_disbursement_number_not_the_order_s(): void
    {
        $con = $this->database();
        $this->order($con, 5, '2026-03-05', '', withholdings: 0, lines: [300], accounts: [['2401', '2436']]);
        $this->disbursement($con, 9, 5, '2026-03-05', '', total: 0);
        $this->voucherLine($con, '6', 5, '2436', debit: 300);
        $this->voucherLine($con, '6', 9, '2436', debit: 120);

        $this->assertSame(120.0, $this->calculate($con, ComparacionRetencionesMode::Disbursement)[0]->voucherTotal);
    }

    public function test_the_disbursements_are_the_orders_with_one_and_the_period_is_the_disbursement_s(): void
    {
        $con = $this->database();
        $this->order($con, 1, '2026-01-10', 'Con egreso', withholdings: 0, lines: [], accounts: []);
        $this->order($con, 2, '2026-03-10', 'Sin egreso', withholdings: 0, lines: [], accounts: []);
        $this->order($con, 3, '2026-03-10', 'Reversión', withholdings: 0, lines: [], accounts: [], movement: '401');
        $this->disbursement($con, 11, 1, '2026-03-20', 'Egreso de la obligación 1', total: 0);
        $this->disbursement($con, 13, 3, '2026-03-20', 'Egreso de una reversión', total: 0);

        $documents = fn (ComparacionRetencionesCriteria $criteria): array => array_map(fn (ComparacionRetencionesEntry $entry): string => $entry->documentId, $this->calculate($con, ComparacionRetencionesMode::Disbursement, $criteria));

        $this->assertSame(['11'], $documents(new ComparacionRetencionesCriteria('2026-03-01', '2026-03-31')));
        $this->assertSame([], $documents(new ComparacionRetencionesCriteria('2026-01-01', '2026-01-31')));
        $this->assertSame(['11'], $documents(new ComparacionRetencionesCriteria()));
    }

    /**
     * @return list<ComparacionRetencionesEntry>
     */
    private function calculate(mysqli $con, ComparacionRetencionesMode $mode, ?ComparacionRetencionesCriteria $criteria = null): array
    {
        return (new ComparacionRetencionesCalculator($this->throwawayConnection()))->calculate($mode, $criteria ?? new ComparacionRetencionesCriteria());
    }

    /**
     * @param  list<ComparacionRetencionesEntry>  $entries
     * @return list<array<string, mixed>>
     */
    private function arrays(array $entries): array
    {
        return array_map(fn (ComparacionRetencionesEntry $entry): array => $entry->toArray(), $entries);
    }

    /**
     * @param  list<int|float>  $lines  the values of the order's lines
     * @param  list<array{0: string, 1: string}>  $accounts  debit and credit account of each line of the order's accounting
     */
    private function order(mysqli $con, int $id, string $date, string $concept, float $withholdings, array $lines, array $accounts, string $status = 'S', string $movement = '201', int $method = 1): void
    {
        $statement = $con->prepare('INSERT INTO tesoordenpago (id_orden, fecha, vigencia, conceptorden, valorretenciones, estado, tipo_mov, medio_pago) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $year = substr($date, 0, 4);
        $statement->bind_param('isssdssi', $id, $date, $year, $concept, $withholdings, $status, $movement, $method);
        $statement->execute();
        foreach ($lines as $value) {
            $amount = (float) $value;
            $statement = $con->prepare('INSERT INTO tesoordenpago_det (id_orden, valor, tipo_mov) VALUES (?, ?, ?)');
            $statement->bind_param('ids', $id, $amount, $movement);
            $statement->execute();
        }
        foreach ($accounts as [$debit, $credit]) {
            $statement = $con->prepare('INSERT INTO tesoordenpago_cuenta (id_orden, cuenta_deb, cuenta_cred) VALUES (?, ?, ?)');
            $statement->bind_param('iss', $id, $debit, $credit);
            $statement->execute();
        }
    }

    private function disbursement(mysqli $con, int $id, int $orderId, string $date, string $concept, float $total): void
    {
        $statement = $con->prepare('INSERT INTO tesoegresos (id_egreso, id_orden, fecha, valortotal, concepto) VALUES (?, ?, ?, ?, ?)');
        $statement->bind_param('iisds', $id, $orderId, $date, $total, $concept);
        $statement->execute();
    }

    private function voucherLine(mysqli $con, string $type, int $number, string $account, float $debit = 0, float $credit = 0): void
    {
        $statement = $con->prepare('INSERT INTO comprobante_det (cuenta, valdebito, valcredito, tipo_comp, numerotipo) VALUES (?, ?, ?, ?, ?)');
        $statement->bind_param('sddsi', $account, $debit, $credit, $type, $number);
        $statement->execute();
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createPagoTables($con);
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tesoordenpago (id_orden FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, conceptorden VARCHAR(300) NOT NULL, valorretenciones DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL, medio_pago INT NOT NULL, PRIMARY KEY (id_orden, tipo_mov))');
        $con->query('CREATE TABLE tesoordenpago_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden FLOAT NOT NULL, valor DOUBLE NOT NULL, tipo_mov VARCHAR(3) NULL)');
        $con->query('CREATE TABLE tesoordenpago_cuenta (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT NOT NULL, cuenta_deb VARCHAR(20) NOT NULL, cuenta_cred VARCHAR(20) NOT NULL)');
        $con->query('CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL PRIMARY KEY, id_orden DOUBLE NOT NULL, fecha DATE NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(300) NOT NULL)');
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL)');
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat) VALUES ('Obligación', 'S', '11', 'S', '2'), ('Egreso', 'S', '6', 'S', '2')");

        return $con;
    }
}
