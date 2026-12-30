<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReporteLegalizaciones;

use Modules\Tesoreria\ReporteLegalizaciones\Comision;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesQuery;
use Modules\Tesoreria\ReporteLegalizaciones\ReporteLegalizacionesSearch;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\DevolucionComision\RefundTables;

/**
 * Sobre los datos de RefundTables: la obligación 10 (1.000 menos 100 de retenciones),
 * la 11 reversada, la 12 anulada y la 13, que no es de comisión.
 */
final class ReporteLegalizacionesQueryTest extends TestCase
{
    use RefundTables;

    private mysqli $connection;

    private ReporteLegalizacionesQuery $query;

    protected function setUp(): void
    {
        $this->connection = $this->refundDatabase();
        $this->query = new ReporteLegalizacionesQuery($this->throwawayConnection());
    }

    public function test_the_balance_takes_off_the_withholdings_the_settlements_and_the_refunds(): void
    {
        $this->savedSettlement($this->connection, 10, '300');
        $this->savedRefund($this->connection, 10, value: '200');
        $this->savedRefund($this->connection, 10, '2026-03-12', value: '50.55');

        $rows = $this->rowsOf([]);

        $this->assertCount(1, $rows);
        $this->assertSame([
            'number' => 10,
            'date' => '2026-02-01',
            'third_party' => '900',
            'third_party_name' => 'ANA PEREZ',
            'purpose' => 'VIATICOS COMISION BOGOTA',
            'net' => 900.0,
            'settled' => 300.0,
            'refunded' => 250.55,
            'balance' => 349.45,
            'status' => 'PARCIAL',
            'settlements' => [['number' => 1, 'date' => '2026-03-05', 'value' => 300.0]],
            'refunds' => [['number' => 1, 'date' => '2026-03-10', 'value' => 200.0], ['number' => 2, 'date' => '2026-03-12', 'value' => 50.55]],
        ], $rows[0]->toArray());
    }

    public function test_annulled_settlements_and_refunds_do_not_count(): void
    {
        $this->savedSettlement($this->connection, 10, '300', 'N');
        $this->savedRefund($this->connection, 10, status: 'N');

        $row = $this->rowsOf([])[0];

        $this->assertSame([900.0, 'PENDIENTE', [], []], [$row->balance, $row->status, $row->settlements, $row->refunds]);
        $this->assertSame([], $this->rowsOf(['legalizacion' => '1']));
        $this->assertSame([], $this->rowsOf(['devolucion' => '1']));
    }

    /**
     * El reporte anterior mostraba la reversada dos veces, y repetía la que estuviera
     * marcada dos veces como comisión.
     */
    public function test_reversed_annulled_and_repeated_ones_do_not_add_up(): void
    {
        $this->connection->query("INSERT INTO tesoordenpago VALUES (11, '2026-02-02', '2026', 4, '900', 'REVERSION', 500, 0, 'R', '401')");
        $this->connection->query("INSERT INTO tesoordenpago_comision (orden_id, comision) VALUES (10, 'S')");

        $this->assertSame([10], $this->numbers([]));
        foreach (['11', '12', '13'] as $number) {
            $this->assertSame([], $this->numbers(['numero' => $number]));
        }
    }

    public function test_each_status_follows_the_balance_with_its_totals(): void
    {
        $this->moreCommissions();

        $this->assertSame([14 => 'CERRADA', 15 => 'EXCEDIDA', 16 => 'PARCIAL', 10 => 'PENDIENTE'], array_replace([14 => '', 15 => '', 16 => '', 10 => ''], array_column($this->rowsOf([]), 'status', 'number')));
        $this->assertSame([
            'PENDIENTE' => ['count' => 1, 'amount' => 900.0],
            'PARCIAL' => ['count' => 1, 'amount' => 60.0],
            'CERRADA' => ['count' => 1, 'amount' => 0.0],
            'EXCEDIDA' => ['count' => 1, 'amount' => -20.0],
        ], $this->query->statusTotals($this->search(['estado' => 'PARCIAL'])), 'Los estados no miran el estado escogido');
        $this->assertSame(['count' => 4, 'net' => 1200.0, 'settled' => 180.0, 'refunded' => 80.0, 'balance' => 940.0], $this->query->totals($this->search([])));
        foreach (Comision::STATUSES as $status => $label) {
            $this->assertCount(1, $this->rowsOf(['estado' => $status]), $label);
        }
        $this->assertSame(1, $this->query->totals($this->search(['estado' => 'PARCIAL']))['count']);
    }

    public function test_the_filters(): void
    {
        $this->moreCommissions();

        $this->assertSame([16, 15, 14], $this->numbers(['fecha_inicial' => '2026-04-01', 'fecha_final' => '2026-04-30']));
        $this->assertSame([10], $this->numbers(['numero' => '10', 'fecha_inicial' => '2026-04-01', 'estado' => 'CERRADA', 'valor' => '1']));
        $this->assertSame([10], $this->numbers(['texto' => 'bogota', 'fecha_inicial' => '2026-04-01']));
        $this->assertSame([16, 15, 14, 10], $this->numbers(['texto' => 'ana perez']));
        $this->assertSame([15], $this->numbers(['legalizacion' => '2', 'fecha_final' => '2026-01-01']));
        $this->assertSame([16], $this->numbers(['devolucion' => '2', 'fecha_final' => '2026-01-01']));
        $this->assertSame([10], $this->numbers(['valor' => '900.00']));
    }

    public function test_it_pages_from_the_newest(): void
    {
        $this->moreCommissions();

        $this->assertSame([16, 15], $this->numbers(['por_pagina' => '2']));
        $this->assertSame([14, 10], $this->numbers(['por_pagina' => '2', 'pagina' => '2']));
        $this->assertSame([], $this->numbers(['fecha_inicial' => '2030-01-01']));
        $this->assertSame(['count' => 0, 'net' => 0.0, 'settled' => 0.0, 'refunded' => 0.0, 'balance' => 0.0], $this->query->totals($this->search(['fecha_inicial' => '2030-01-01'])));
    }

    /**
     * Tres comisiones de 100 en abril: la 14 sin saldo, la 15 pasada en 20 y la 16 con 60.
     */
    private function moreCommissions(): void
    {
        foreach ([14, 15, 16] as $number) {
            $this->connection->query("INSERT INTO tesoordenpago VALUES ({$number}, '2026-04-10', '2026', 9, '900', 'OTRA', 100, 0, 'S', '201')");
            $this->connection->query("INSERT INTO tesoordenpago_comision (orden_id, comision) VALUES ({$number}, 'S')");
        }
        $this->savedSettlement($this->connection, 14, '60');
        $this->savedRefund($this->connection, 14, value: '40');
        $this->savedSettlement($this->connection, 15, '120');
        $this->savedRefund($this->connection, 16, value: '40');
    }

    /**
     * @param  array<string, string>  $input
     */
    private function search(array $input): ReporteLegalizacionesSearch
    {
        return ReporteLegalizacionesSearch::fromInput($input);
    }

    /**
     * @param  array<string, string>  $input
     * @return list<Comision>
     */
    private function rowsOf(array $input): array
    {
        return $this->query->rows($this->search($input));
    }

    /**
     * @param  array<string, string>  $input
     * @return list<int>
     */
    private function numbers(array $input): array
    {
        return array_column($this->rowsOf($input), 'number');
    }
}
