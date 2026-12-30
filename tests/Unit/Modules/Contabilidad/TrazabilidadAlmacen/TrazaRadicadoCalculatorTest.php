<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TrazabilidadAlmacen;

use Modules\Contabilidad\TrazabilidadAlmacen\TrazaRadicado;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaRadicadoCalculator;
use Modules\Contabilidad\TrazabilidadAlmacen\DocumentoTrazado;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazabilidadAlmacenCriteria;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the informeTrazabilidad action of the legacy
 * vue/cont-trazabilidadRadicados.php, quirks included; each quirk has its
 * own test so a later fix is a deliberate change.
 */
final class TrazaRadicadoCalculatorTest extends TestCase
{
    use ThrowawayDatabase;
    use WarehouseTraceabilityTables;

    public function test_the_rows_are_the_active_filings_of_the_period_with_stock_lines_by_id(): void
    {
        $con = $this->database();
        $this->filing($con, 7, 70, '2026-03-20', [['2101', 300]]);
        $this->filing($con, 3, 30, '2026-03-02', [['2101', 100], ['2102', 50]]);
        $this->filing($con, 4, 40, '2026-03-03', [['2101', 100]], status: 'N');
        $this->filing($con, 5, 50, '2026-04-01', [['2101', 100]]);
        $this->filing($con, 6, 60, '2026-03-04', [['2101', 100, '02']]);

        $traces = $this->calculate($con);

        $this->assertSame([['3', '2026-03-02', '30', 150.0], ['7', '2026-03-20', '70', 300.0]], array_map(fn (TrazaRadicado $trace): array => [$trace->filingId, $trace->date, $trace->budgetCommitment, $trace->amount], $traces));
    }

    public function test_only_the_stock_lines_add_to_the_value(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 100], ['2102', 40, '02']]);

        $this->assertSame(100.0, $this->calculate($con)[0]->amount);
    }

    public function test_the_payment_orders_of_the_rp_dated_in_the_period_are_listed_by_date_with_their_total(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->paymentOrder($con, 9, 10, '2026-03-25', 300.5);
        $this->paymentOrder($con, 8, 10, '2026-03-05', 200);
        $this->paymentOrder($con, 7, 10, '2026-04-02', 999);
        $this->paymentOrder($con, 6, 11, '2026-03-05', 999);

        $trace = $this->calculate($con)[0];

        $this->assertSame([['8', '2026-03-05', 200.0], ['9', '2026-03-25', 300.5]], $this->documents($trace->paymentOrders));
        $this->assertSame(500.5, $trace->paymentOrdersTotal);
    }

    public function test_quirk_the_payment_orders_are_listed_whatever_their_status(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->paymentOrder($con, 8, 10, '2026-03-05', 200, status: 'N');

        $this->assertSame([['8', '2026-03-05', 200.0]], $this->documents($this->calculate($con)[0]->paymentOrders));
    }

    public function test_quirk_the_warehouse_entries_of_the_rp_of_the_first_days_year_and_types_01_to_06_are_listed_by_number_whatever_their_date(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->warehouseEntry($con, 12, '2026-05-01', '10', total: 400);
        $this->warehouseEntry($con, 11, '2026-03-10', '10', registerType: '06', total: 100);
        $this->warehouseEntry($con, 13, '2026-03-10', '10', registerType: '07', total: 999);
        $this->warehouseEntry($con, 14, '2026-03-10', '10', year: 2025, total: 999);
        $this->warehouseEntry($con, 15, '2026-03-10', '10', total: 999, movement: 2);
        $this->warehouseEntry($con, 16, '2026-03-10', '11', total: 999);

        $trace = $this->calculate($con)[0];

        $this->assertSame([['11', '2026-03-10', 100.0], ['12', '2026-05-01', 400.0]], $this->documents($trace->warehouseEntries));
        $this->assertSame(500.0, $trace->warehouseEntriesTotal);
    }

    public function test_quirk_the_entry_document_is_compared_with_the_rp_as_a_number(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->warehouseEntry($con, 11, '2026-03-10', '0010', total: 100);

        $this->assertSame(['11'], array_map(fn (DocumentoTrazado $entry): string => $entry->number, $this->calculate($con)[0]->warehouseEntries));
    }

    public function test_quirk_the_entries_year_is_the_first_days_whatever_the_period(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->warehouseEntry($con, 11, '2026-03-10', '10', year: 2025, total: 100);

        $this->assertSame(['11'], array_map(fn (DocumentoTrazado $entry): string => $entry->number, $this->calculate($con, from: '2025-12-01')[0]->warehouseEntries));
    }

    public function test_a_filing_with_nothing_traced_has_empty_lists_and_zero_totals(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);

        $trace = $this->calculate($con)[0];

        $this->assertSame([[], 0.0, [], 0.0, 1], [$trace->paymentOrders, $trace->paymentOrdersTotal, $trace->warehouseEntries, $trace->warehouseEntriesTotal, $trace->repetitions]);
    }

    public function test_quirk_filings_of_the_same_rp_each_repeat_its_orders_and_entries_once_per_filing(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->filing($con, 2, 99, '2026-03-03', [['2101', 500]], lineRp: 10);
        $this->filing($con, 3, 20, '2026-03-04', [['2101', 700]]);
        $this->paymentOrder($con, 8, 10, '2026-03-05', 200);

        $traces = $this->calculate($con);

        $this->assertSame([['10', 2], ['10', 2], ['20', 1]], array_map(fn (TrazaRadicado $trace): array => [$trace->budgetCommitment, $trace->repetitions], $traces));
        $this->assertSame([['8', '2026-03-05', 200.0]], $this->documents($traces[1]->paymentOrders));
    }

    public function test_the_purchases_of_the_perpetual_inventory_follow_the_old_entries(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);
        $this->warehouseEntry($con, 11, '2026-03-10', '10', total: 100);
        $this->perpetualPurchases($con);

        $trace = $this->calculate($con)[0];

        $this->assertSame([['11', '2026-03-10', 100.0], ['1', '2026-03-20', 50.0]], $this->documents($trace->warehouseEntries));
        $this->assertSame(150.0, $trace->warehouseEntriesTotal);
    }

    public function test_an_entity_without_warehouse_tables_lists_no_entries(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE almginventario');
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1000]]);

        $trace = $this->calculate($con)[0];

        $this->assertSame([[], 0.0], [$trace->warehouseEntries, $trace->warehouseEntriesTotal]);
    }

    public function test_the_row_lists_its_values_and_dates(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 10, '2026-03-02', [['2101', 1234.5]]);
        $this->paymentOrder($con, 8, 10, '2026-03-05', 1000);

        $row = $this->calculate($con)[0]->toArray();

        $this->assertSame(['2026-03-02', 1234.5, '2026-03-05', 1000.0, 1000.0, 0.0], [
            $row['date'], $row['amount'], $row['payment_orders'][0]['date'], $row['payment_orders'][0]['amount'], $row['payment_orders_total'], $row['warehouse_entries_total'],
        ]);
    }

    /**
     * @return list<TrazaRadicado>
     */
    private function calculate(mysqli $con, string $from = '2026-03-01', string $to = '2026-03-31'): array
    {
        return (new TrazaRadicadoCalculator($this->throwawayConnection()))->calculate(new TrazabilidadAlmacenCriteria($from, $to));
    }

    /**
     * @param  list<DocumentoTrazado>  $documents
     * @return list<array{0: string, 1: string, 2: float}>
     */
    private function documents(array $documents): array
    {
        return array_map(fn (DocumentoTrazado $document): array => [$document->number, $document->date, $document->amount], $documents);
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createTables($con);

        return $con;
    }
}
