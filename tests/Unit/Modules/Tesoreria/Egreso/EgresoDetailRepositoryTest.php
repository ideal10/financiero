<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\EgresoDetailRepository;
use Modules\Tesoreria\Egreso\EgresoRepository;
use Modules\Tesoreria\Egreso\EgresoSearch;
use PHPUnit\Framework\TestCase;

/**
 * Buscar and Ver read what teso-girarcheques-buscar.php and
 * teso-girarchequesver-ccpet.php showed.
 */
final class EgresoDetailRepositoryTest extends TestCase
{
    use DisbursementTables;

    public function test_the_search_lists_movement_201_newest_first_with_its_filters(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->create($con);
        $this->recorder($con)->annul($first, $this->guard($con), $this->audit());
        $second = $this->create($con, ['tipo_pago' => 'caja', 'concepto' => 'SEGUNDO PAGO']);
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov, tercero, concepto) VALUES (3, 1, '2025-05-01', '2025', 'S', '201', '777', 'SIN TERCERO')");

        $all = $this->repository()->search(EgresoSearch::fromInput([]));
        $this->assertSame(3, $all['total']);
        $this->assertSame(['3', (string) $second, (string) $first], array_column($all['rows'], 'number'));
        $this->assertSame(['Activo', 'Activo', 'Anulado'], array_column($all['rows'], 'status_label'));
        $this->assertSame(['Efectivo', 'Transferencia'], array_slice(array_column($all['rows'], 'payment'), 1));

        $this->assertSame([(string) $second], $this->numbers(['texto' => 'segundo', 'estado' => 'S']));
        $this->assertSame([(string) $second, (string) $first], $this->numbers(['tercero' => 'ana']));
        $this->assertSame([(string) $second, (string) $first], $this->numbers(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']));
        // Only one date: no date filter.
        $this->assertSame(['3', (string) $second, (string) $first], $this->numbers(['fecha_inicial' => '2026-01-01']));
        $this->assertSame(['3'], $this->numbers(['orden' => '1', 'estado' => 'S', 'texto' => 'sin']));
        $this->assertSame([(string) $second], $this->numbers(['por_pagina' => '1', 'pagina' => '2']));
    }

    public function test_ver_reads_the_disbursement_its_order_its_budget_withholdings_and_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        $egreso = $this->repository()->find($number)->toArray();

        $this->assertSame('ANA PEREZ', $egreso['third_party_name']);
        $this->assertSame('Transferencia', $egreso['payment_label']);
        $this->assertSame(['account' => '111006', 'name' => 'AHORROS AGRARIO', 'number' => '678', 'type' => 'Ahorros'], $egreso['bank']);
        $this->assertSame(1999.0, $egreso['lines_total']);
        $this->assertSame(['01', '02'], array_column($egreso['withholdings'], 'code'));
        $this->assertSame([['account' => '1.1.01', 'name' => 'ICA', 'value' => 20.0], ['account' => '1.1.02', 'name' => 'ICA RURAL', 'value' => 20.0]], $egreso['budget_withholdings']);
        $this->assertSame(940.0, $egreso['debit_total']);
        $this->assertNull($egreso['reversal']);

        $this->recorder($con)->reverse($number, '2026-04-01', 'PAGO DOBLE AL BENEFICIARIO', $this->guard($con), $this->audit());
        $this->assertSame(['date' => '2026-04-01', 'concept' => 'PAGO DOBLE AL BENEFICIARIO'], $this->repository()->find($number)->toArray()['reversal']);
        $this->assertNull($this->repository()->find(99));
    }

    public function test_neighbors_skip_numbers_that_do_not_exist(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov) VALUES (1, 1, '2026-01-01', '2026', 'S', '201'), (4, 1, '2026-01-01', '2026', 'S', '201'), (4, 1, '2026-01-01', '2026', 'R', '401')");

        $this->assertSame(['previous' => 1, 'next' => null], $this->repository()->neighbors(4));
        $this->assertSame(['previous' => 1, 'next' => 4], $this->repository()->neighbors(2));
    }

    /**
     * @param  array<string, string>  $filters
     * @return list<string>
     */
    private function numbers(array $filters): array
    {
        return array_column($this->repository()->search(EgresoSearch::fromInput($filters))['rows'], 'number');
    }

    private function repository(): EgresoDetailRepository
    {
        return new EgresoDetailRepository($this->throwawayConnection(), new EgresoRepository($this->throwawayConnection()));
    }
}
