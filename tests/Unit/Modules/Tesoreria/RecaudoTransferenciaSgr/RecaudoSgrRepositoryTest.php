<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrRepositoryTest extends TestCase
{
    use SgrCollectionTables;

    public function test_the_search_lists_the_collections_newest_first(): void
    {
        $this->seed($this->sgrDatabase());

        $all = $this->repository()->search(new RecaudoSgrSearch());

        $this->assertSame([12, 2, 1], array_column($all['rows'], 'number'));
        $this->assertSame(3, $all['total']);
        $this->assertSame([
            'number' => 1, 'date' => '2026-03-10', 'concept' => 'DESCUENTOS MARZO A', 'third_party' => '892', 'third_party_name' => 'DEPARTAMENTO DEL META',
            'bank_account_number' => '45050', 'destination_label' => 'Departamental', 'value' => 1000.0, 'withheld' => 320.0, 'status' => 'S', 'status_label' => 'Activo',
        ], $all['rows'][2]);

        $page = $this->repository()->search(new RecaudoSgrSearch(page: 2, perPage: 2));
        $this->assertSame([[1], 3], [array_column($page['rows'], 'number'), $page['total']]);
    }

    public function test_each_filter(): void
    {
        $this->seed($this->sgrDatabase());
        $find = fn (mixed ...$filters): array => array_column($this->repository()->search(new RecaudoSgrSearch(...$filters))['rows'], 'number');

        // Exacto: el 2 no trae el 12, y no mira los demás filtros.
        $this->assertSame([2], $find(number: 2, status: 'N', dateFrom: '2027-01-01'));
        $this->assertSame([2], $find(text: 'marzo b', dateFrom: '2027-01-01'));
        $this->assertSame([12, 2, 1], $find(text: 'del meta'));
        $this->assertSame([], $find(text: '%'));
        $this->assertSame([1], $find(value: '1000'));
        $this->assertSame([2], $find(destination: 'M'));
        $this->assertSame([12], $find(status: 'N'));
        $this->assertSame([12, 2, 1], $find(account: '45050'));
        $this->assertSame([], $find(account: '1'));
        $this->assertSame([12, 2], $find(dateFrom: '2026-03-12'));
        $this->assertSame([2, 1], $find(dateTo: '2026-03-31'));
    }

    public function test_the_status_totals_ignore_the_status_and_the_accounts_are_the_used_ones(): void
    {
        $this->seed($this->sgrDatabase());

        $this->assertSame(['S' => ['count' => 2, 'amount' => 1200.0], 'N' => ['count' => 1, 'amount' => 50.0]], $this->repository()->statusTotals(new RecaudoSgrSearch(status: 'N')));
        $this->assertSame(['S' => ['count' => 0, 'amount' => 0.0], 'N' => ['count' => 0, 'amount' => 0.0]], $this->repository()->statusTotals(new RecaudoSgrSearch(number: 99)));
        $this->assertSame([['code' => '45050', 'name' => 'BANCO AGRARIO']], $this->repository()->accounts());
    }

    public function test_find_reads_the_collection_as_ver_shows_it(): void
    {
        $this->seed($this->sgrDatabase());

        $collection = $this->repository()->find(1)?->toArray();

        $this->assertNotNull($collection);
        $this->assertSame('DESCUENTOS MARZO A', $collection['concept']);
        $this->assertSame('Departamental', $collection['destination_label']);
        $this->assertSame('ADMINISTRACION', $collection['cost_center_name']);
        $this->assertSame(['number' => '45050', 'account' => '111005', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO'], $collection['bank']);
        $this->assertSame([['code' => '1', 'name' => 'FONPET', 'value' => 600.0], ['code' => '7', 'name' => '', 'value' => 400.0]], $collection['lines']);
        $this->assertSame(1000.0, $collection['total']);
        // La 22 está inactiva: la página vieja la mostraba sin nombre.
        $this->assertSame([['code' => '01', 'name' => 'TURISMO', 'value' => 300.0], ['code' => '09', 'name' => 'CULTURA', 'value' => 20.0]], $collection['discounts']);
        $this->assertSame(320.0, $collection['discounts_total']);
    }

    public function test_the_budget_rows_are_the_ones_of_the_collections_fiscal_year(): void
    {
        $con = $this->sgrDatabase();
        $this->seed($con);
        $this->assertSame([['account' => '1.2.3', 'name' => 'SGR 2026', 'value' => 1000.0]], $this->repository()->find(1)?->budget);

        $con->query('UPDATE tesorecaudotransferenciasgr SET vigencia = 2025 WHERE id_recaudo = 1');
        $this->assertSame([['account' => '1.2.3', 'name' => 'SGR 2025', 'value' => 90.0]], $this->repository()->find(1)?->budget);
    }

    public function test_find_brings_the_voucher(): void
    {
        $con = $this->sgrDatabase();
        $number = $this->recorder($con)->create($this->newCollection(), '2026', $this->guard($con), $this->audit());

        $collection = $this->repository()->find($number)?->toArray();

        $this->assertSame(['111005', '2402', '1904', '190404001'], array_column($collection['accounting_entries'], 'account'));
        $this->assertSame([600.0, 600.0], [$collection['debit_total'], $collection['credit_total']]);
    }

    public function test_unknown_numbers_and_reversals_are_not_found_and_neighbors_skip_them(): void
    {
        $this->seed($this->sgrDatabase());
        $repository = $this->repository();

        $this->assertNull($repository->find(5));
        $this->assertNull($repository->find(9));
        $this->assertSame(['previous' => 2, 'next' => null], $repository->neighbors(12));
        $this->assertSame(['previous' => 2, 'next' => 12], $repository->neighbors(5));
        $this->assertSame(['previous' => null, 'next' => 2], $repository->neighbors(1));
    }

    private function seed(mysqli $con): void
    {
        foreach ([
            "INSERT INTO tesorecaudotransferenciasgr VALUES
                (1, '2026-03-10', 2026, '800', '45050', 'DESCUENTOS MARZO A', '', '892', '01', 1000, 'S', '101', 'D'),
                (2, '2026-03-12', 2026, '800', '45050', 'DESCUENTOS MARZO B', '', '892', '01', 200, 'S', '101', 'M'),
                (5, '2026-03-20', 2026, '800', '45050', 'REVERSION', '', '892', '01', 200, 'R', '301', 'M'),
                (12, '2026-04-01', 2026, '800', '45050', 'TRASLADO ABRIL', '', '892', '01', 50, 'N', '101', 'N')",
            "INSERT INTO tesorecaudotransferenciasgr_det (id_recaudo, ingreso, valor, estado, tipo_mov) VALUES (1, '1', 600, 0, '101'), (1, '7', 400, 0, '101')",
            "INSERT INTO tesorecaudotransferenciaretencionsgr (id_recaudo, descuento, valor, estado) VALUES (1, '13', 300, 'S'), (1, '22', 20, 'S')",
            "INSERT INTO pptoingtranpptosgr (cuenta, idrecibo, valor, vigencia, fuente, productoservicio) VALUES ('1.2.3', 1, 1000, '2026', '', ''), ('1.2.3', 1, 90, '2025', '', ''), ('', 1, 5, '2026', '', '')",
            "INSERT INTO pptocuentas VALUES ('1.2.3', 'SGR 2026', '2026', '2026'), ('1.2.3', 'SGR 2025', '2025', '2025')",
        ] as $sql) {
            $con->query($sql);
        }
    }
}
