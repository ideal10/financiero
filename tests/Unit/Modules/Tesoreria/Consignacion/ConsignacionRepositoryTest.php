<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Consignacion;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\Consignacion\ConsignacionRepository;
use Modules\Tesoreria\Consignacion\ConsignacionSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ConsignacionRepositoryTest extends TestCase
{
    use ConsignmentTables;

    public function test_it_lists_them_from_the_newest_with_what_their_lines_add_up_to(): void
    {
        $found = $this->repository($this->database())->search(new ConsignacionSearch());

        $this->assertSame(3, $found['total']);
        $this->assertSame([3, 2, 1], array_column($found['rows'], 'number'));
        $this->assertSame(['number' => 1, 'date' => '2026-03-10', 'concept' => 'PREDIAL', 'accounts' => '123-45, 678-90', 'transactions' => 'T-1, T-2', 'value' => 1500.0, 'status' => 'S', 'status_label' => 'Activa'], $found['rows'][2]);
    }

    public function test_one_without_lines_is_listed_too(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM tesoconsignaciones WHERE id_consignacioncab = 3');

        $this->assertSame([0.0, ''], [$this->repository($con)->search(new ConsignacionSearch())['rows'][0]['value'], $this->repository($con)->search(new ConsignacionSearch())['rows'][0]['accounts']]);
    }

    public function test_each_filter(): void
    {
        $con = $this->database();
        $this->assertFound([2], $con, ['numero' => '2', 'texto' => 'nada', 'estado' => 'N', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([1], $con, ['texto' => 'pred']);
        $this->assertFound([1], $con, ['texto' => 'T-2']);
        $this->assertFound([3, 1], $con, ['texto' => 'bancolombia', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([], $con, ['texto' => '%']);
        $this->assertFound([1], $con, ['valor' => '1500']);
        $this->assertFound([3, 1], $con, ['cuenta' => '678-90']);
        $this->assertFound([3], $con, ['cuenta' => '678-90', 'fecha_inicial' => '2026-04-01']);
        $this->assertFound([2], $con, ['estado' => 'N']);
        $this->assertFound([2], $con, ['fecha_inicial' => '2026-04-01', 'fecha_final' => '2026-04-30']);
        $this->assertFound([1], $con, ['pagina' => '3', 'por_pagina' => '1']);
    }

    public function test_the_totals_of_each_status_ignore_the_status_filter(): void
    {
        $this->assertSame(
            ['S' => ['count' => 2, 'amount' => 1530.0], 'N' => ['count' => 1, 'amount' => 200.0]],
            $this->repository($this->database())->statusTotals(new ConsignacionSearch(status: 'N')),
        );
    }

    public function test_it_finds_one_with_its_lines_and_its_voucher(): void
    {
        $detail = $this->repository($this->database())->find(1)?->toArray();

        $this->assertSame(1500.0, $detail['total']);
        $this->assertSame(['transaction' => 'T-1', 'cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'account' => '111005', 'account_number' => '123-45', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'value' => 1000.0], $detail['lines'][0]);
        $this->assertSame([1500.0, 1500.0], [$detail['debit_total'], $detail['credit_total']]);
        $this->assertSame('CAJA PRINCIPAL', $detail['accounting_entries'][1]['name']);
    }

    /** La pantalla anterior escondía estas líneas y el total no cuadraba. */
    public function test_a_line_whose_bank_account_is_gone_is_still_shown(): void
    {
        $con = $this->database();
        $con->query("DELETE FROM tesobancosctas WHERE cuenta = '111005'");
        $con->query("UPDATE tesobancosctas SET estado = 'N' WHERE cuenta = '111006'");

        $detail = $this->repository($con)->find(1);

        $this->assertSame(['', ''], array_column($detail->lines, 'account'));
        $this->assertSame(1500.0, $detail->total());
    }

    public function test_its_neighbors_and_the_accounts_of_the_filter(): void
    {
        $repository = $this->repository($this->database());

        $this->assertSame(['previous' => 1, 'next' => 3], $repository->neighbors(2));
        $this->assertSame(['previous' => null, 'next' => 2], $repository->neighbors(1));
        $this->assertSame([['code' => '123-45', 'name' => 'BANCO AGRARIO'], ['code' => '678-90', 'name' => 'BANCOLOMBIA']], $repository->accounts());
        $this->assertNull($repository->find(99));
    }

    private function database(): mysqli
    {
        $con = $this->consignmentDatabase();
        $recorder = $this->recorder($con);
        $line = static fn (string $transaction, string $account, float $value): array => ['transaccion' => $transaction, 'cuenta' => $account, 'cc' => '01', 'valor' => $value];
        foreach ([
            $this->consignment($con, [$line('T-1', '111005', 1000), $line('T-2', '111006', 500)], '2026-03-10', 'PREDIAL'),
            $this->consignment($con, [$line('T-3', '111005', 200)], '2026-04-10', 'ICA'),
            $this->consignment($con, [$line('T-4', '111006', 30)], '2026-05-10', 'OTROS'),
        ] as $consignment) {
            $recorder->create($consignment, $this->guard($con), $this->context());
        }
        $recorder->annul(2, $this->guard($con), $this->context());

        return $con;
    }

    private function repository(mysqli $con): ConsignacionRepository
    {
        return new ConsignacionRepository($this->throwawayConnection(), new LegacyNames($con));
    }

    /**
     * @param  list<int>  $numbers
     * @param  array<string, string>  $input
     */
    private function assertFound(array $numbers, mysqli $con, array $input): void
    {
        $this->assertSame($numbers, array_column($this->repository($con)->search(ConsignacionSearch::fromInput($input))['rows'], 'number'), (string) json_encode($input));
    }
}
