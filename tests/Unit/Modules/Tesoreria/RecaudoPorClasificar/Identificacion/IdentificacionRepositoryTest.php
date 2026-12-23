<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRepository;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSearch;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\CollectionTables;

/**
 * The repository reads what teso-sinidentificar-ventana.php, teso-identificar.php,
 * teso-buscaidentificar.php and teso-editaidentificar.php read, quirks included.
 */
final class IdentificacionRepositoryTest extends TestCase
{
    use CollectionTables;

    public function test_the_pending_collections_are_the_active_ones_newest_first(): void
    {
        $found = (new IdentificacionRepository($this->database()))->pending();

        $this->assertSame(['8', '6', '4'], array_column($found, 'number'));
        $this->assertSame(
            ['number' => '6', 'date' => '2026-03-20', 'fiscal_year' => '2025', 'concept' => 'APORTES MARZO', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'value' => 1500.5],
            $found[1],
        );
    }

    public function test_the_pending_collections_include_any_movement(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 9, '2026-04-10', 'S', 'REVERSION', values: ['5'], movement: '401');

        $this->assertSame(['9', '8', '6', '4'], array_column((new IdentificacionRepository($con))->pending(), 'number'));
    }

    public function test_the_pending_search_looks_in_the_number_the_concept_and_the_taxpayer(): void
    {
        $repository = new IdentificacionRepository($this->database());

        $this->assertSame(['6'], array_column($repository->pending('marzo'), 'number'));
        $this->assertSame(['6'], array_column($repository->pending('6'), 'number'));
        $this->assertSame(['8', '6', '4'], array_column($repository->pending('ana perez'), 'number'));
        $this->assertSame(['8', '6', '4'], array_column($repository->pending('900'), 'number'));
        $this->assertSame([], $repository->pending('%'));
        $this->assertSame([], $repository->pending("x' OR '1'='1"));
    }

    public function test_a_collection_with_an_active_identification_is_not_pending(): void
    {
        // La 4 y la 6 tienen un ingreso activo aunque su estado siga en S.
        $this->assertSame(['8'], array_column((new IdentificacionRepository($this->identifications()))->pending(), 'number'));
    }

    public function test_it_loads_the_picked_collection_with_its_bank_and_lines(): void
    {
        $collection = (new IdentificacionRepository($this->database()))->collection('6');

        $this->assertNotNull($collection);
        $this->assertSame(['6', '2026-03-20', '2025', 'APORTES MARZO', '900', 'ANA PEREZ', '01', 'ADMINISTRACION'], [
            $collection->number, $collection->date, $collection->fiscalYear, $collection->concept, $collection->thirdParty,
            $collection->thirdPartyName, $collection->costCenter, $collection->costCenterName,
        ]);
        $this->assertSame(['111005', '123-45', '800', 'BANCO AGRARIO', 'CUENTA CORRIENTE AGRARIO', 'Corriente'], [
            $collection->bankAccount, $collection->bankAccountNumber, $collection->bankHolder, $collection->bankHolderName,
            $collection->bankName, $collection->bankType,
        ]);
        $this->assertTrue($collection->hasBank());
        $this->assertSame([['99', 'INGRESOS POR CLASIFICAR', '1000'], ['99', 'INGRESOS POR CLASIFICAR', '500.5']], array_map(fn ($line): array => [$line->incomeCode, $line->incomeName, $line->value], $collection->lines));
        $this->assertSame(1500.5, $collection->total());
    }

    public function test_the_picked_collection_is_sent_to_the_screen_with_its_lines_and_total(): void
    {
        $data = (new IdentificacionRepository($this->database()))->collection('6')?->toArray();

        $this->assertSame(['6', '111005', '123-45', true, 1500.5], [$data['number'], $data['bank_account'], $data['bank_account_number'], $data['has_bank'], $data['total']]);
        $this->assertSame([['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000'], ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '500.5']], $data['lines']);
    }

    public function test_a_collection_that_does_not_exist_is_not_loaded(): void
    {
        $this->assertNull((new IdentificacionRepository($this->database()))->collection('99'));
    }

    public function test_the_lines_are_every_row_whatever_the_movement_and_the_taxpayer_is_the_last_rows(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 6, '2026-03-20', 'R', 'REVERSION', '800', ['9999'], '401');

        $collection = (new IdentificacionRepository($con))->collection('6');

        $this->assertSame(['1000', '500.5', '9999'], array_column(array_map(fn ($line): array => (array) $line, $collection?->lines ?? []), 'value'));
        $this->assertSame(['800', 'BANCO AGRARIO'], [$collection?->thirdParty, $collection?->thirdPartyName]);
    }

    public function test_the_voucher_account_is_found_even_when_the_bank_account_is_inactive_but_the_bank_is_not_shown(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesobancosctas SET estado = 'N'");

        $collection = (new IdentificacionRepository($con))->collection('6');

        $this->assertSame(['111005', '', '', '', false], [$collection?->bankAccount, $collection?->bankAccountNumber, $collection?->bankHolder, $collection?->bankHolderName, $collection?->hasBank()]);
    }

    public function test_a_collection_whose_account_number_matches_no_bank_account_keeps_that_number_as_its_account(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET ncuentaban = '999' WHERE id_recaudo = 6");

        $collection = (new IdentificacionRepository($con))->collection('6');

        $this->assertSame(['999', false], [$collection?->bankAccount, $collection?->hasBank()]);
    }

    public function test_of_several_bank_accounts_with_the_number_the_last_account_wins(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesobancosctas VALUES ('111010', '800', '123-45', 'Ahorros', 'S', '')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111010', 'CUENTA AHORROS AGRARIO', 'Auxiliar')");

        $collection = (new IdentificacionRepository($con))->collection('6');

        $this->assertSame(['111010', 'CUENTA AHORROS AGRARIO', 'Ahorros'], [$collection?->bankAccount, $collection?->bankName, $collection?->bankType]);
    }

    public function test_a_bank_account_without_a_name_in_the_chart_is_still_a_bank(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM cuentasnicsp');

        $collection = (new IdentificacionRepository($con))->collection('6');

        $this->assertSame(['111005', '', true], [$collection?->bankAccount, $collection?->bankName, $collection?->hasBank()]);
    }

    public function test_the_search_lists_the_identifications_newest_first(): void
    {
        $found = (new IdentificacionRepository($this->identifications()))->search(new IdentificacionSearch(dateFrom: '2026-03-05', dateTo: '2026-03-20'));

        $this->assertSame(['2', '1'], array_column($found['rows'], 'number'));
        $this->assertSame([
            'number' => '2', 'collection' => '5', 'date' => '2026-03-20', 'concept' => 'ENERO PASADO', 'third_party' => '800',
            'third_party_name' => 'BANCO AGRARIO', 'bank_account_number' => '123-45', 'value' => 10.0, 'status' => 'N',
        ], $found['rows'][0]);
        // El valor suma solo los activos.
        $this->assertSame([2, 70.0], [$found['total'], $found['amount']]);
    }

    public function test_a_reversed_identification_is_listed_once_by_its_creation_row(): void
    {
        $found = (new IdentificacionRepository($this->identifications()))->search(new IdentificacionSearch());

        $this->assertSame([['4', 'S'], ['3', 'R'], ['2', 'N'], ['1', 'S']], array_map(fn (array $row): array => [$row['number'], $row['status']], $found['rows']));
        $this->assertSame(1500.5, $found['rows'][1]['value']);
    }

    public function test_each_filter_works_on_its_own_and_they_add_up(): void
    {
        $repository = new IdentificacionRepository($this->identifications());
        $numbers = fn (IdentificacionSearch $search): array => array_column($repository->search($search)['rows'], 'number');

        $this->assertSame(['4', '3'], $numbers(new IdentificacionSearch(dateFrom: '2026-04-01')));
        $this->assertSame(['2', '1'], $numbers(new IdentificacionSearch(dateTo: '2026-03-31')));
        $this->assertSame(['3', '1'], $numbers(new IdentificacionSearch('marzo')));
        $this->assertSame(['2'], $numbers(new IdentificacionSearch('banco agr')));
        // Un número busca el ingreso y el recaudo.
        $this->assertSame(['4', '1'], $numbers(new IdentificacionSearch('4')));
        $this->assertSame(['3'], $numbers(new IdentificacionSearch('marzo', status: 'R')));
        // El texto busca en todas las fechas.
        $this->assertSame(['3', '1'], $numbers(new IdentificacionSearch('marzo', dateFrom: '2026-04-02')));
        $this->assertSame([], $numbers(new IdentificacionSearch('%')));
        $this->assertSame([], $numbers(new IdentificacionSearch("x' OR '1'='1")));
    }

    public function test_the_exact_filters_and_the_account(): void
    {
        $con = $this->identifications();
        $con->query("UPDATE tesoidentificar SET ncuentaban = '777' WHERE id = 3");
        $repository = new IdentificacionRepository($con);
        $find = fn (array $input): array => array_column($repository->search(IdentificacionSearch::fromInput($input))['rows'], 'number');

        // El número busca solo ese ingreso; el recaudo, de cualquier fecha.
        $this->assertSame(['2'], $find(['numero' => '2', 'estado' => 'S', 'texto' => 'nada', 'fecha_inicial' => '2030-01-01']));
        $this->assertSame(['4', '3'], $find(['recaudo' => '6', 'fecha_final' => '2026-01-01']));
        $this->assertSame(['3'], $find(['valor' => '1,500.50']));
        $this->assertSame([], $find(['valor' => '1,500.50', 'fecha_final' => '2026-03-31']));
        $this->assertSame(['3'], $find(['cuenta' => '777', 'estado' => 'R']));
        $this->assertSame([['code' => '123-45', 'name' => 'BANCO AGRARIO'], ['code' => '777', 'name' => '']], $repository->accounts());
    }

    public function test_the_totals_by_status_use_the_other_filters_but_not_the_status(): void
    {
        $con = $this->identifications();
        $con->query("UPDATE tesoidentificar SET estado = 'P' WHERE id = 4");

        $this->assertSame(
            ['S' => ['count' => 2, 'amount' => 75.0], 'N' => ['count' => 1, 'amount' => 10.0], 'R' => ['count' => 1, 'amount' => 1500.5]],
            (new IdentificacionRepository($con))->statusTotals(new IdentificacionSearch(status: 'N')),
        );
    }

    public function test_an_identification_affected_in_the_budget_counts_as_active(): void
    {
        $con = $this->identifications();
        $con->query("UPDATE tesoidentificar SET estado = 'P' WHERE id = 4");

        $found = (new IdentificacionRepository($con))->search(new IdentificacionSearch(status: 'S'));

        $this->assertSame([['4', '1'], 75.0], [array_column($found['rows'], 'number'), $found['amount']]);
    }

    public function test_it_pages_the_results(): void
    {
        $con = $this->database();
        for ($id = 1; $id <= 27; $id++) {
            $this->savedIdentification($con, $id, 4);
        }
        $repository = new IdentificacionRepository($con);

        $page = $repository->search(new IdentificacionSearch(page: 2));

        $this->assertSame([27, ['2', '1']], [$page['total'], array_column($page['rows'], 'number')]);
        $this->assertCount(27, $repository->search(new IdentificacionSearch(perPage: null))['rows']);
    }

    public function test_it_brings_the_lines_of_the_voucher(): void
    {
        $con = $this->identifications();
        foreach ([['111005', '0', '70'], ['999', '70', '0']] as [$account, $debit, $credit]) {
            $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
                VALUES ('35 1', '{$account}', '900', '01', 'Ingreso', '', {$debit}, {$credit}, '1', '2026', 35, 1, 0, 0, '')");
        }

        $detail = (new IdentificacionRepository($con))->find('1');

        $this->assertSame([
            ['account' => '111005', 'name' => 'CUENTA CORRIENTE AGRARIO', 'detail' => 'Ingreso', 'debit' => 0.0, 'credit' => 70.0],
            ['account' => '999', 'name' => 'Cuenta no creada', 'detail' => 'Ingreso', 'debit' => 70.0, 'credit' => 0.0],
        ], $detail?->accountingEntries);
        $this->assertSame([70.0, 70.0], [$detail->debitTotal(), $detail->creditTotal()]);
    }

    public function test_the_neighbors_skip_the_other_movements(): void
    {
        $con = $this->identifications();
        $this->savedIdentification($con, 9, 4, '2026-04-02', 'R', movement: '401');
        $repository = new IdentificacionRepository($con);

        $this->assertSame(['previous' => '1', 'next' => '3'], $repository->neighbors('2'));
        $this->assertSame(['previous' => null, 'next' => '2'], $repository->neighbors('1'));
        $this->assertSame(['previous' => '3', 'next' => null], $repository->neighbors('4'));
    }

    public function test_it_finds_an_identification_as_ver_showed_it(): void
    {
        $detail = (new IdentificacionRepository($this->identifications()))->find('3');

        $this->assertNotNull($detail);
        $this->assertSame(['3', '6', '2026-04-01', '2025', 'R', 'APORTES MARZO', '900', 'ANA PEREZ', '01', 'ADMINISTRACION'], [
            $detail->number, $detail->collection, $detail->date, $detail->fiscalYear, $detail->status, $detail->concept,
            $detail->thirdParty, $detail->thirdPartyName, $detail->costCenter, $detail->costCenterName,
        ]);
        $this->assertSame(['123-45', 'CUENTA CORRIENTE AGRARIO', '111005'], [$detail->bankAccountNumber, $detail->bankName, $detail->bankAccount]);
        $this->assertSame([['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000'], ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '500.5']], $detail->lines);
        $this->assertSame('Reversado', $detail->statusLabel());
        $this->assertSame('', $detail->voucherStatus);
    }

    public function test_ver_muestra_la_fecha_y_el_estado_del_recaudo_y_el_estado_del_comprobante(): void
    {
        $con = $this->identifications();
        $con->query("UPDATE tesosinidentificar SET fecha = '2026-03-05', estado = 'I' WHERE id_recaudo = 6 AND tipo_mov = '201'");
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, estado) VALUES (3, 35, '2026-04-01', '0'), (3, 27, '2026-04-01', '1')");
        $repository = new IdentificacionRepository($con);

        $detail = $repository->find('3');
        $this->assertSame(['2026-03-05', 'I', '0'], [$detail?->collectionDate, $detail?->collectionStatus, $detail?->voucherStatus]);

        $con->query('DELETE FROM tesosinidentificar WHERE id_recaudo = 6');
        $this->assertSame('', $repository->find('3')?->collectionDate);
    }

    public function test_the_lines_are_those_of_the_creation_movement(): void
    {
        $detail = (new IdentificacionRepository($this->identifications()))->find('3');

        $this->assertSame(['1000', '500.5'], array_column($detail?->lines ?? [], 'value'));
    }

    public function test_an_identification_that_does_not_exist_is_not_found(): void
    {
        $con = $this->identifications();
        $this->savedIdentification($con, 20, 4, '2026-04-02', 'R', movement: '401');
        $repository = new IdentificacionRepository($con);

        $this->assertNull($repository->find('99'));
        $this->assertNull($repository->find('20'));
    }

    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 4, '2026-02-10', concept: 'FEBRERO');
        $this->savedCollection($con, 5, '2026-03-10', 'N', 'ENERO PASADO', '800', ['10']);
        $this->savedCollection($con, 6, '2026-03-20', 'S', 'APORTES MARZO', '900', ['1000', '500.5']);
        $this->savedCollection($con, 7, '2026-03-31', 'I', 'APORTES MARZO', '900', ['70']);
        $this->savedCollection($con, 8, '2026-04-02', 'S', 'ABRIL', '900', ['80']);

        return $con;
    }

    private function identifications(): mysqli
    {
        $con = $this->database();
        $this->savedIdentification($con, 1, 4, '2026-03-05', 'S', 'IDENTIFICA MARZO', ['70']);
        $this->savedIdentification($con, 2, 5, '2026-03-20', 'N', 'ENERO PASADO', ['10'], thirdParty: '800');
        $this->savedIdentification($con, 3, 6, '2026-04-01', 'R', 'APORTES MARZO', ['1000', '500.5']);
        $this->savedIdentification($con, 3, 6, '2026-04-05', 'R', 'REVERSION', ['9999'], '401');
        $this->savedIdentification($con, 4, 6, '2026-04-10', 'S', 'OTRO', ['5']);
        $con->query("UPDATE tesoidentificar SET concepto = 'IDENTIFICA MARZO' WHERE id = 1");

        return $con;
    }
}
