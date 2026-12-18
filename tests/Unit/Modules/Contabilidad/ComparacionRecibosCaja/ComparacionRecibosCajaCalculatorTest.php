<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionRecibosCaja;

use Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaCalculator;
use Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaEntry;
use Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaStatus;
use Modules\Contabilidad\ComparacionRecibosCaja\ComparacionRecibosCajaSource;
use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the legacy cash receipt and public services
 * comparison pages (adm-reciboscaja-cont.php and cont-recibocajasp-cont.php),
 * quirks included; each quirk has its own test so a later fix is a deliberate
 * change.
 */
final class ComparacionRecibosCajaCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_a_cash_receipt_that_matches_its_voucher(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 10, '2026-03-05', 1500, description: 'Recibo de caja de marzo');
        $this->voucher($con, 10, 5, [[self::BANK, 1500, 0], ['4105', 0, 1500]]);

        $this->assertSame([[
            'document_id' => '10',
            'concept' => 'Recibo de caja de marzo',
            'treasury_status' => 'S',
            'voucher_status' => 'S',
            'treasury_amount' => 1500.0,
            'treasury_amount_formatted' => '1.500,00',
            'voucher_amount' => 1500.0,
            'voucher_amount_formatted' => '1.500,00',
            'difference' => 0.0,
            'difference_formatted' => '0,00',
            'status' => '',
            'is_annulled_text' => false,
            'voucher_type' => '5',
            'voucher_category' => '1',
        ]], array_map(fn (ComparacionRecibosCajaEntry $entry): array => $entry->toArray(), $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt)));
    }

    public function test_the_receipts_of_the_period_are_inclusive_and_the_amounts_are_compared_in_whole_pesos(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 11, '2026-03-01', 1000.4);
        $this->voucher($con, 11, 5, [[self::BANK, 1000, 0]]);
        $this->cashReceipt($con, 12, '2026-03-31', 1000.6);
        $this->voucher($con, 12, 5, [[self::BANK, 1000, 0]]);
        $this->cashReceipt($con, 13, '2026-04-01', 5);
        $this->cashReceipt($con, 14, '2026-02-28', 5);

        $entries = $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt);

        $this->assertSame(['11', '12'], $this->sortedIds($entries));
        $byId = $this->byId($entries);
        $this->assertSame([0.0, ComparacionRecibosCajaStatus::Matching], [$byId['11']->difference, $byId['11']->status]);
        $this->assertSame([1001.0, 1.0, ComparacionRecibosCajaStatus::Difference], [$byId['12']->treasuryAmount, $byId['12']->difference, $byId['12']->status]);
    }

    public function test_an_inverted_period_lists_nothing(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 15, '2026-03-05', 100);

        $this->assertSame([], $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt, '2026-03-31', '2026-03-01'));
    }

    public function test_quirk_the_cash_receipt_difference_adds_the_voucher_credit_that_the_screen_does_not_show(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 16, '2026-03-05', 1000);
        $this->voucher($con, 16, 5, [[self::BANK, 1000, 50], ['4105', 0, 1000]]);

        $entry = $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt)[0];

        $this->assertSame([1000.0, 50.0, ComparacionRecibosCajaStatus::Difference], [$entry->voucherAmount, $entry->difference, $entry->status]);
    }

    public function test_only_the_lines_of_accounts_starting_with_11_count_and_those_of_the_receipt_voucher_type(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 17, '2026-03-05', 700);
        $this->voucher($con, 17, 5, [['111005001', 400, 0], ['1110', 300, 0], ['1305', 999, 0], ['1', 5, 0]]);
        $this->voucher($con, 17, 30, [['111005001', 999, 0]]);

        $entry = $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt)[0];

        $this->assertSame([700.0, 0.0], [$entry->voucherAmount, $entry->difference]);
    }

    public function test_the_cash_receipts_are_annulled_when_the_voucher_is_not_active_or_the_receipt_is_annulled_whatever_the_amounts(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 18, '2026-03-05', 100);
        $this->cashReceipt($con, 19, '2026-03-05', 100, status: 'N');
        $this->voucher($con, 19, 5, [[self::BANK, 100, 0]]);
        $this->cashReceipt($con, 20, '2026-03-05', 100);
        $this->voucher($con, 20, 5, [[self::BANK, 100, 0]], status: '0');
        $this->cashReceipt($con, 21, '2026-03-05', 100);
        $this->voucher($con, 21, 5, [[self::BANK, 100, 0]], status: '2');
        $this->cashReceipt($con, 22, '2026-03-05', 100, status: 'R');
        $this->voucher($con, 22, 5, [[self::BANK, 100, 0]]);

        $byId = $this->byId($this->calculate($con, ComparacionRecibosCajaSource::CashReceipt));

        $this->assertSame(
            ['18' => 'annulled', '19' => 'annulled', '20' => 'annulled', '21' => 'annulled', '22' => ''],
            array_map(fn (ComparacionRecibosCajaEntry $entry): string => $entry->status->value, $byId),
        );
        $this->assertSame(['N', 'S', 'N', 'N', 'S'], array_map(fn (ComparacionRecibosCajaEntry $entry): string => $entry->voucherStatus(), array_values($byId)));
        $this->assertFalse($byId['19']->isAnnulledText);
    }

    public function test_the_receipts_of_the_excluded_list_are_left_out_only_when_the_tenant_network_has_their_entity(): void
    {
        $con = $this->database();
        foreach ([1187, 1188, 1189, 1190, 2442, 2443, 3208, 3209, 3210] as $id) {
            $this->cashReceipt($con, $id, '2026-03-05', 100);
        }

        $excluded = (new ComparacionRecibosCajaCalculator($this->throwawayConnection(), fn (): bool => true))->calculate(ComparacionRecibosCajaSource::CashReceipt, new ComparacionBancoEgresoCriteria('2026-03-01', '2026-03-31'));
        $kept = (new ComparacionRecibosCajaCalculator($this->throwawayConnection(), fn (): bool => false))->calculate(ComparacionRecibosCajaSource::CashReceipt, new ComparacionBancoEgresoCriteria('2026-03-01', '2026-03-31'));

        $this->assertSame(['1187', '1190', '3210'], $this->sortedIds($excluded));
        $this->assertCount(9, $kept);
    }

    public function test_quirk_the_cash_receipts_are_grouped_by_id_and_a_repeated_id_comes_once(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 23, '2026-03-05', 100);
        $this->cashReceipt($con, 23, '2026-03-06', 100, key: 2);

        $this->assertSame(['23'], $this->sortedIds($this->calculate($con, ComparacionRecibosCajaSource::CashReceipt)));
    }

    public function test_quirk_a_repeated_voucher_header_repeats_its_lines_in_the_sums(): void
    {
        $con = $this->database();
        $this->cashReceipt($con, 24, '2026-03-05', 100);
        $this->voucher($con, 24, 5, [[self::BANK, 100, 0]]);
        $this->voucher($con, 24, 5, [], status: '0');

        $entry = $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt)[0];

        /* The lines are joined to their headers, so each counts once per header. */
        $this->assertSame([200.0, -100.0, ComparacionRecibosCajaStatus::Difference], [$entry->voucherAmount, $entry->difference, $entry->status]);
    }

    public function test_the_public_services_receipts_carry_their_concept_and_use_the_type_30_voucher(): void
    {
        $con = $this->database();
        $this->publicServiceReceipt($con, 30, '2026-03-05', 800, concept: 'Agua');
        $this->voucher($con, 30, 30, [[self::BANK, 800, 0]]);
        $this->voucher($con, 30, 5, [[self::BANK, 1, 0]]);

        $entry = $this->calculate($con, ComparacionRecibosCajaSource::PublicServiceReceipt)[0];

        $this->assertSame(['30', 'Agua', 800.0, 0.0, ComparacionRecibosCajaStatus::Matching], [$entry->documentId, $entry->concept, $entry->voucherAmount, $entry->difference, $entry->status]);
    }

    public function test_quirk_the_public_services_double_click_opens_the_cash_receipt_voucher_type(): void
    {
        $con = $this->database();
        $this->publicServiceReceipt($con, 31, '2026-03-05', 800);

        $entry = $this->calculate($con, ComparacionRecibosCajaSource::PublicServiceReceipt)[0];

        $this->assertSame(['5', '1'], [$entry->voucherType, $entry->voucherCategory]);
    }

    public function test_quirk_the_public_services_difference_ignores_the_voucher_credit_and_the_receipts_are_not_excluded(): void
    {
        $con = $this->database();
        foreach ([1188, 1189] as $id) {
            $this->publicServiceReceipt($con, $id, '2026-03-05', 800);
            $this->voucher($con, $id, 30, [[self::BANK, 800, 300]]);
        }

        $entries = (new ComparacionRecibosCajaCalculator($this->throwawayConnection(), fn (): bool => true))->calculate(ComparacionRecibosCajaSource::PublicServiceReceipt, new ComparacionBancoEgresoCriteria('2026-03-01', '2026-03-31'));

        $this->assertSame(['1188', '1189'], $this->sortedIds($entries));
        $this->assertSame([0.0, ComparacionRecibosCajaStatus::Matching], [$entries[0]->difference, $entries[0]->status]);
    }

    public function test_the_public_services_receipts_with_another_status_than_the_voucher_s_or_n_are_a_mismatch(): void
    {
        $con = $this->database();
        $this->publicServiceReceipt($con, 32, '2026-03-05', 100, status: 'S');
        $this->voucher($con, 32, 30, [[self::BANK, 100, 0]]);
        $this->publicServiceReceipt($con, 33, '2026-03-05', 100, status: 'S');
        $this->publicServiceReceipt($con, 34, '2026-03-05', 100, status: 'N');
        $this->voucher($con, 34, 30, [[self::BANK, 100, 0]]);
        $this->publicServiceReceipt($con, 35, '2026-03-05', 100, status: 'R');
        $this->voucher($con, 35, 30, [[self::BANK, 100, 0]]);
        $this->publicServiceReceipt($con, 36, '2026-03-05', 100, status: 'N');
        $this->publicServiceReceipt($con, 37, '2026-03-05', 150, status: 'S');
        $this->voucher($con, 37, 30, [[self::BANK, 100, 0]]);

        $byId = $this->byId($this->calculate($con, ComparacionRecibosCajaSource::PublicServiceReceipt));

        $this->assertSame(
            ['32' => '', '33' => 'status_mismatch', '34' => 'status_mismatch', '35' => 'status_mismatch', '36' => 'difference', '37' => 'difference'],
            array_map(fn (ComparacionRecibosCajaEntry $entry): string => $entry->status->value, $byId),
        );
    }

    public function test_quirk_the_public_services_receipt_annulled_in_treasury_is_marked_in_text_whatever_its_colour(): void
    {
        $con = $this->database();
        $this->publicServiceReceipt($con, 38, '2026-03-05', 100, status: 'N');
        $this->publicServiceReceipt($con, 39, '2026-03-05', 100, status: 'N');
        $this->voucher($con, 39, 30, [[self::BANK, 100, 0]]);
        $this->publicServiceReceipt($con, 40, '2026-03-05', 100, status: 'S');
        $this->voucher($con, 40, 30, [[self::BANK, 100, 0]]);

        $byId = $this->byId($this->calculate($con, ComparacionRecibosCajaSource::PublicServiceReceipt));

        $this->assertSame(['38' => true, '39' => true, '40' => false], array_map(fn (ComparacionRecibosCajaEntry $entry): bool => $entry->isAnnulledText, $byId));
        $this->assertSame(['38' => 'difference', '39' => 'status_mismatch', '40' => ''], array_map(fn (ComparacionRecibosCajaEntry $entry): string => $entry->status->value, $byId));
    }

    public function test_the_voucher_category_is_blank_when_the_type_is_not_catalogued(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tipo_comprobante');
        $this->cashReceipt($con, 41, '2026-03-05', 100);

        $this->assertSame('', $this->calculate($con, ComparacionRecibosCajaSource::CashReceipt)[0]->voucherCategory);
    }

    public function test_quirk_an_entity_without_public_services_lists_nothing(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE servreciboscaja');

        $this->assertSame([], $this->calculate($con, ComparacionRecibosCajaSource::PublicServiceReceipt));
    }

    /**
     * @return list<ComparacionRecibosCajaEntry>
     */
    private function calculate(mysqli $con, ComparacionRecibosCajaSource $source, string $dateFrom = '2026-03-01', string $dateTo = '2026-03-31'): array
    {
        return (new ComparacionRecibosCajaCalculator($this->throwawayConnection(), fn (): bool => false))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
    }

    /**
     * @param  list<ComparacionRecibosCajaEntry>  $entries
     * @return list<string>
     */
    private function sortedIds(array $entries): array
    {
        $ids = array_map(fn (ComparacionRecibosCajaEntry $entry): string => $entry->documentId, $entries);
        sort($ids, SORT_NATURAL);

        return $ids;
    }

    /**
     * @param  list<ComparacionRecibosCajaEntry>  $entries
     * @return array<string, ComparacionRecibosCajaEntry>
     */
    private function byId(array $entries): array
    {
        $byId = [];
        foreach ($entries as $entry) {
            $byId[$entry->documentId] = $entry;
        }
        ksort($byId, SORT_NATURAL);

        return $byId;
    }

    private function cashReceipt(mysqli $con, int $id, string $date, float|int $value, string $status = 'S', string $description = '', int $key = 0): void
    {
        $amount = (float) $value;
        $statement = $con->prepare('INSERT INTO tesoreciboscaja (id_recibos, valor, estado, id_comp, descripcion, fecha) VALUES (?, ?, ?, ?, ?, ?)');
        $statement->bind_param('idsiss', $id, $amount, $status, $key, $description, $date);
        $statement->execute();
    }

    private function publicServiceReceipt(mysqli $con, int $id, string $date, float|int $value, string $status = 'S', string $concept = ''): void
    {
        $amount = (float) $value;
        $key = 0;
        $statement = $con->prepare('INSERT INTO servreciboscaja (id_recibos, valor, estado, id_comp, recaudado, fecha) VALUES (?, ?, ?, ?, ?, ?)');
        $statement->bind_param('idsiss', $id, $amount, $status, $key, $concept, $date);
        $statement->execute();
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $number, int $type, array $lines, string $status = '1'): void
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
     * The receipt tables with the legacy columns the reports read (the
     * production types: float ids, double values), the voucher tables and the
     * voucher type catalogue.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL, tipo_movimiento INT NOT NULL)');
        foreach (['5', '30'] as $code) {
            $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('TIPO {$code}', 'S', '{$code}', 'S', '1', 0)");
        }
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, id_comp INT NOT NULL, descripcion VARCHAR(100) NOT NULL, fecha DATE NOT NULL)');
        $con->query('CREATE TABLE servreciboscaja (id_recibos DOUBLE NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, id_comp INT NOT NULL, recaudado VARCHAR(8) NOT NULL, fecha DATE NOT NULL)');

        return $con;
    }
}
