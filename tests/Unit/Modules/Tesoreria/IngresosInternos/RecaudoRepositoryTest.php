<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\IngresosInternos;

use Modules\Tesoreria\IngresosInternos\RecaudoSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecaudoRepositoryTest extends TestCase
{
    use RecaudoTables;

    /**
     * @param  array<string, string>  $input
     * @param  list<int>  $numbers
     */
    #[DataProvider('searches')]
    public function test_the_search_finds(array $input, array $numbers, float $amount): void
    {
        $this->collectionDatabase();

        $found = $this->collections()->search(RecaudoSearch::fromInput($input));

        $this->assertSame($numbers, array_column($found['rows'], 'number'));
        $this->assertSame([count($numbers), $amount], [$found['total'], $found['amount']]);
    }

    /**
     * @return array<string, array{array<string, string>, list<int>, float}>
     */
    public static function searches(): array
    {
        return [
            'todos, sin las reversiones; suman los activos' => [[], [4, 3, 2, 1], 300.0],
            'por fechas' => [['fecha_inicial' => '2026-03-05', 'fecha_final' => '2026-03-08'], [3, 2], 200.0],
            'el texto no mira las fechas' => [['texto' => 'con recaudo', 'fecha_inicial' => '2030-01-01'], [2], 200.0],
            'por número' => [['texto' => '4'], [4], 0.0],
            'por liquidación' => [['texto' => '12'], [1], 100.0],
            'por nombre' => [['texto' => 'otro tercero'], [2], 200.0],
            'un % no es comodín' => [['texto' => '%'], [], 0.0],
            'por número exacto, sin los demás filtros' => [['numero' => '3', 'texto' => 'nada', 'estado' => 'S', 'fecha_inicial' => '2030-01-01'], [3], 0.0],
            'por liquidación exacta, de cualquier fecha' => [['liquidacion' => '13', 'fecha_inicial' => '2030-01-01'], [2], 200.0],
            'la liquidación no busca las que empiezan igual' => [['liquidacion' => '1'], [], 0.0],
            'por valor' => [['valor' => '200.00'], [2], 200.0],
            'por cuenta y fechas' => [['cuenta' => '111005', 'fecha_final' => '2026-03-08'], [3, 1], 100.0],
            'anulados' => [['estado' => 'N'], [3], 0.0],
        ];
    }

    public function test_the_search_goes_by_pages_with_the_total_of_all(): void
    {
        $this->collectionDatabase();

        $found = $this->collections()->search(RecaudoSearch::fromInput(['pagina' => '2', 'por_pagina' => '2']));

        $this->assertSame([2, 1], array_column($found['rows'], 'number'));
        $this->assertSame([4, 300.0], [$found['total'], $found['amount']]);
        $this->assertSame(
            ['number' => 2, 'date' => '2026-03-05', 'settlement' => 13, 'concept' => 'CON RECAUDO ACTIVO', 'third_party' => '8925', 'third_party_name' => 'OTRO TERCERO', 'payment' => 'CSF', 'account' => '111007', 'value' => 200.0, 'status' => 'S', 'status_label' => 'Activo'],
            $found['rows'][0],
        );
    }

    public function test_the_totals_by_status_use_the_other_filters_but_not_the_status(): void
    {
        $this->collectionDatabase();
        $totals = fn (array $input): array => array_map(static fn (array $status): array => array_values($status), $this->collections()->statusTotals(RecaudoSearch::fromInput($input)));

        $this->assertSame(['S' => [2, 300.0], 'N' => [1, 50.0], 'R' => [1, 400.0]], $totals(['estado' => 'N']));
        $this->assertSame(['S' => [1, 100.0], 'N' => [0, 0.0], 'R' => [0, 0.0]], $totals(['liquidacion' => '12']));
    }

    public function test_the_accounts_of_the_filter_are_the_ones_used(): void
    {
        $con = $this->collectionDatabase();
        $con->query("UPDATE tesosinreciboscaja SET recaudado = 'caja', cuentacaja = '110501' WHERE id_recibos = 1");

        $this->assertSame([
            ['code' => '110501', 'name' => 'CAJA PRINCIPAL'], ['code' => '111005', 'name' => 'AGRARIO AHORROS'], ['code' => '111007', 'name' => 'CUENTA VIEJA'],
        ], $this->collections()->accounts());
        $this->assertSame([1], array_column($this->collections()->search(RecaudoSearch::fromInput(['cuenta' => '110501']))['rows'], 'number'));
    }

    public function test_it_reads_a_collection_with_its_settlement_its_budget_and_its_voucher(): void
    {
        $con = $this->collectionDatabase();
        $this->collector($con)->create($this->collection(), $this->guard($con), $this->audit());

        $collection = $this->collections()->find(5);
        $screen = $collection->toArray();

        $this->assertSame(['2026', 1000.5, 'banco', 1000.5, 1000.5], [$screen['fiscal_year'], $screen['total'], $screen['form'], $screen['debit_total'], $screen['credit_total']]);
        $this->assertSame(['111005', '45050', 'BANCO AGRARIO'], [$screen['collected_in']['key'], $screen['collected_in']['number'], $screen['collected_in']['name']]);
        $this->assertSame([10, 'CSF', false, ['13', '14']], [$screen['settlement']['number'], $screen['settlement']['payment'], $screen['settlement']['in_medium'], array_column($screen['settlement']['lines'], 'income')]);
        $this->assertSame(['1.1.02.01', '1.1.02.02'], array_column($collection->budget, 'account'));
        // En el PDF el comprobante va sumado por cuenta.
        $this->assertSame([['111005', 1000.5, 0.0], ['1305', 0.0, 400.25], ['1306', 0.0, 600.25]], array_map(static fn (array $line): array => [(string) $line['account'], $line['debit'], $line['credit']], $collection->toPdf()->voucher));
        $this->assertNull($this->collections()->find(99));
    }

    public function test_an_account_that_is_no_longer_active_shows_the_name_of_the_chart_of_accounts(): void
    {
        $this->collectionDatabase();

        $account = $this->collections()->find(2)->collectedIn;

        $this->assertSame(['111007', 'CUENTA VIEJA', ''], [$account->account, $account->name, $account->number]);
    }

    public function test_the_summary_says_when_and_where_a_settlement_was_collected(): void
    {
        $this->collectionDatabase();

        $this->assertSame(['number' => 1, 'date' => '2026-03-04', 'account' => '111005', 'account_name' => 'BANCO AGRARIO', 'account_number' => '45050'], $this->collections()->summary(1));
        $this->assertNull($this->collections()->summary(null));
    }

    public function test_the_neighbors_and_the_latest_skip_the_reversal_rows(): void
    {
        $this->collectionDatabase();

        $this->assertSame(['previous' => 3, 'next' => null], $this->collections()->neighbors(4));
        $this->assertSame(['previous' => null, 'next' => 2], $this->collections()->neighbors(1));
        $this->assertSame(4, $this->collections()->latest());
    }

    public function test_the_accounts_offered_are_the_active_ones_and_the_cash_only_if_it_is_set(): void
    {
        $con = $this->collectionDatabase();

        $options = $this->accounts()->options();
        $this->assertSame([['111005'], ['190404001'], null], [array_column($options['bancos'], 'account'), array_column($options['medios'], 'account'), $options['caja']]);
        $this->assertSame(['BANCO AGRARIO', 'AGRARIO AHORROS'], [$options['bancos'][0]['name'], $options['bancos'][0]['account_name']]);
        // Lo que muestra la ventana compartida de cuentas bancarias.
        $this->assertSame(['45050', '800', 'BANCO AGRARIO', 'Ahorros'], [$options['bancos'][0]['number'], $options['bancos'][0]['holder'], $options['bancos'][0]['holder_name'], $options['bancos'][0]['type']]);

        $con->query("UPDATE tesoparametros SET cuentacaja = '110501'");
        $this->assertSame('CAJA PRINCIPAL', $this->accounts()->options()['caja']['name']);
    }
}
