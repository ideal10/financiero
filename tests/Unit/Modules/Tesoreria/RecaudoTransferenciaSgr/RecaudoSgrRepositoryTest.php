<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferenciaSgr;

use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RecaudoSgrRepositoryTest extends TestCase
{
    use SgrCollectionTables;

    public function test_the_search_lists_collections_newest_first_with_like_on_the_number(): void
    {
        $this->seed($this->sgrDatabase());
        $repository = $this->repository();

        $all = $repository->search(new RecaudoSgrSearch());
        $this->assertSame([12, 2, 1], array_column($all['rows'], 'number'));
        $this->assertSame(3, $all['total']);
        $this->assertSame(['number' => 12, 'concept' => 'TRASLADO ABRIL', 'date' => '2026-04-01', 'third_party' => '892', 'third_party_name' => 'DEPARTAMENTO DEL META', 'value' => 50.0, 'status' => 'N', 'status_label' => 'Anulado'], $all['rows'][0]);

        $this->assertSame([12, 2], array_column($repository->search(new RecaudoSgrSearch('2'))['rows'], 'number'));
        $this->assertSame([2], array_column($repository->search(new RecaudoSgrSearch('', 'marzo b'))['rows'], 'number'));
        $this->assertSame([2, 1], array_column($repository->search(new RecaudoSgrSearch('', '', 1, 25, '2026-03-10', '2026-03-31'))['rows'], 'number'));
        $this->assertSame([12], array_column($repository->search(new RecaudoSgrSearch('', '', 1, 25, '2026-04-01', '2026-04-01'))['rows'], 'number'));
        $page = $repository->search(new RecaudoSgrSearch('', '', 2, 2));
        $this->assertSame([[1], 3], [array_column($page['rows'], 'number'), $page['total']]);
    }

    public function test_find_reads_the_collection_as_ver_shows_it(): void
    {
        $this->seed($this->sgrDatabase());

        $collection = $this->repository()->find(1, '2026')?->toArray();

        $this->assertNotNull($collection);
        $this->assertSame('DESCUENTOS MARZO A', $collection['concept']);
        $this->assertSame('Departamental', $collection['destination_label']);
        $this->assertSame('ADMINISTRACION', $collection['cost_center_name']);
        $this->assertSame(['number' => '45050', 'account' => '111005', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO'], $collection['bank']);
        $this->assertSame([['code' => '1', 'name' => 'FONPET', 'value' => 600.0], ['code' => '7', 'name' => '', 'value' => 400.0]], $collection['lines']);
        $this->assertSame(1000.0, $collection['total']);
        // Withholding 22 is inactive: legacy showed it without a name.
        $this->assertSame([['code' => '13', 'name' => 'TURISMO', 'value' => 300.0], ['code' => '22', 'name' => '', 'value' => 20.0]], $collection['discounts']);
        $this->assertSame(320.0, $collection['discounts_total']);
    }

    public function test_the_budget_tab_uses_the_users_fiscal_year(): void
    {
        $this->seed($this->sgrDatabase());

        $this->assertSame([['account' => '1.2.3', 'name' => 'SGR 2026', 'value' => 1000.0]], $this->repository()->find(1, '2026')?->budget);
        $this->assertSame([['account' => '1.2.3', 'name' => 'SGR 2025', 'value' => 90.0]], $this->repository()->find(1, '2025')?->budget);
    }

    public function test_unknown_numbers_and_reversals_are_not_found_and_neighbors_skip_them(): void
    {
        $this->seed($this->sgrDatabase());
        $repository = $this->repository();

        $this->assertNull($repository->find(5, '2026'));
        $this->assertNull($repository->find(9, '2026'));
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
