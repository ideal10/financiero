<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\TrazabilidadAlmacen;

use Modules\Contabilidad\TrazabilidadAlmacen\DestinoEntradaAlmacen;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaEntradaAlmacen;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazaEntradaAlmacenCalculator;
use Modules\Contabilidad\TrazabilidadAlmacen\TrazabilidadAlmacenCriteria;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * The calculator reproduces the buscarEntradas action of the legacy
 * vue/cont-trazabilidadRadicados.php, quirks included; each quirk has its
 * own test so a later fix is a deliberate change.
 */
final class TrazaEntradaAlmacenCalculatorTest extends TestCase
{
    use ThrowawayDatabase;
    use WarehouseTraceabilityTables;

    public function test_the_rows_are_the_warehouse_entries_of_the_period_by_number_with_the_sum_and_rp_of_their_lines(): void
    {
        $con = $this->database();
        $this->warehouseEntry($con, 12, '2026-03-20', registerType: '04', lines: [[30, 100], [30, 50.5]]);
        $this->warehouseEntry($con, 11, '2026-03-02', lines: [[20, 10]]);
        $this->warehouseEntry($con, 13, '2026-04-01', lines: [[20, 10]]);
        $this->warehouseEntry($con, 14, '2026-03-02', lines: [[20, 10]], movement: 2);

        $traces = $this->calculate($con);

        $this->assertSame([['11', '01', '2026-03-02', 10.0, '20'], ['12', '04', '2026-03-20', 150.5, '30']], array_map(fn (TrazaEntradaAlmacen $trace): array => [$trace->number, $trace->registerType, $trace->date, $trace->amount, $trace->budgetCommitment], $traces));
    }

    public function test_only_the_lines_of_the_entrys_register_type_add_to_its_value(): void
    {
        $con = $this->database();
        $this->warehouseEntry($con, 11, '2026-03-02', lines: [[20, 10]]);
        $con->query("INSERT INTO almginventario_det (codigo, solicitud, valortotal, tipomov, tiporeg) VALUES (11, 20, 500, 1, '04'), (11, 20, 700, 2, '01')");

        $this->assertSame(10.0, $this->calculate($con)[0]->amount);
    }

    public function test_an_entry_with_no_lines_has_no_value_rp_or_destinations(): void
    {
        $con = $this->database();
        $this->filing($con, 1, 0, '2026-03-02', [['2101', 100]]);
        $this->warehouseEntry($con, 11, '2026-03-02');

        $trace = $this->calculate($con)[0];

        $this->assertSame([0.0, null, []], [$trace->amount, $trace->budgetCommitment, $trace->destinations]);
    }

    public function test_the_destinations_are_every_line_of_the_filings_of_the_rp_dated_in_the_period(): void
    {
        $con = $this->database();
        $this->warehouseEntry($con, 11, '2026-03-02', lines: [[20, 10]]);
        $this->filing($con, 5, 20, '2026-03-04', [['2101', 100], ['2102', 40, '02'], ['2103', 1, '09']]);
        $this->filing($con, 6, 20, '2026-04-04', [['2104', 100]]);
        $this->filing($con, 7, 21, '2026-03-04', [['2105', 100]]);

        $this->assertSame(
            [['5', '2101', 'STOCK DE ALMACEN'], ['5', '2102', 'CONSUMO'], ['5', '2103', '']],
            $this->destinations($this->calculate($con)[0]),
        );
    }

    public function test_quirk_the_filings_and_their_lines_are_listed_whatever_their_status(): void
    {
        $con = $this->database();
        $this->warehouseEntry($con, 11, '2026-03-02', lines: [[20, 10]]);
        $this->filing($con, 5, 20, '2026-03-04', [['2101', 100]], status: 'N');

        $this->assertSame([['5', '2101', 'STOCK DE ALMACEN']], $this->destinations($this->calculate($con)[0]));
    }

    public function test_quirk_entries_with_the_same_number_each_list_the_destinations_of_all_of_them(): void
    {
        $con = $this->database();
        $this->warehouseEntry($con, 11, '2026-03-02', registerType: '01', lines: [[20, 10]]);
        $this->warehouseEntry($con, 11, '2026-03-03', registerType: '04', lines: [[30, 10]]);
        $this->warehouseEntry($con, 12, '2026-03-03', lines: [[30, 10]]);
        $this->filing($con, 5, 20, '2026-03-04', [['2101', 100]]);
        $this->filing($con, 6, 30, '2026-03-04', [['2102', 100]]);

        $traces = $this->calculate($con);

        $this->assertSame([['5', '2101', 'STOCK DE ALMACEN'], ['6', '2102', 'STOCK DE ALMACEN']], $this->destinations($traces[0]));
        $this->assertSame($this->destinations($traces[0]), $this->destinations($traces[1]));
        $this->assertSame([['6', '2102', 'STOCK DE ALMACEN']], $this->destinations($traces[2]));
    }

    public function test_the_purchases_of_the_perpetual_inventory_follow_with_the_lines_of_their_own_rp(): void
    {
        $con = $this->database();
        $this->filing($con, 5, 10, '2026-03-02', [['2101', 1000]]);
        $this->warehouseEntry($con, 1, '2026-03-05', lines: [[99, 20]]);
        $this->perpetualPurchases($con);

        $traces = $this->calculate($con);

        $this->assertSame([['1', 20.0, '99'], ['1', 50.0, '10'], ['4', 5.0, null]], array_map(fn (TrazaEntradaAlmacen $trace): array => [$trace->number, $trace->amount, $trace->budgetCommitment], $traces));
        $this->assertSame([[], [['5', '2101', 'STOCK DE ALMACEN']], []], array_map($this->destinations(...), $traces));
    }

    public function test_an_entity_without_warehouse_tables_lists_nothing(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE almginventario');

        $this->assertSame([], $this->calculate($con));
    }

    public function test_the_row_lists_its_value_and_date(): void
    {
        $con = $this->database();
        $this->warehouseEntry($con, 11, '2026-03-02', lines: [[20, 1234.5]]);

        $row = $this->calculate($con)[0]->toArray();

        $this->assertSame(['2026-03-02', 1234.5], [$row['date'], $row['amount']]);
    }

    /**
     * @return list<TrazaEntradaAlmacen>
     */
    private function calculate(mysqli $con, string $from = '2026-03-01', string $to = '2026-03-31'): array
    {
        return (new TrazaEntradaAlmacenCalculator($this->throwawayConnection()))->calculate(new TrazabilidadAlmacenCriteria($from, $to));
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    private function destinations(TrazaEntradaAlmacen $trace): array
    {
        return array_map(fn (DestinoEntradaAlmacen $destination): array => [$destination->filingId, $destination->account, $destination->purchaseDestinationName], $trace->destinations);
    }

    private function database(): mysqli
    {
        $con = $this->throwawayDatabase();
        $this->createTables($con);

        return $con;
    }
}
