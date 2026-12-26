<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\TrasladoBancario;

use Modules\Tesoreria\TrasladoBancario\TrasladoSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Los traslados de la base: 1 interno, 2 anulado, 3 SSF que devuelve el 4,
 * 5 SSF por devolver, 6 a otra entidad, 7 de otra entidad y 8 reversado.
 */
final class TrasladoRepositoryTest extends TestCase
{
    use TransferTables;

    public function test_it_lists_them_from_the_newest_without_the_reversals(): void
    {
        $found = $this->repository($this->database())->search(new TrasladoSearch());

        $this->assertSame(8, $found['total']);
        $this->assertSame([8, 7, 6, 5, 4, 3, 2, 1], array_column($found['rows'], 'number'));
        $this->assertSame([
            'number' => 1, 'date' => '2026-01-10', 'concept' => 'NOMINA', 'movement' => 'Interno', 'transactions' => 'T-1, T-2', 'origin' => '123-45, 678-90', 'destination' => '678-90, 123-45',
            'value' => 1500.0, 'status' => 'S', 'status_label' => 'Activo', 'is_pending_return' => false,
        ], $found['rows'][7]);
        $this->assertSame(['De 18 - ACUEDUCTO', 'A 18 - ACUEDUCTO'], array_column(array_slice($found['rows'], 1, 2), 'movement'));
        $this->assertSame([5], array_column(array_filter($found['rows'], static fn (array $row): bool => $row['is_pending_return']), 'number'));
    }

