<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenCalculator;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenCriteria;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenEntry;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenStatus;
use Modules\Contabilidad\ComparacionDocumentoOrigen\ComparacionDocumentoOrigenSource;
use Modules\Contabilidad\LegacyNames;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the six legacy pages of the source document
 * screens (cont-comparacion-liquidacion_ingresos.php and its siblings),
 * quirks included; each quirk has its own test so a later fix is a deliberate
 * change.
 */
final class ComparacionDocumentoOrigenCalculatorTest extends TestCase
{
    use ThrowawayDatabase;

    private const string ACCOUNT = '111005001';

    public function test_the_movements_are_the_active_vouchers_lines_of_the_account_of_the_period_in_date_order(): void
    {
        $con = $this->database();
        $this->movement($con, 14, 3, '2026-03-20', debit: 300);
        $this->movement($con, 14, 1, '2026-03-02', debit: 100);
        $this->movement($con, 14, 2, '2026-03-10', debit: 200, voucherStatus: '0');
        $this->movement($con, 14, 4, '2026-04-01', debit: 400);
        $this->movement($con, 14, 5, '2026-03-05', debit: 500, account: '111005002');

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement);

        $this->assertSame(['1', '3'], $this->numbers($entries));
        $this->assertSame(['2026-03-02', '2026-03-20'], array_map(fn (ComparacionDocumentoOrigenEntry $entry): string => $entry->date, $entries));
    }

    public function test_an_inverted_period_or_an_account_with_no_movements_lists_nothing(): void
    {
        $con = $this->database();
        $this->movement($con, 14, 1, '2026-03-02', debit: 100);

        $this->assertSame([], $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, from: '2026-03-31', to: '2026-03-01'));
        $this->assertSame([], $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, account: ''));
        $this->assertSame([], $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, account: '999999999'));
    }

    public function test_quirk_the_types_101_102_and_103_are_never_listed_and_the_opening_type_7_is_dropped_from_2018(): void
    {
        $con = $this->database();
        foreach ([101, 102, 103, 7, 14] as $position => $type) {
            $this->movement($con, $type, 10 + $position, '2026-03-02', debit: 100);
        }
        $this->movement($con, 7, 20, '2017-03-02', debit: 100);
        $this->movement($con, 14, 21, '2017-03-03', debit: 100);

        $this->assertSame(['14'], array_map(fn (ComparacionDocumentoOrigenEntry $entry): string => $entry->voucherTypeCode, $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1')));
        $this->assertSame(['7', '14'], array_map(fn (ComparacionDocumentoOrigenEntry $entry): string => $entry->voucherTypeCode, $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025, from: '2017-01-01', to: '2017-12-31')));
    }

    public function test_quirk_a_line_with_no_voucher_id_is_dropped(): void
    {
        $con = $this->database();
        $this->movement($con, 14, 1, '2026-03-02', debit: 100, idComp: '');
        $this->movement($con, 14, 2, '2026-03-02', debit: 100);

        $this->assertSame(['2'], $this->numbers($this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement)));
    }

    public function test_not_grouped_there_is_a_row_per_voucher_and_third_party_and_grouped_one_per_voucher(): void
    {
        $con = $this->database();
        $this->movement($con, 14, 1, '2026-03-02', tercero: '800', debit: 100);
        $this->movement($con, 14, 1, '2026-03-02', tercero: '800', debit: 50);
        $this->movement($con, 14, 1, '2026-03-02', tercero: '900', debit: 25, credit: 5);

        $notGrouped = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement);
        $grouped = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, grouped: true);

        $amounts = $this->amounts($notGrouped);
        sort($amounts);
        $this->assertSame([[25.0, 5.0], [150.0, 0.0]], $amounts);
        $this->assertSame([[175.0, 5.0]], $this->amounts($grouped));
    }

    public function test_the_row_carries_the_third_party_name_the_detail_the_cost_center_and_the_catalogued_type(): void
    {
        $con = $this->database();
        $this->movement($con, 14, 1, '2026-03-02', tercero: '800', debit: 100, detail: 'Pago de marzo', costCenter: '02');

        $entry = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025)[0];

        $this->assertSame(['TIPO 14', 'ACME SAS', 'Pago de marzo', '02', '1'], [$entry->voucherTypeLabel, $entry->thirdPartyName, $entry->detail, $entry->costCenter, $entry->voucherCategory]);
    }

    public function test_a_type_not_in_the_catalogue_has_no_name_and_the_row_does_not_open_a_voucher(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tipo_comprobante');
        $this->movement($con, 14, 1, '2026-03-02', debit: 100);

        $entry = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025)[0];

        $this->assertSame(['', ''], [$entry->voucherTypeLabel, $entry->voucherCategory]);
    }

    public function test_the_settlement_of_collections_by_transfer_lists_the_receipts_of_the_collection_and_their_bank_value(): void
    {
        $con = $this->database();
        $this->movement($con, 28, 5, '2026-03-02', credit: 1000, detail: 'Liquidación');
        $this->movement($con, 14, 70, '2026-03-04', debit: 600);
        $this->movement($con, 14, 71, '2026-03-05', debit: 300);
        $con->query('INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, estado) VALUES (70, 5, \'S\'), (71, 5, \'S\'), (72, 5, \'N\'), (73, 6, \'S\')');

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1');

        $this->assertSame(['5', '70', '71'], $this->numbers($entries));
        $settlement = $entries[0];
        $this->assertSame([true, '70 - 71', 900.0, 100.0], [$settlement->isCrossed, $settlement->crossedNumbers, $settlement->amount, $settlement->difference]);
        $this->assertSame(['14_70 - 71', '14_70 - 71'], [$settlement->hoverOn, $settlement->hoverOff]);
        $this->assertSame([false, null, null], [$entries[1]->isCrossed, $entries[1]->amount, $entries[1]->difference]);
    }

    public function test_the_settlement_page_prints_the_position_of_the_movement_in_the_type_column_and_counts_the_ones_it_leaves_out(): void
    {
        $con = $this->database();
        $this->movement($con, 25, 1, '2026-03-01', debit: 10);
        $this->movement($con, 14, 2, '2026-03-02', debit: 10);
        $this->movement($con, 14, 3, '2026-03-03', debit: 10);

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1');

        $this->assertSame(['1 14 - TIPO 14', '2 14 - TIPO 14'], array_map(fn (ComparacionDocumentoOrigenEntry $entry): string => $entry->voucherTypeLabel, $entries));
        $this->assertSame([1, 2], array_map(fn (ComparacionDocumentoOrigenEntry $entry): int => $entry->position, $entries));
    }

    public function test_quirk_a_settlement_with_its_reversal_voucher_in_the_period_is_left_out_whatever_its_status_but_keeps_its_position(): void
    {
        $con = $this->database();
        $this->movement($con, 26, 5, '2026-03-02', credit: 100);
        $this->movement($con, 2026, 5, '2026-03-10', debit: 100, voucherStatus: '0');
        $this->movement($con, 26, 6, '2026-03-03', credit: 200);
        $this->movement($con, 26, 7, '2026-03-04', credit: 300);
        $this->movement($con, 2026, 7, '2026-04-10', debit: 300);
        $this->movement($con, 2026, 8, '2026-03-04', debit: 300);

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '2');

        $this->assertSame(['6', '7'], $this->numbers($entries));
        $this->assertSame([1, 2], array_map(fn (ComparacionDocumentoOrigenEntry $entry): int => $entry->position, $entries));
    }

    public function test_the_settlement_of_internal_income_lists_the_internal_income_of_the_collection(): void
    {
        $con = $this->database();
        $this->movement($con, 26, 5, '2026-03-02', credit: 500);
        $this->movement($con, 25, 40, '2026-03-04', debit: 200);
        $this->movement($con, 25, 41, '2026-03-04', debit: 200, credit: 50);
        $con->query("INSERT INTO tesosinreciboscaja (id_recibos, id_recaudo, estado) VALUES (40, 5, 'S'), (41, 5, 'S'), (42, 5, 'N')");

        $settlement = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '2')[0];

        $this->assertSame(['40 - 41', 350.0, 150.0, '25_40 - 41'], [$settlement->crossedNumbers, $settlement->amount, $settlement->difference, $settlement->hoverOn]);
    }

    public function test_the_ica_recognition_hover_highlights_a_row_that_does_not_exist_and_clears_another(): void
    {
        $con = $this->database();
        $this->movement($con, 3, 5, '2026-03-02', credit: 100);
        $this->movement($con, 5, 40, '2026-03-04', debit: 100);
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, tipo, estado) VALUES (40, 5, '2', 'S'), (41, 5, '1', 'S'), (42, 5, '2', 'N')");

        $recognition = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlementReceipt, group: '2')[0];

        $this->assertSame(['40', 100.0, 0.0, '14_40', '5_40'], [$recognition->crossedNumbers, $recognition->amount, $recognition->difference, $recognition->hoverOn, $recognition->hoverOff]);
    }

    public function test_each_recognition_looks_for_its_kind_of_receipt_and_the_receipts_are_listed_only_when_of_the_chosen_kind(): void
    {
        $con = $this->database();
        $this->movement($con, 1, 5, '2026-03-02', credit: 100);
        $this->movement($con, 2, 6, '2026-03-02', credit: 100);
        $this->movement($con, 5, 40, '2026-03-04', debit: 100);
        $this->movement($con, 5, 41, '2026-03-04', debit: 100);
        $con->query("INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, tipo, estado) VALUES (40, 5, '1', 'S'), (41, 6, '3', 'S'), (42, 6, '2', 'S')");

        $predial = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlementReceipt, group: '1');
        $others = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlementReceipt, group: '3');

        $this->assertSame(['5', '40'], $this->numbers($predial));
        $this->assertSame(['40', '5_40', '5_40'], [$predial[0]->crossedNumbers, $predial[0]->hoverOn, $predial[0]->hoverOff]);
        $this->assertSame([false, null], [$predial[1]->isCrossed, $predial[1]->amount]);
        $this->assertSame(['6', '41'], $this->numbers($others));
    }

    public function test_the_obligation_lists_the_disbursement_of_its_order_unless_a_reversal_cancels_it(): void
    {
        $con = $this->database();
        $this->movement($con, 11, 8, '2026-03-02', credit: 1000);
        $this->movement($con, 6, 90, '2026-03-04', debit: 400);
        $this->movement($con, 6, 91, '2026-03-05', debit: 100);
        $this->movement($con, 11, 9, '2026-03-03', credit: 50);
        $this->movement($con, 6, 92, '2026-03-06', debit: 50);
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, estado, tipo_mov) VALUES (90, 8, 'S', '201'), (91, 8, 'S', '201'), (92, 9, 'S', '201'), (92, 9, 'S', '401')");

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::PayableDisbursement, group: '1');

        $this->assertSame(['8', '9', '90', '91', '92'], $this->numbers($entries));
        $this->assertSame(['90', 400.0, 600.0, '6_90'], [$entries[0]->crossedNumbers, $entries[0]->amount, $entries[0]->difference, $entries[0]->hoverOn]);
        $this->assertSame(['', 0.0, 50.0], [$entries[1]->crossedNumbers, $entries[1]->amount, $entries[1]->difference]);
        $this->assertSame([false, false, false], [$entries[2]->isCrossed, $entries[3]->isCrossed, $entries[4]->isCrossed]);
    }

    public function test_quirk_a_voucher_with_its_cancellation_pair_active_is_left_out_of_the_obligation_and_disbursement_pages_only(): void
    {
        $con = $this->database();
        $this->movement($con, 6, 90, '2026-03-04', debit: 400);
        $this->movement($con, 2006, 90, '2026-03-05', credit: 400);
        $this->movement($con, 6, 91, '2026-03-04', debit: 100);
        $this->movement($con, 2006, 91, '2026-03-05', credit: 100, voucherStatus: '0');

        $this->assertSame(['91'], $this->numbers($this->calculate($con, ComparacionDocumentoOrigenSource::DisbursementPayable, group: '1')));
        $this->assertSame(['91'], $this->numbers($this->calculate($con, ComparacionDocumentoOrigenSource::PayableDisbursement, group: '1')));
        $this->assertSame(3, count($this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025)));
    }

    public function test_the_disbursement_lists_the_obligation_of_its_order_with_the_signs_the_other_way(): void
    {
        $con = $this->database();
        $this->movement($con, 6, 90, '2026-03-04', debit: 400, credit: 100);
        $this->movement($con, 11, 8, '2026-03-02', debit: 50, credit: 450);
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, estado, tipo_mov) VALUES (90, 8, 'S', '201')");

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::DisbursementPayable, group: '1');

        $this->assertSame(['8', '90'], $this->numbers($entries));
        $this->assertSame([false, null], [$entries[0]->isCrossed, $entries[0]->amount]);
        $this->assertSame(['8', 400.0, -100.0, '11_8'], [$entries[1]->crossedNumbers, $entries[1]->amount, $entries[1]->difference, $entries[1]->hoverOn]);
    }

    public function test_quirk_a_crossed_document_without_voucher_leaves_its_number_blank_and_a_dash_after_the_numbers_found(): void
    {
        $con = $this->database();
        $this->movement($con, 28, 5, '2026-03-02', credit: 100);
        $this->movement($con, 14, 70, '2026-03-04', debit: 100);
        $con->query("INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, estado) VALUES (70, 5, 'S'), (71, 5, 'S')");

        $this->assertSame('70 - ', $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1')[0]->crossedNumbers);
    }

    public function test_a_source_table_missing_on_an_old_entity_leaves_the_crossing_empty(): void
    {
        $con = $this->database();
        $this->movement($con, 28, 5, '2026-03-02', credit: 100);
        $con->query('DROP TABLE tesorecaudotransferencia');

        $settlement = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1')[0];

        $this->assertSame(['', 0.0, 100.0], [$settlement->crossedNumbers, $settlement->amount, $settlement->difference]);
    }

    public function test_the_payroll_screens_list_every_movement_with_the_running_balance_from_zero(): void
    {
        $con = $this->database();
        $this->movement($con, 4, 1, '2026-03-01', debit: 100);
        $this->movement($con, 17, 2, '2026-03-02', credit: 30);
        $this->movement($con, 9, 3, '2026-03-03', debit: 5);
        $this->movement($con, 17, 4, '2026-03-04', credit: 10);

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025);

        $this->assertSame(['1', '2', '3', '4'], $this->numbers($entries));
        $this->assertSame([[0.0, 100.0], [100.0, 70.0], [70.0, 75.0], [75.0, 65.0]], array_map(fn (ComparacionDocumentoOrigenEntry $entry): array => [$entry->balanceBefore, $entry->balanceAfter], $entries));
    }

    public function test_only_the_payroll_screens_carry_balances_and_the_other_screens_do_not(): void
    {
        $con = $this->database();
        $this->movement($con, 14, 1, '2026-03-01', debit: 100);

        $this->assertSame([null, null], [$this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1')[0]->balanceBefore, $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1')[0]->balanceAfter]);
    }

    public function test_quirk_a_payroll_movement_of_a_type_other_than_4_or_17_is_marked_and_has_no_crossing(): void
    {
        $con = $this->database();
        $this->movement($con, 17, 1, '2026-03-01', debit: 100);
        $this->movement($con, 9, 2, '2026-03-02', debit: 100);
        $this->movement($con, 4, 3, '2026-03-03', debit: 100);

        $entries = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025);

        $this->assertSame(
            [ComparacionDocumentoOrigenStatus::Matching, ComparacionDocumentoOrigenStatus::OtherType, ComparacionDocumentoOrigenStatus::Matching],
            array_map(fn (ComparacionDocumentoOrigenEntry $entry): ComparacionDocumentoOrigenStatus => $entry->status, $entries),
        );
        $this->assertSame([false, false, true], array_map(fn (ComparacionDocumentoOrigenEntry $entry): bool => $entry->isCrossed, $entries));
    }

    public function test_a_payroll_settlement_lists_the_disbursements_of_its_order_and_its_third_party_unless_grouped(): void
    {
        $con = $this->database();
        $this->movement($con, 4, 5, '2026-03-01', tercero: '800', credit: 1000);
        $this->movement($con, 17, 60, '2026-03-02', debit: 300);
        $this->movement($con, 17, 61, '2026-03-02', debit: 200);
        $this->movement($con, 17, 62, '2026-03-02', debit: 100);
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, estado) VALUES (60, 'S'), (61, 'S'), (62, 'N'), (63, 'S')");
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tercero, ntercero_det) VALUES (60, 5, '800', ''), (61, 5, '800', ''), (62, 5, '800', ''), (63, 5, '900', ''), (63, 6, '800', '')");

        $notGrouped = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025);
        $grouped = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025, grouped: true);

        $this->assertSame(['60 - 61', 500.0, 500.0, ['17_60', '17_61']], [$notGrouped[0]->crossedNumbers, $notGrouped[0]->amount, $notGrouped[0]->difference, $notGrouped[0]->toggleIds]);
        $this->assertSame(['60 - 61'], [$grouped[0]->crossedNumbers]);
    }

    public function test_quirk_a_payroll_disbursement_without_voucher_adds_no_number_and_a_zero_amount(): void
    {
        $con = $this->database();
        $this->movement($con, 4, 5, '2026-03-01', tercero: '800', credit: 1000);
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, estado) VALUES (60, 'S')");
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tercero, ntercero_det) VALUES (60, 5, '800', '')");

        $settlement = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025)[0];

        $this->assertSame(['', 0.0, 1000.0, []], [$settlement->crossedNumbers, $settlement->amount, $settlement->difference, $settlement->toggleIds]);
    }

    public function test_the_2026_payroll_resolves_the_order_by_the_approval_and_lists_the_disbursements_of_the_bodega(): void
    {
        $con = $this->database();
        $this->movement($con, 4, 5, '2026-03-01', tercero: '800', credit: 1000);
        $this->movement($con, 4, 6, '2026-03-02', tercero: '800', credit: 1000);
        $this->movement($con, 17, 60, '2026-03-03', debit: 300, bodega: '77');
        $this->movement($con, 17, 61, '2026-03-03', debit: 200, bodega: '99');
        $this->movement($con, 17, 62, '2026-03-03', debit: 100, bodega: '');
        $con->query("INSERT INTO humnomina_aprobado (id_aprob, id_nom, id_solicitud, estado) VALUES (5, 77, 0, 'S'), (6, 78, 3, 'S')");
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, estado) VALUES (60, 'S'), (61, 'S'), (62, 'S')");
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tercero, ntercero_det) VALUES (60, 77, '800', ''), (61, 77, '800', ''), (62, 6, '800', '')");

        [$withoutRequest, $withRequest] = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursement);

        $this->assertSame(['60', 300.0, 700.0], [$withoutRequest->crossedNumbers, $withoutRequest->amount, $withoutRequest->difference]);
        $this->assertSame(['62', 100.0, 900.0], [$withRequest->crossedNumbers, $withRequest->amount, $withRequest->difference]);
    }

    public function test_quirk_the_2026_payroll_of_an_approval_not_found_compares_with_the_blank_order(): void
    {
        $con = $this->database();
        $this->movement($con, 4, 5, '2026-03-01', tercero: '800', credit: 1000);
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, estado) VALUES (60, 'S')");
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tercero, ntercero_det) VALUES (60, 0, '800', '')");
        $this->movement($con, 17, 60, '2026-03-02', debit: 300);

        $settlement = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursement)[0];

        $this->assertSame(['60', 300.0], [$settlement->crossedNumbers, $settlement->amount]);
    }

    public function test_the_2026_payroll_names_the_cadastral_third_party_after_the_detail_and_crosses_by_it(): void
    {
        $con = $this->database();
        $this->movement($con, 4, 5, '2026-03-01', tercero: '800', credit: 1000, detail: 'Nómina', cadastral: '900');
        $this->movement($con, 17, 60, '2026-03-02', debit: 400);
        $this->movement($con, 17, 61, '2026-03-02', debit: 250);
        $con->query("INSERT INTO humnomina_aprobado (id_aprob, id_nom, id_solicitud, estado) VALUES (5, 5, 0, 'S')");
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, estado) VALUES (60, 'S'), (61, 'S')");
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, id_orden, tercero, ntercero_det) VALUES (60, 5, '800', '900'), (61, 5, '800', '901')");

        $settlement = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursement)[0];
        $grouped = $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursement, grouped: true)[0];

        $this->assertSame(['Nómina - OTRO SAS', '60', 400.0], [$settlement->detail, $settlement->crossedNumbers, $settlement->amount]);
        $this->assertSame('60 - 61', $grouped->crossedNumbers);
    }

    public function test_the_payroll_until_2025_does_not_name_the_cadastral_third_party(): void
    {
        $con = $this->database();
        $this->movement($con, 17, 1, '2026-03-01', debit: 100, detail: 'Nómina', cadastral: '900');

        $this->assertSame('Nómina', $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursementUntil2025)[0]->detail);
        $this->assertSame('Nómina - OTRO SAS', $this->calculate($con, ComparacionDocumentoOrigenSource::PayrollDisbursement)[0]->detail);
    }

    public function test_the_entry_lists_its_amounts_formatted_and_its_row_id(): void
    {
        $con = $this->database();
        $this->movement($con, 28, 5, '2026-03-02', credit: 1234.5);
        $con->query("INSERT INTO tesorecaudotransferencia (id_recaudo, idcomp, estado) VALUES (70, 5, 'S')");
        $this->movement($con, 14, 70, '2026-03-04', debit: 1000);

        $row = $this->calculate($con, ComparacionDocumentoOrigenSource::IncomeSettlement, group: '1')[0]->toArray();

        $this->assertSame(
            ['28_5', '02/03/2026', '0,00', '1.234,50', '1.000,00', '234,50', '0 28 - TIPO 28'],
            [$row['row_id'], $row['date_formatted'], $row['debit_formatted'], $row['credit_formatted'], $row['amount_formatted'], $row['difference_formatted'], $row['voucher_type_label']],
        );
    }

    /**
     * @return list<ComparacionDocumentoOrigenEntry>
     */
    private function calculate(mysqli $con, ComparacionDocumentoOrigenSource $source, string $from = '2026-03-01', string $to = '2026-03-31', string $account = self::ACCOUNT, bool $grouped = false, string $group = ''): array
    {
        $group = $group === '' && $source->groups() !== [] ? (string) array_key_first($source->groups()) : $group;

        return (new ComparacionDocumentoOrigenCalculator($this->throwawayConnection(), new LegacyNames($con)))->calculate($source, new ComparacionDocumentoOrigenCriteria($from, $to, $account, $grouped, $group));
    }

    /**
     * @param  list<ComparacionDocumentoOrigenEntry>  $entries
     * @return list<string>
     */
    private function numbers(array $entries): array
    {
        return array_map(fn (ComparacionDocumentoOrigenEntry $entry): string => $entry->voucherNumber, $entries);
    }

    /**
     * @param  list<ComparacionDocumentoOrigenEntry>  $entries
     * @return list<array{0: float, 1: float}>
     */
    private function amounts(array $entries): array
    {
        return array_map(fn (ComparacionDocumentoOrigenEntry $entry): array => [$entry->debit, $entry->credit], $entries);
    }

    /**
     * One line of a voucher of the account (the voucher header is created
     * with its first line).
     */
    private function movement(
        mysqli $con,
        int $type,
        int $number,
        string $date,
        string $account = self::ACCOUNT,
        string $tercero = '800',
        float $debit = 0,
        float $credit = 0,
        string $detail = '',
        string $costCenter = '01',
        string $voucherStatus = '1',
        ?string $idComp = null,
        string $bodega = '',
        string $cadastral = '',
    ): void {
        $exists = $con->query("SELECT 1 FROM comprobante_cab WHERE tipo_comp = {$type} AND numerotipo = {$number}")->num_rows > 0;
        if (! $exists) {
            $statement = $con->prepare('INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (?, ?, ?, \'\', 0, 0, 0, 0, ?)');
            $statement->bind_param('iiss', $number, $type, $date, $voucherStatus);
            $statement->execute();
        }
        $idComp ??= "{$type} {$number}";
        $statement = $con->prepare(
            'INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, bodega_ubicacion, cedula_catastral)
             VALUES (?, ?, ?, ?, ?, \'\', ?, ?, \'S\', \'2026\', ?, ?, 0, 0, ?, ?)'
        );
        $bodega = $bodega === '' ? null : $bodega;
        $statement->bind_param('sssssddiiss', $idComp, $account, $tercero, $costCenter, $detail, $debit, $credit, $type, $number, $bodega, $cadastral);
        $statement->execute();
    }

    /**
     * The tables the six pages read, with the production column types (float
     * and double ids, double values), the voucher tables, the voucher type
     * catalogue and two third parties.
     */
    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $con->query('CREATE TABLE tipo_comprobante (id_tipo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(300) NOT NULL, estado VARCHAR(1) NOT NULL, codigo VARCHAR(4) NOT NULL, fijo VARCHAR(1) NOT NULL, id_cat VARCHAR(5) NOT NULL, tipo_movimiento INT NOT NULL)');
        foreach ([1, 2, 3, 4, 5, 6, 7, 9, 11, 14, 17, 25, 26, 28] as $code) {
            $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('TIPO {$code}', 'S', '{$code}', 'S', '1', 0)");
        }
        $con->query('CREATE TABLE terceros (id_tercero INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre1 VARCHAR(50) DEFAULT NULL, nombre2 VARCHAR(50) DEFAULT NULL, apellido1 VARCHAR(50) DEFAULT NULL, apellido2 VARCHAR(50) DEFAULT NULL, razonsocial VARCHAR(200) DEFAULT NULL, cedulanit VARCHAR(50) NOT NULL, persona INT NOT NULL DEFAULT 2)');
        $con->query("INSERT INTO terceros (nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) VALUES (NULL, NULL, NULL, NULL, 'ACME SAS', '800'), ('', '', '', '', 'OTRO SAS', '900')");
        $con->query('CREATE TABLE tesorecaudotransferencia (id_recaudo FLOAT NOT NULL, idcomp FLOAT NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesosinreciboscaja (id_recibos FLOAT NOT NULL, id_recaudo DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL, id_recaudo DOUBLE NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesoegresos (id_egreso DOUBLE NOT NULL, id_orden DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, tipo_mov VARCHAR(3) NOT NULL)');
        $con->query('CREATE TABLE tesoegresosnomina (id_egreso DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query('CREATE TABLE tesoegresosnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT NOT NULL, id_orden DOUBLE NOT NULL, tercero VARCHAR(20) NOT NULL, ntercero_det VARCHAR(70) NOT NULL)');
        $con->query('CREATE TABLE humnomina_aprobado (id_aprob INT NOT NULL, id_nom INT NOT NULL, id_solicitud INT NOT NULL, estado VARCHAR(1) NOT NULL, tercero VARCHAR(50) NOT NULL DEFAULT \'\')');

        return $con;
    }
}
