<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionIngresos;

use Modules\Contabilidad\ComparacionBancoEgreso\ComparacionBancoEgresoCriteria;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosCalculator;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosEntry;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosStatus;
use Modules\Contabilidad\ComparacionIngresos\ComparacionIngresosSource;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the seven legacy income comparison pages
 * (cont-comparacion-ingresosInternos-contabilidad.php and its siblings),
 * quirks included; each quirk has its own test so a later fix is a deliberate
 * change.
 */
final class ComparacionIngresosCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    public function test_an_internal_income_that_matches_its_voucher(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 10, '2026-03-05', [600, 400]);
        $this->voucher($con, 10, 25, [[self::BANK, 1000, 0], ['4105', 0, 1000]], concept: 'Ingreso interno de marzo');

        $this->assertSame([[
            'document_id' => '10',
            'date' => '2026-03-05',
            'date_formatted' => '05/03/2026',
            'payment_method' => null,
            'concept' => 'Ingreso interno de marzo',
            'income_amount' => 1000.0,
            'income_amount_formatted' => '1.000,00',
            'voucher_amount' => 1000.0,
            'voucher_amount_formatted' => '1.000,00',
            'difference' => 0.0,
            'difference_formatted' => '0,00',
            'status' => '',
            'voucher_type' => '25',
            'voucher_category' => '1',
        ]], array_map(fn (ComparacionIngresosEntry $entry): array => $entry->toArray(), $this->calculate($con, ComparacionIngresosSource::InternalIncome)));
    }

    public function test_the_documents_are_the_active_ones_of_the_period_from_the_first_id_to_the_last(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 22, '2026-03-31', [100]);
        $this->internalIncome($con, 20, '2026-03-01', [100]);
        $this->internalIncome($con, 21, '2026-03-10', [100], status: 'N');
        $this->internalIncome($con, 23, '2026-04-01', [100]);
        $this->internalIncome($con, 19, '2026-02-28', [100]);

        $this->assertSame(['20', '22'], $this->ids($this->calculate($con, ComparacionIngresosSource::InternalIncome)));
    }

    public function test_an_inverted_period_lists_nothing(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 20, '2026-03-01', [100]);

        $this->assertSame([], $this->calculate($con, ComparacionIngresosSource::InternalIncome, '2026-03-31', '2026-03-01'));
    }

    public function test_only_the_active_detail_lines_add_to_the_income_and_a_document_without_them_is_zero(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 30, '2026-03-05', [100, 50], annulledLines: [900]);
        $this->internalIncome($con, 31, '2026-03-05', []);

        [$withLines, $withoutLines] = $this->calculate($con, ComparacionIngresosSource::InternalIncome);

        $this->assertSame([150.0, 0.0], [$withLines->incomeAmount, $withoutLines->incomeAmount]);
    }

    public function test_only_the_lines_of_accounts_starting_with_11_count_as_bank_and_it_is_debit_minus_credit(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 32, '2026-03-05', [500]);
        $this->voucher($con, 32, 25, [['111005001', 700, 100], ['1110', 50, 0], ['1305', 999, 0], ['1', 5, 0], ['4105', 0, 999]]);
        $this->voucher($con, 32, 27, [['111005001', 999, 0]]);

        $entry = $this->calculate($con, ComparacionIngresosSource::InternalIncome)[0];

        $this->assertSame([650.0, -150.0], [$entry->voucherAmount, $entry->difference]);
    }

    public function test_a_document_without_a_voucher_has_no_concept_and_a_zero_bank_value(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 33, '2026-03-05', [200]);

        $entry = $this->calculate($con, ComparacionIngresosSource::InternalIncome)[0];

        $this->assertSame(['', 0.0, 200.0, ComparacionIngresosStatus::Difference], [$entry->concept, $entry->voucherAmount, $entry->difference, $entry->status]);
    }

    public function test_quirk_the_concept_is_read_from_the_first_header_and_the_lines_are_not_repeated(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 34, '2026-03-05', [100]);
        $this->voucher($con, 34, 25, [[self::BANK, 100, 0]], concept: 'Primero');
        $this->voucher($con, 34, 25, [], concept: 'Segundo');

        $entry = $this->calculate($con, ComparacionIngresosSource::InternalIncome)[0];

        $this->assertSame(['Primero', 100.0, ComparacionIngresosStatus::Matching], [$entry->concept, $entry->voucherAmount, $entry->status]);
    }

    public function test_quirk_internal_income_and_ica_differ_from_a_cent_but_not_below_it(): void
    {
        $con = $this->database();
        $this->internalIncome($con, 35, '2026-03-05', [100.004]);
        $this->voucher($con, 35, 25, [[self::BANK, 100, 0]]);
        $this->internalIncome($con, 36, '2026-03-05', [100.01]);
        $this->voucher($con, 36, 25, [[self::BANK, 100, 0]]);
        $this->icaWithholding($con, 7, '2026-03-05', [100.004]);
        $this->voucher($con, 7, 43, [[self::BANK, 100, 0]]);
        $this->icaWithholding($con, 8, '2026-03-05', [100.01]);
        $this->voucher($con, 8, 43, [[self::BANK, 100, 0]]);

        $this->assertSame([ComparacionIngresosStatus::Matching, ComparacionIngresosStatus::Difference], $this->statuses($this->calculate($con, ComparacionIngresosSource::InternalIncome)));
        $this->assertSame([ComparacionIngresosStatus::Matching, ComparacionIngresosStatus::Difference], $this->statuses($this->calculate($con, ComparacionIngresosSource::IcaWithholding)));
    }

    public function test_the_ica_withholdings_come_by_their_id_and_their_lines_by_the_header_id(): void
    {
        $con = $this->database();
        $this->icaWithholding($con, 9, '2026-03-05', [300], status: 'S');
        $this->icaWithholding($con, 10, '2026-03-06', [300], status: 'R');
        $this->voucher($con, 9, 43, [[self::BANK, 300, 0]], concept: 'Retención ICA de marzo');

        $entries = $this->calculate($con, ComparacionIngresosSource::IcaWithholding);

        $this->assertSame(['9'], $this->ids($entries));
        $this->assertSame(['Retención ICA de marzo', '43', ComparacionIngresosStatus::Matching], [$entries[0]->concept, $entries[0]->voucherType, $entries[0]->status]);
    }

    public function test_quirk_the_collections_to_classify_differ_from_100_and_not_below_it(): void
    {
        $con = $this->database();
        foreach ([[40, 1099.99], [41, 1100], [42, 900], [43, 901]] as [$id, $income]) {
            $this->unclassifiedCollection($con, $id, '2026-03-05', [$income], concept: 'Recaudo '.$id);
            $this->voucher($con, $id, 27, [[self::BANK, 1000, 0]]);
        }

        $entries = $this->calculate($con, ComparacionIngresosSource::UnclassifiedCollection);

        $this->assertSame([
            ComparacionIngresosStatus::Matching,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Matching,
        ], $this->statuses($entries));
        $this->assertSame('Recaudo 40', $entries[0]->concept);
    }

    public function test_quirk_the_collections_to_classify_and_by_transfer_print_the_income_and_the_difference_in_whole_pesos(): void
    {
        $con = $this->database();
        $this->unclassifiedCollection($con, 44, '2026-03-05', [1000.6]);
        $this->voucher($con, 44, 27, [[self::BANK, 500.4, 0]]);
        $this->transferCollection($con, 45, '2026-03-05', [1000.6], paymentMethod: '1');
        $this->voucher($con, 45, 14, [[self::BANK, 500.4, 0]]);
        $this->internalIncome($con, 46, '2026-03-05', [1000.6]);
        $this->voucher($con, 46, 25, [[self::BANK, 500.4, 0]]);

        $classified = $this->calculate($con, ComparacionIngresosSource::UnclassifiedCollection)[0]->toArray();
        $transferred = $this->calculate($con, ComparacionIngresosSource::TransferCollection)[0]->toArray();
        $internal = $this->calculate($con, ComparacionIngresosSource::InternalIncome)[0]->toArray();

        /* The bank value is never rounded; the legacy pages of the other sources print cents. */
        foreach ([$classified, $transferred] as $row) {
            $this->assertSame(['1.001,00', '500,40', '500,00'], [$row['income_amount_formatted'], $row['voucher_amount_formatted'], $row['difference_formatted']]);
        }
        $this->assertSame(['1.000,60', '500,40', '500,20'], [$internal['income_amount_formatted'], $internal['voucher_amount_formatted'], $internal['difference_formatted']]);
    }

    public function test_quirk_the_collections_by_transfer_with_funds_differ_from_100_and_those_without_always_have_their_own_colour(): void
    {
        $con = $this->database();
        $this->transferCollection($con, 50, '2026-03-05', [1000], paymentMethod: '1', concept: 'Con fondos');
        $this->voucher($con, 50, 14, [[self::BANK, 1000, 0]]);
        $this->transferCollection($con, 51, '2026-03-05', [1100], paymentMethod: '1');
        $this->voucher($con, 51, 14, [[self::BANK, 1000, 0]]);
        $this->transferCollection($con, 52, '2026-03-05', [1099], paymentMethod: '1');
        $this->voucher($con, 52, 14, [[self::BANK, 1000, 0]]);
        $this->transferCollection($con, 53, '2026-03-05', [1000], paymentMethod: '2');
        $this->voucher($con, 53, 14, [[self::BANK, 1000, 0]]);
        $this->transferCollection($con, 54, '2026-03-05', [5000], paymentMethod: '');

        $entries = $this->calculate($con, ComparacionIngresosSource::TransferCollection);

        $this->assertSame(['CSF', 'CSF', 'CSF', 'SSF', 'SSF'], array_map(fn (ComparacionIngresosEntry $entry): ?string => $entry->paymentMethod, $entries));
        $this->assertSame([
            ComparacionIngresosStatus::Matching,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Matching,
            ComparacionIngresosStatus::WithoutFunds,
            ComparacionIngresosStatus::WithoutFunds,
        ], $this->statuses($entries));
        $this->assertSame('Con fondos', $entries[0]->concept);
    }

    public function test_quirk_the_payment_method_one_is_compared_loosely(): void
    {
        $con = $this->database();
        $this->transferCollection($con, 55, '2026-03-05', [1000], paymentMethod: '1.0');
        $this->transferCollection($con, 56, '2026-03-05', [1000], paymentMethod: '01');
        $this->transferCollection($con, 57, '2026-03-05', [1000], paymentMethod: 'CSF');

        $this->assertSame(['CSF', 'CSF', 'SSF'], array_map(fn (ComparacionIngresosEntry $entry): ?string => $entry->paymentMethod, $this->calculate($con, ComparacionIngresosSource::TransferCollection)));
    }

    public function test_quirk_the_other_collections_include_every_status_but_n_and_read_the_lines_with_a_debit(): void
    {
        $con = $this->database();
        $this->otherCollection($con, 60, '2026-03-05', [500], status: 'S');
        $this->otherCollection($con, 61, '2026-03-06', [500], status: 'R');
        $this->otherCollection($con, 62, '2026-03-07', [500], status: 'N');
        $this->voucher($con, 60, 2, [['1305', 800, 100], ['2401', 0, 300], ['4105', 0, 999]]);

        $entries = $this->calculate($con, ComparacionIngresosSource::OtherCollection);

        $this->assertSame(['60', '61'], $this->ids($entries));
        /* Only the line with a debit counts, with its credit: 800 - 100. */
        $this->assertSame([700.0, -200.0], [$entries[0]->voucherAmount, $entries[0]->difference]);
    }

    public function test_the_other_collections_without_posting_are_told_by_the_start_of_the_voucher_concept(): void
    {
        $con = $this->database();
        $this->otherCollection($con, 63, '2026-03-05', [500]);
        $this->voucher($con, 63, 2, [], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE POR TRASLADO');
        $this->otherCollection($con, 64, '2026-03-05', [500]);
        $this->voucher($con, 64, 2, [], concept: 'Nota: ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE');
        $this->otherCollection($con, 65, '2026-03-05', [500]);
        $this->otherCollection($con, 66, '2026-03-05', [500]);
        $this->voucher($con, 66, 2, [['1305', 500, 0]], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE');

        $this->assertSame([
            ComparacionIngresosStatus::NoPostingRequired,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Matching,
        ], $this->statuses($this->calculate($con, ComparacionIngresosSource::OtherCollection)));
    }

    public function test_the_liquidation_of_internal_income_is_read_like_the_other_collections(): void
    {
        $con = $this->database();
        $this->internalIncomeLiquidation($con, 80, '2026-03-05', [300, 200], annulledLines: [900]);
        $this->internalIncomeLiquidation($con, 81, '2026-03-06', [100], status: 'R');
        $this->internalIncomeLiquidation($con, 82, '2026-03-07', [100], status: 'N');
        $this->internalIncomeLiquidation($con, 83, '2026-04-07', [100]);
        $this->internalIncomeLiquidation($con, 84, '2026-03-08', []);
        $this->internalIncomeLiquidation($con, 85, '2026-03-09', [100]);
        $this->voucher($con, 80, 26, [['1305', 800, 100], ['2401', 0, 300], ['4105', 0, 999]], concept: 'Liquidación de marzo');
        $this->voucher($con, 80, 25, [['1305', 999, 0]]);
        $this->voucher($con, 85, 26, [['1305', 100, 0]], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE');

        $entries = $this->calculate($con, ComparacionIngresosSource::InternalIncomeLiquidation);

        $this->assertSame(['80', '81', '84', '85'], $this->ids($entries));
        $this->assertSame(
            ['id' => '80', 'concept' => 'Liquidación de marzo', 'income' => 500.0, 'bank' => 700.0, 'difference' => -200.0, 'type' => '26', 'category' => '1', 'payment' => null],
            ['id' => $entries[0]->documentId, 'concept' => $entries[0]->concept, 'income' => $entries[0]->incomeAmount, 'bank' => $entries[0]->voucherAmount, 'difference' => $entries[0]->difference, 'type' => $entries[0]->voucherType, 'category' => $entries[0]->voucherCategory, 'payment' => $entries[0]->paymentMethod],
        );
        $this->assertSame([
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Matching,
            ComparacionIngresosStatus::Matching,
        ], $this->statuses($entries));
    }

    public function test_the_liquidation_of_internal_income_marks_no_posting_when_the_voucher_concept_says_so(): void
    {
        $con = $this->database();
        $this->internalIncomeLiquidation($con, 86, '2026-03-05', [500]);
        $this->voucher($con, 86, 26, [], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE POR TRASLADO');
        $this->internalIncomeLiquidation($con, 87, '2026-03-05', [500]);
        $this->voucher($con, 87, 26, [], concept: 'Otro concepto');
        $this->internalIncomeLiquidation($con, 88, '2026-03-05', [0.004]);

        $this->assertSame([
            ComparacionIngresosStatus::NoPostingRequired,
            ComparacionIngresosStatus::Difference,
            ComparacionIngresosStatus::Matching,
        ], $this->statuses($this->calculate($con, ComparacionIngresosSource::InternalIncomeLiquidation)));
    }

    public function test_the_liquidation_of_collections_by_transfer_has_no_payment_method_and_the_voucher_concept(): void
    {
        $con = $this->database();
        $this->transferCollectionLiquidation($con, 90, '2026-03-05', [1000.5], concept: 'Su propio concepto');
        $this->transferCollectionLiquidation($con, 91, '2026-03-06', [100], status: 'R');
        $this->transferCollectionLiquidation($con, 92, '2026-03-06', [100], status: 'N');
        $this->transferCollectionLiquidation($con, 93, '2026-03-07', [250]);
        $this->voucher($con, 90, 28, [['1110', 1000, 0], ['4105', 0, 1000]], concept: 'Concepto del comprobante');
        $this->voucher($con, 90, 14, [['1110', 5000, 0]]);
        $this->voucher($con, 93, 28, [['1305', 250, 0]], concept: 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE');

        $entries = $this->calculate($con, ComparacionIngresosSource::TransferCollectionLiquidation);

        $this->assertSame(['90', '91', '93'], $this->ids($entries));
        $this->assertSame(
            [null, 'Concepto del comprobante', 1000.5, 1000.0, 0.5, '28', ComparacionIngresosStatus::Difference],
            [$entries[0]->paymentMethod, $entries[0]->concept, $entries[0]->incomeAmount, $entries[0]->voucherAmount, $entries[0]->difference, $entries[0]->voucherType, $entries[0]->status],
        );
        $this->assertSame(['', 100.0, 0.0, ComparacionIngresosStatus::Difference], [$entries[1]->concept, $entries[1]->incomeAmount, $entries[1]->voucherAmount, $entries[1]->status]);
        $this->assertSame(ComparacionIngresosStatus::Matching, $entries[2]->status);
    }

    public function test_the_liquidations_keep_the_cents_the_collections_by_transfer_lose(): void
    {
        $con = $this->database();
        $this->transferCollectionLiquidation($con, 94, '2026-03-05', [100.126]);

        $entry = $this->calculate($con, ComparacionIngresosSource::TransferCollectionLiquidation)[0];

        $this->assertSame([100.13, 100.13], [$entry->incomeAmount, $entry->difference]);
    }

    public function test_quirk_a_liquidation_source_whose_tables_are_missing_fails_like_any_missing_table(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE tesorecaudotransferencialiquidar');

        $this->assertSame([], $this->calculate($con, ComparacionIngresosSource::TransferCollectionLiquidation));
    }

    public function test_the_voucher_category_is_blank_when_the_type_is_not_catalogued(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tipo_comprobante');
        $this->internalIncome($con, 70, '2026-03-05', [100]);

        $this->assertSame('', $this->calculate($con, ComparacionIngresosSource::InternalIncome)[0]->voucherCategory);
    }

    public function test_quirk_a_source_whose_table_lacks_a_column_lists_nothing(): void
    {
        $con = $this->database();
        $con->query('ALTER TABLE tesorecaudotransferencia DROP COLUMN mediopago');
        $this->internalIncome($con, 71, '2026-03-05', [100]);

        $this->assertSame([], $this->calculate($con, ComparacionIngresosSource::TransferCollection));
        $this->assertSame(['71'], $this->ids($this->calculate($con, ComparacionIngresosSource::InternalIncome)));
    }

    /**
     * @return list<ComparacionIngresosEntry>
     */
    private function calculate(mysqli $con, ComparacionIngresosSource $source, string $dateFrom = '2026-03-01', string $dateTo = '2026-03-31'): array
    {
        return (new ComparacionIngresosCalculator($this->throwawayConnection()))->calculate($source, new ComparacionBancoEgresoCriteria($dateFrom, $dateTo));
    }

    /**
     * @param  list<ComparacionIngresosEntry>  $entries
     * @return list<string>
     */
    private function ids(array $entries): array
    {
        return array_map(fn (ComparacionIngresosEntry $entry): string => $entry->documentId, $entries);
    }

    /**
     * @param  list<ComparacionIngresosEntry>  $entries
     * @return list<ComparacionIngresosStatus>
     */
    private function statuses(array $entries): array
    {
        return array_map(fn (ComparacionIngresosEntry $entry): ComparacionIngresosStatus => $entry->status, $entries);
    }

    /**
     * @param  list<float|int>  $lineValues  one active detail line each
     * @param  list<float|int>  $annulledLines  detail lines that do not count
     */
    private function internalIncome(mysqli $con, int $id, string $date, array $lineValues, string $status = 'S', array $annulledLines = []): void
    {
        $con->query("INSERT INTO tesosinreciboscaja (id_recibos, fecha, estado) VALUES ({$id}, '{$date}', '{$status}')");
        $this->lines($con, 'tesosinreciboscaja_det', 'id_recibos', $id, $lineValues, $annulledLines);
    }

    /**
     * @param  list<float|int>  $lineValues
     */
    private function unclassifiedCollection(mysqli $con, int $id, string $date, array $lineValues, string $concept = ''): void
    {
        $con->query("INSERT INTO tesosinidentificar (id_recaudo, fecha, estado, concepto) VALUES ({$id}, '{$date}', 'S', '{$concept}')");
        $this->lines($con, 'tesosinidentificar_det', 'id_recaudo', $id, $lineValues);
    }

    /**
     * @param  list<float|int>  $lineValues
     */
    private function transferCollection(mysqli $con, int $id, string $date, array $lineValues, string $paymentMethod, string $concept = ''): void
    {
        $con->query("INSERT INTO tesorecaudotransferencia (id_recaudo, fecha, estado, concepto, mediopago) VALUES ({$id}, '{$date}', 'S', '{$concept}', '{$paymentMethod}')");
        $this->lines($con, 'tesorecaudotransferencia_det', 'id_recaudo', $id, $lineValues);
    }

    /**
     * @param  list<float|int>  $lineValues
     */
    private function otherCollection(mysqli $con, int $id, string $date, array $lineValues, string $status = 'S'): void
    {
        $con->query("INSERT INTO tesorecaudos (id_recaudo, fecha, estado) VALUES ({$id}, '{$date}', '{$status}')");
        $this->lines($con, 'tesorecaudos_det', 'id_recaudo', $id, $lineValues);
    }

    /**
     * @param  list<float|int>  $lineValues
     * @param  list<float|int>  $annulledLines
     */
    private function internalIncomeLiquidation(mysqli $con, int $id, string $date, array $lineValues, string $status = 'S', array $annulledLines = []): void
    {
        $con->query("INSERT INTO tesosinrecaudos (id_recaudo, fecha, estado) VALUES ({$id}, '{$date}', '{$status}')");
        $this->lines($con, 'tesosinrecaudos_det', 'id_recaudo', $id, $lineValues, $annulledLines);
    }

    /**
     * @param  list<float|int>  $lineValues
     */
    private function transferCollectionLiquidation(mysqli $con, int $id, string $date, array $lineValues, string $status = 'S', string $concept = ''): void
    {
        $con->query("INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, fecha, estado, concepto) VALUES ({$id}, '{$date}', '{$status}', '{$concept}')");
        $this->lines($con, 'tesorecaudotransferencialiquidar_det', 'id_recaudo', $id, $lineValues);
    }

    /**
     * @param  list<float|int>  $lineValues
     */
    private function icaWithholding(mysqli $con, int $id, string $date, array $lineValues, string $status = 'S'): void
    {
        $con->query("INSERT INTO tesoindustriaretenciones_cab (id, fecha, estado) VALUES ({$id}, '{$date}', '{$status}')");
        $this->lines($con, 'tesoindustriaretenciones_det', 'id_cab', $id, $lineValues);
    }

    /**
     * @param  list<float|int>  $lineValues
     * @param  list<float|int>  $annulledLines
     */
    private function lines(mysqli $con, string $table, string $key, int $id, array $lineValues, array $annulledLines = []): void
    {
        foreach ($lineValues as $value) {
            $con->query("INSERT INTO {$table} ({$key}, valor, estado) VALUES ({$id}, ".(float) $value.", 'S')");
        }
        foreach ($annulledLines as $value) {
            $con->query("INSERT INTO {$table} ({$key}, valor, estado) VALUES ({$id}, ".(float) $value.", 'N')");
        }
    }

    /**
     * @param  list<array{0: string, 1: float|int, 2: float|int}>  $lines  account, debit, credit
     */
    private function voucher(mysqli $con, int $number, int $type, array $lines, string $concept = ''): void
    {
        $statement = $con->prepare("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, '2026-03-05', ?, 0, 0, 0, 0, '1')");
        $statement->bind_param('iis', $number, $type, $concept);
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
     * The treasury tables with the legacy columns the reports read (the
     * production types: float ids, double values), the voucher tables and the
     * voucher type catalogue.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL, tipo_movimiento INT NOT NULL)');
        foreach (['25', '27', '14', '2', '43', '26', '28'] as $code) {
            $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('TIPO {$code}', 'S', '{$code}', 'S', '1', 0)");
        }
        $con->query('CREATE TABLE tesosinreciboscaja (id_recibos FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesosinidentificar (id_recaudo FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL)');
        $con->query('CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL, mediopago VARCHAR(10) NOT NULL)');
        $con->query('CREATE TABLE tesorecaudos (id_recaudo FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesosinrecaudos (id_recaudo FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesorecaudotransferencialiquidar (id_recaudo FLOAT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado VARCHAR(1) NOT NULL, concepto VARCHAR(200) NOT NULL)');
        $con->query('CREATE TABLE tesosinrecaudos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesorecaudotransferencialiquidar_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query("CREATE TABLE tesoindustriaretenciones_cab (id INT NOT NULL PRIMARY KEY, fecha DATE NOT NULL, estado ENUM('S','N','R') NOT NULL)");
        $con->query('CREATE TABLE tesosinreciboscaja_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibos FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesosinidentificar_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesorecaudotransferencia_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesorecaudos_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query("CREATE TABLE tesoindustriaretenciones_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_cab INT NOT NULL, valor DOUBLE NOT NULL, estado ENUM('S','N','R') NOT NULL)");

        return $con;
    }
}
