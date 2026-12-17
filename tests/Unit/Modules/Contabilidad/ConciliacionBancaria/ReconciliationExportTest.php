<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ReconciliationEntry;
use Modules\Contabilidad\ConciliacionBancaria\ReconciliationExport;
use PHPUnit\Framework\TestCase;

final class ReconciliationExportTest extends TestCase
{
    public function test_it_reads_what_the_screen_sends(): void
    {
        $export = $this->export(['diferencia' => '0.50']);

        $this->assertSame(['111005001', 'BANCO', 1000.0, 0.5, false, false], [$export->account, $export->accountName, $export->statementBalance, $export->difference, $export->exportReconciled, $export->includeAll]);
        $this->assertCount(3, $export->entries);
        $this->assertSame('Desde 01/10/2026 Hasta 31/10/2026', $export->periodLabel());
    }

    public function test_switch_off_lists_the_not_reconciled_vouchers(): void
    {
        $export = $this->export();

        $this->assertSame(['5 2', '5 3'], $this->keys($export->pendingSection()));
        $this->assertSame([], $export->reconciledSection());
        $this->assertSame(['5 1'], $this->keys($export->reconciledSection(includeAll: true)));
    }

    public function test_switch_on_lists_only_the_reconciled_vouchers(): void
    {
        $export = $this->export(['conciliados' => '1']);

        $this->assertSame([], $export->pendingSection());
        $this->assertSame(['5 1'], $this->keys($export->reconciledSection()));
    }

    public function test_the_status_is_reconciled_only_for_a_difference_from_0_to_1(): void
    {
        $this->assertSame('Conciliado', $this->export(['diferencia' => '1.00'])->statusLabel());
        $this->assertSame('No conciliado', $this->export(['diferencia' => '-0.01'])->statusLabel());
        $this->assertSame('No conciliado', $this->export(['diferencia' => '1.01'])->statusLabel());
    }

    public function test_bad_rows_are_none(): void
    {
        $this->assertSame([], $this->export(['filas' => 'no'])->entries);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function export(array $overrides = []): ReconciliationExport
    {
        $entry = new ReconciliationEntry('5 1', '1', '5', '1', 'INGRESO', '2026-10-05', 'X', '10', '111005001', '900', 'T', '01', '', 100.0, 0.0);
        $rows = [
            $entry->with(true, true, true, '2026-10-01', '2026-10-31')->toArray(),
            [...$entry->with(true, false, true, '', '')->toArray(), 'voucher_key' => '5 2'],
            [...$entry->with(false, false, false, '', '2025-12-31')->toArray(), 'voucher_key' => '5 3'],
        ];

        return ReconciliationExport::fromInput([
            'fecha_inicial' => '2026-10-01', 'fecha_final' => '2026-10-31', 'cuenta' => '111005001', 'nombre' => 'BANCO',
            'extracto_banco' => '1000', 'saldo_inicial' => '500', 'saldo_final' => '900', 'debito_noconciliado' => '100',
            'credito_noconciliado' => '0', 'debito_conciliado' => '100', 'credito_conciliado' => '0', 'extracto_calculado' => '800',
            'diferencia' => '200.00', 'conciliados' => '0', 'todos' => '0', 'filas' => (string) json_encode($rows),
            ...$overrides,
        ]);
    }

    /**
     * @param  list<ReconciliationEntry>  $entries
     * @return list<string>
     */
    private function keys(array $entries): array
    {
        return array_map(fn (ReconciliationEntry $entry): string => $entry->voucherKey, $entries);
    }
}
