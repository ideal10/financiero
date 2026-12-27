<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use Modules\Tesoreria\Egreso\EgresoDetailRepository;
use Modules\Tesoreria\Egreso\EgresoRepository;
use Modules\Tesoreria\Egreso\EgresoSearch;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leen Buscar y Ver.
 */
final class EgresoDetailRepositoryTest extends TestCase
{
    use DisbursementTables;

    public function test_the_search_lists_movement_201_newest_first_with_its_filters(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->create($con);
        $this->recorder($con)->annul($first, $this->guard($con), $this->audit());
        $second = $this->pay($con, 100, 0, 1000, ['tipo_pago' => 'caja', 'concepto' => 'SEGUNDO PAGO AL 10%']);
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, estado, tipo_mov, tercero, concepto, pago) VALUES (3, 1, '2025-05-01', '2025', 'S', '201', '777', 'SIN TERCERO', 'caja')");

        $all = $this->repository()->search(EgresoSearch::fromInput(['por_pagina' => '']));
        $this->assertSame(3, $all['total']);
        $this->assertSame([3, $second, $first], array_column($all['rows'], 'number'));
        $this->assertSame(['Activo', 'Activo', 'Anulado'], array_column($all['rows'], 'status_label'));
        $this->assertSame([false, true, false], array_column($all['rows'], 'is_partial'));
        $this->assertSame([94.0, 940.0], array_slice(array_column($all['rows'], 'value'), 1));

        $this->assertSame([$second], $this->numbers(['texto' => 'segundo', 'estado' => 'S']));
        $this->assertSame([$second], $this->numbers(['texto' => '10%']));
        $this->assertSame([$second, $first], $this->numbers(['texto' => 'ana']));
        $this->assertSame([$second, $first], $this->numbers(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31']));
        // El número y la obligación buscan en todas las fechas.
        $this->assertSame([3], $this->numbers(['numero' => '3', 'fecha_inicial' => '2026-01-01', 'estado' => 'N']));
        $this->assertSame([3], $this->numbers(['orden' => '1', 'fecha_inicial' => '2026-01-01']));
        $this->assertSame([$first], $this->numbers(['documento' => '77']));
        $this->assertSame([$first], $this->numbers(['cuenta' => '111006']));
        $this->assertSame([3, $second], $this->numbers(['forma' => 'caja']));
        $this->assertSame([$second], $this->numbers(['valor' => '94']));
        $this->assertSame([$second], $this->numbers(['por_pagina' => '1', 'pagina' => '2']));

        $this->assertSame(
            ['S' => ['count' => 1, 'amount' => 94.0], 'N' => ['count' => 1, 'amount' => 940.0], 'R' => ['count' => 0, 'amount' => 0.0]],
            $this->repository()->statusTotals(EgresoSearch::fromInput(['texto' => 'ana', 'estado' => 'S'])),
        );
    }

    public function test_the_account_filter_lists_only_those_that_paid(): void
    {
        $con = $this->disbursementDatabase();
        $this->create($con);

        $accounts = $this->repository()->accounts();

        $this->assertSame(['111006'], array_column($accounts, 'code'));
        $this->assertNotSame('', $accounts[0]['name']);
    }

    public function test_a_disbursement_without_detail_paid_the_whole_order(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);
        $con->query('DELETE FROM tesoegresos_det');
        $con->query('DELETE FROM tesoegresos_retenciones');

        $egreso = $this->repository()->find($number)->toArray();

        $this->assertSame([600.0, 400.0], array_column($egreso['lines'], 'value'));
        $this->assertSame([40.0, 20.0], array_column($egreso['withholdings'], 'value'));
        $this->assertSame([false, 0.0], [$egreso['is_partial'], $egreso['order_balance']]);
    }

    public function test_ver_of_a_partial_payment_shows_what_it_paid_and_the_balance(): void
    {
        $con = $this->disbursementDatabase();
        $first = $this->pay($con, 300, 0, 1000);
        $second = $this->pay($con, 100, 100, 700);

        $egreso = $this->repository()->find($second)->toArray();

        $this->assertSame([[100.0, 6.0, 94.0], [100.0, 6.0, 94.0]], array_map(static fn (array $line): array => [$line['value'], $line['withheld'], $line['net']], $egreso['lines']));
        $this->assertSame([8.0, 4.0], array_column($egreso['withholdings'], 'value'));
        $this->assertSame([true, 1000.0, 500.0], [$egreso['is_partial'], $egreso['order_value'], $egreso['order_balance']]);
        $this->assertSame([[$first, 300.0, 282.0], [$second, 200.0, 188.0]], array_map(static fn (array $p): array => [$p['number'], $p['gross'], $p['net']], $egreso['order_payments']));
    }

    public function test_ver_reads_the_disbursement_its_order_its_budget_withholdings_and_voucher(): void
    {
        $con = $this->disbursementDatabase();
        $number = $this->create($con);

        $egreso = $this->repository()->find($number)->toArray();

        $this->assertSame('ANA PEREZ', $egreso['third_party_name']);
        $this->assertSame('Transferencia', $egreso['payment_label']);
        $this->assertSame(['account' => '111006', 'name' => 'AHORROS AGRARIO', 'number' => '678', 'type' => 'Ahorros'], $egreso['bank']);
        // La línea anulada de la orden no se paga.
        $this->assertSame([600.0, 400.0], array_column($egreso['lines'], 'value'));
        $this->assertSame(['01', '02'], array_column($egreso['withholdings'], 'code'));
        $this->assertSame([['account' => '1.1.01', 'name' => 'ICA', 'value' => 20.0], ['account' => '1.1.02', 'name' => 'ICA RURAL', 'value' => 20.0]], $egreso['budget_withholdings']);
        $this->assertSame(940.0, array_sum(array_column($egreso['entries'], 'debit')));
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
     * @return list<int>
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
