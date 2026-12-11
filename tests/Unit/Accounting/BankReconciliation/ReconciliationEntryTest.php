<?php

declare(strict_types=1);

namespace Tests\Unit\Accounting\BankReconciliation;

use App\Accounting\BankReconciliation\ReconciliationEntry;
use PHPUnit\Framework\TestCase;

final class ReconciliationEntryTest extends TestCase
{
    public function test_a_voucher_row_maps_to_an_entry_not_yet_marked(): void
    {
        $entry = ReconciliationEntry::fromRow([
            'id_comp_det' => '6 11558', 'id_comp' => '9001', 'tipo_comp' => '6', 'numerotipo' => '11558', 'nombre_comp' => 'EGRESO',
            'fecha' => '2026-10-05', 'concepto' => 'PAGO', 'id_det' => '77', 'cuenta' => '111005001', 'tercero' => '900',
            'nombre_tercero' => 'PROVEEDOR', 'centrocosto' => '01', 'cheque' => '123', 'debito' => '0', 'credito' => '1500.5',
        ]);

        $this->assertSame(['6 11558', '77', 0.0, 1500.5, false, false], [$entry->voucherKey, $entry->lineId, $entry->debit, $entry->credit, $entry->isChecked, $entry->canToggle]);
        $this->assertSame('05/10/2026', $entry->toArray()['date_display']);
    }

    public function test_marking_it_shows_the_end_of_its_period_as_reconciliation_date(): void
    {
        $entry = $this->entry()->with(true, true, true, '2026-10-01', '2026-10-31');

        $this->assertSame(['2026-10-01', '2026-10-31', '31/10/2026'], [$entry->reconciledFrom, $entry->reconciledThrough, $entry->reconciliationDate]);
    }

    public function test_it_comes_back_from_the_screen_as_it_went(): void
    {
        $entry = $this->entry()->with(true, false, true, '2026-10-01', '2026-10-31');

        $this->assertEquals($entry, ReconciliationEntry::fromInput(json_decode((string) json_encode($entry->toArray()), true)));
    }

    public function test_bad_screen_values_are_blank_or_zero(): void
    {
        $entry = ReconciliationEntry::fromInput(['voucher_key' => ['x'], 'debit' => 'abc', 'credit' => '12.5', 'is_checked' => '1', 'can_toggle' => 'false']);

        $this->assertSame(['', 0.0, 12.5, true, false], [$entry->voucherKey, $entry->debit, $entry->credit, $entry->isChecked, $entry->canToggle]);
    }

    public function test_the_exports_sort_by_the_reconciliation_date_not_by_the_switch(): void
    {
        $saved = $this->entry()->with(false, true, true, '2026-10-01', '2026-10-31');
        $notSaved = $this->entry()->with(true, false, true, '', '');
        $elsewhere = $this->entry()->with(false, false, false, '', '2025-12-31');

        $this->assertSame([true, false], [$saved->exportsAsReconciled(), $saved->exportsAsPending()]);
        $this->assertSame([false, true], [$notSaved->exportsAsReconciled(), $notSaved->exportsAsPending()]);
        $this->assertSame([false, true], [$elsewhere->exportsAsReconciled(), $elsewhere->exportsAsPending()]);
    }

    public function test_a_date_that_is_not_y_m_d_displays_blank(): void
    {
        $this->assertSame('', ReconciliationEntry::displayDate('0000'));
    }

    private function entry(): ReconciliationEntry
    {
        return new ReconciliationEntry('5 1', '1', '5', '1', 'INGRESO', '2026-10-05', 'X', '10', '111005001', '900', 'T', '01', '', 100.0, 0.0);
    }
}