    public function test_each_filter(): void
    {
        $con = $this->database();
        $this->assertFound([2], $con, ['numero' => '2', 'texto' => 'nada', 'estado' => 'R', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([1], $con, ['texto' => 'nomi', 'fecha_inicial' => '2030-01-01']);
        $this->assertFound([1], $con, ['texto' => 'T-2']);
        $this->assertFound([8, 7, 6, 5, 4, 3, 2, 1], $con, ['texto' => 'agrario']);
        $this->assertFound([], $con, ['texto' => '%']);
        $this->assertFound([1], $con, ['valor' => '1500']);
        $this->assertFound([7], $con, ['cuenta' => 'EXTERNA']);
        $this->assertFound([8, 5, 4, 3, 2, 1], $con, ['clase' => 'interno']);
        $this->assertFound([6], $con, ['clase' => 'salida']);
        $this->assertFound([7], $con, ['clase' => 'entrada']);
        $this->assertFound([5, 3], $con, ['clase' => 'ssf']);
        $this->assertFound([5], $con, ['clase' => 'pendiente']);
        $this->assertFound([4], $con, ['clase' => 'devolucion']);
        $this->assertFound([8], $con, ['estado' => 'R']);
        $this->assertFound([2], $con, ['fecha_inicial' => '2026-02-01', 'fecha_final' => '2026-02-28']);
        $this->assertFound([6], $con, ['pagina' => '3', 'por_pagina' => '1']);
    }

    public function test_the_totals_of_each_status_ignore_the_status_filter(): void
    {
        $this->assertSame(
            ['S' => ['count' => 6, 'amount' => 6500.0], 'N' => ['count' => 1, 'amount' => 1000.0], 'R' => ['count' => 1, 'amount' => 1000.0]],
            $this->repository($this->database())->statusTotals(new TrasladoSearch(status: 'N')),
        );
    }

    public function test_it_finds_an_internal_one(): void
    {
        $detail = $this->repository($this->database())->find(1);

        $this->assertTrue($detail->isInternal);
        $this->assertSame([1500.0, '2026', 'JDOE', 'Interno', ''], [$detail->total(), $detail->fiscalYear, $detail->userName, $detail->movement, $detail->counterpart]);
        $this->assertSame(['cost_center' => '01', 'cost_center_name' => 'ADMINISTRACION', 'account' => '111005', 'number' => '123-45', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO'], $detail->lines[0]['origin']);
        $this->assertSame([1500.0, 1500.0], [$detail->toArray()['debit_total'], $detail->toArray()['credit_total']]);
        // El PDF lleva el neto de cada cuenta: entraron 500 y salieron 1.000.
        $this->assertSame([['111005', 0.0, 500.0], ['111006', 500.0, 0.0]], array_map(static fn (array $row): array => [$row['account'], $row['debit'], $row['credit']], $detail->accountBalances()));
    }

    public function test_it_names_only_its_own_side_of_one_with_another_entity(): void
    {
        $repository = $this->repository($this->database());

        $out = $repository->find(6);
        $this->assertFalse($out->isInternal);
        $this->assertSame(['A 18 - ACUEDUCTO', '1'], [$out->movement, $out->counterpart]);
        $this->assertSame(['ADMINISTRACION', ''], [$out->lines[0]['origin']['cost_center_name'], $out->lines[0]['destination']['cost_center_name']]);

        $in = $repository->find(7);
        $this->assertSame('De 18 - ACUEDUCTO', $in->movement);
        $this->assertSame(['', 'ADMINISTRACION'], [$in->lines[0]['origin']['cost_center_name'], $in->lines[0]['destination']['cost_center_name']]);
    }

    public function test_it_says_what_happened_to_an_ssf(): void
    {
        $repository = $this->repository($this->database());

        $this->assertSame([4, false], [$repository->find(3)->returnedBy, $repository->find(3)->isPendingReturn()]);
        $this->assertSame([null, true], [$repository->find(5)->returnedBy, $repository->find(5)->isPendingReturn()]);
        $this->assertSame(3, $repository->find(4)->lines[0]['returns']);
    }

    public function test_a_reversed_one_carries_its_reversal(): void
    {
        $detail = $this->repository($this->database())->find(8);

        $this->assertSame('Reversado', $detail->statusLabel());
        $this->assertSame(['date' => '2026-12-20', 'concept' => 'Se hizo a otra cuenta', 'user_name' => 'ANA'], $detail->reversal);
    }

    public function test_an_old_one_without_type_or_lines_is_still_shown(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesotraslados SET tipo_traslado = 'SDF' WHERE id_trasladocab = 1");
        $con->query('DELETE FROM tesotraslados WHERE id_trasladocab = 2');
        $repository = $this->repository($con);

        $this->assertSame(['Sin definir', false], [$repository->find(1)->movement, $repository->find(1)->isInternal]);
        $this->assertFound([2, 1], $con, ['clase' => 'antiguo']);
        $this->assertFound([8, 5, 4, 3], $con, ['clase' => 'interno']);
        $this->assertSame([[], false], [$repository->find(2)->lines, $repository->find(2)->isInternal]);
        $this->assertSame([0.0, ''], [$repository->search(new TrasladoSearch(number: 2))['rows'][0]['value'], $repository->search(new TrasladoSearch(number: 2))['rows'][0]['origin']]);
    }

    public function test_its_neighbors_and_accounts(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesotraslados_cab VALUES (0, 0, '2022-01-01', '2022', 'S', 'X', '', '201', 0, '', '')");
        $repository = $this->repository($con);

        $this->assertSame(['previous' => null, 'next' => 2], $repository->neighbors(1));
        $this->assertSame(['previous' => 7, 'next' => null], $repository->neighbors(8));
        $this->assertSame([['code' => '123-45', 'name' => 'BANCO AGRARIO'], ['code' => '678-90', 'name' => 'BANCOLOMBIA'], ['code' => 'EXTERNA', 'name' => 'BANCO AGRARIO']], $repository->accounts());
        $this->assertNull($repository->find(99));
    }

    private function database(): mysqli
    {
        $con = $this->transferDatabase();
        $back = ['cuenta_origen' => '111006', 'cuenta_destino' => '111005'];
        $this->create($con, $this->transfer($con, [self::line(), self::line(['transaccion' => 'T-2', 'valor' => 500] + $back)], '2026-01-10', 'NOMINA'));
        $this->create($con, $this->transfer($con, date: '2026-02-10', concept: 'OTRO'));
        $this->create($con, $this->transfer($con, [self::line(['fondos' => 'SSF'])], '2026-03-10', 'PRESTAMO'));
        $this->create($con, $this->transfer($con, [self::line(['fondos' => 'DEV', 'devuelve' => 3] + $back)], '2026-04-10', 'DEVOLUCION'));
        $this->create($con, $this->transfer($con, [self::line(['fondos' => 'SSF'])], '2026-05-10', 'PRESTAMO 2'));
        $this->create($con, $this->transfer($con, date: '2026-06-10', concept: 'AL ACUEDUCTO', destination: '18'));
        // El que habría guardado la otra entidad aquí.
        $con->query("INSERT INTO tesotraslados_cab VALUES (7, 7, '2026-07-10', '2026', 'S', 'DEL ACUEDUCTO', '18', '201', 16, '33', 'EVA')");
        $con->query("INSERT INTO tesotraslados (id_trasladocab, fecha, ntransaccion, cco, ncuentaban1, tercero1, ccd, ncuentaban2, tercero2, valor, estado, tipo_traslado, destino_ext, tipo_mov, tipo_pago, trasladoSSF, idSSF) VALUES (7, '2026-07-10', 'T-7', '01', 'EXTERNA', '800', '01', '678-90', '801', 1000, 'S', 'EXT', '16', '201', 'CSF', 'N', 0)");
        $this->create($con, $this->transfer($con, date: '2026-08-10', concept: 'MAL HECHO'));
        $this->annul($con, 2);
        $this->reverse($con, 8, '2026-12-20');

        return $con;
    }

    /**
     * @param  list<int>  $numbers
     * @param  array<string, string>  $input
     */
    private function assertFound(array $numbers, mysqli $con, array $input): void
    {
        $this->assertSame($numbers, array_column($this->repository($con)->search(TrasladoSearch::fromInput($input))['rows'], 'number'), (string) json_encode($input));
    }
}
