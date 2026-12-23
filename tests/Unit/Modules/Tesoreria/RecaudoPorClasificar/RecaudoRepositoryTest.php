<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoRepository;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads what teso-buscasinidentificar.php and
 * teso-editasinidentificar.php read, quirks included.
 */
final class RecaudoRepositoryTest extends TestCase
{
    use CollectionTables;

    public function test_the_search_by_dates_lists_the_collections_newest_first(): void
    {
        $found = $this->repositoryOver($this->database())->search(new RecaudoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'));

        $this->assertSame(['7', '6', '5'], array_column($found['rows'], 'number'));
        $this->assertSame([
            'number' => '6', 'date' => '2026-03-20', 'concept' => 'APORTES MARZO', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ',
            'bank_account_number' => '123-45', 'identification' => '', 'value' => 1500.5, 'status' => 'S', 'status_label' => 'Pendiente de identificar',
        ], $found['rows'][1]);
        // El anulado no suma.
        $this->assertSame([3, 1570.5], [$found['total'], $found['amount']]);
    }

    public function test_the_dates_include_both_ends_and_each_works_alone(): void
    {
        $con = $this->database();

        $this->assertSame(['6', '5'], $this->numbers($con, new RecaudoSearch(dateFrom: '2026-03-10', dateTo: '2026-03-20')));
        $this->assertSame(['8', '7'], $this->numbers($con, new RecaudoSearch(dateFrom: '2026-03-31')));
        $this->assertSame(['5', '4'], $this->numbers($con, new RecaudoSearch(dateTo: '2026-03-10')));
        $this->assertSame(['8', '7', '6', '5', '4'], $this->numbers($con, new RecaudoSearch()));
    }

    public function test_only_the_creation_movement_is_listed(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 5, '2026-03-10', 'R', movement: '401');

        $this->assertSame(['7', '6', '5'], $this->numbers($con, new RecaudoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31')));
    }

    public function test_the_exact_number_ignores_the_other_filters(): void
    {
        $con = $this->database();

        $this->assertSame(['6'], $this->numbers($con, new RecaudoSearch(text: 'nada', dateFrom: '2026-12-01', status: 'N', number: 6, value: '1')));
        $this->assertSame([], $this->numbers($con, new RecaudoSearch(number: 66)));
    }

    public function test_the_text_finds_the_concept_the_taxpayer_or_a_number_in_every_date(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 31, 7);

        $this->assertSame(['7', '6'], $this->numbers($con, new RecaudoSearch(text: 'marzo', dateFrom: '2026-12-01')));
        $this->assertSame(['5'], $this->numbers($con, new RecaudoSearch(text: 'agrario')));
        $this->assertSame(['8', '7', '6', '4'], $this->numbers($con, new RecaudoSearch(text: 'ana perez')));
        $this->assertSame(['7'], $this->numbers($con, new RecaudoSearch(text: '31')));
        $this->assertSame(['8'], $this->numbers($con, new RecaudoSearch(text: '8', status: 'S', value: '80')));
        // Un comodín o una comilla son texto.
        $this->assertSame([], $this->numbers($con, new RecaudoSearch(text: '%')));
        $this->assertSame([], $this->numbers($con, new RecaudoSearch(text: "x' OR '1'='1")));
    }

    public function test_the_value_and_the_bank_account_add_to_the_rest(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET ncuentaban = '777-1' WHERE id_recaudo = 8");

        $this->assertSame(['6'], $this->numbers($con, new RecaudoSearch(value: '1500.50')));
        $this->assertSame([], $this->numbers($con, new RecaudoSearch(dateFrom: '2026-04-01', value: '1500.50')));
        $this->assertSame(['8'], $this->numbers($con, new RecaudoSearch(account: '777-1')));
        $this->assertSame([['code' => '123-45', 'name' => 'BANCO AGRARIO'], ['code' => '777-1', 'name' => '']], $this->repositoryOver($con)->accounts());
    }

    public function test_the_number_of_the_identification_finds_its_collection_in_every_date(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 3, 6, status: 'N');
        $this->savedIdentification($con, 4, 7);

        $this->assertSame(['7'], $this->numbers($con, new RecaudoSearch(dateFrom: '2026-12-01', identification: 4)));
        $this->assertSame(['6'], $this->numbers($con, new RecaudoSearch(identification: 3)));
        $this->assertSame([], $this->numbers($con, new RecaudoSearch(identification: 7)));
        $rows = $this->repositoryOver($con)->search(new RecaudoSearch())['rows'];
        // Una identificación anulada no se muestra en uno que sigue pendiente.
        $this->assertSame(['7' => '4', '6' => ''], array_intersect_key(array_column($rows, 'identification', 'number'), ['7' => 1, '6' => 1]));
    }

    public function test_an_active_collection_with_an_active_identification_counts_as_identified(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 4, 6);
        $repository = $this->repositoryOver($con);

        $this->assertSame(['7', '6'], $this->numbers($con, new RecaudoSearch(status: 'I')));
        $this->assertSame(['8', '4'], $this->numbers($con, new RecaudoSearch(status: 'S')));
        $detail = $repository->find('6');
        $this->assertSame(['S', 'I', false], [$detail?->status, $detail?->shownStatus(), $detail?->canChange()]);

        $con->query("UPDATE tesoidentificar SET estado = 'N'");
        $this->assertTrue($repository->find('6')?->canChange());
    }

    public function test_the_status_totals_ignore_the_status_chosen(): void
    {
        $totals = $this->repositoryOver($this->database())->statusTotals(new RecaudoSearch(status: 'N'));

        $this->assertSame([
            'S' => ['count' => 3, 'amount' => 2580.5],
            'I' => ['count' => 1, 'amount' => 70.0],
            'N' => ['count' => 1, 'amount' => 10.0],
            'R' => ['count' => 0, 'amount' => 0.0],
        ], $totals);
    }

    public function test_it_pages_the_rows_and_counts_them_all(): void
    {
        $found = $this->repositoryOver($this->database())->search(new RecaudoSearch(page: 2, perPage: 2));

        $this->assertSame([['6', '5'], 5], [array_column($found['rows'], 'number'), $found['total']]);
    }

    public function test_the_latest_is_the_largest_number(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 20, movement: '401');

        $this->assertSame(8, $this->repositoryOver($con)->latest());
    }

    public function test_it_reads_the_voucher_of_the_collection(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO comprobante_det (id_comp, tipo_comp, numerotipo, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('27 6', 27, 6, '111005', '900', '01', 'X', '', 1500.5, 0, '1', '2026'), ('27 6', 27, 6, '240', '900', '01', 'X', '', 0, 1500.5, '1', '2026')");

        $document = $this->repositoryOver($con)->find('6')?->toArray() ?? [];

        $this->assertSame([['111005', 'CUENTA CORRIENTE AGRARIO'], ['240', 'Cuenta no creada']], array_map(static fn (array $line): array => [$line['account'], $line['name']], $document['accounting_entries']));
        $this->assertSame([1500.5, 1500.5], [$document['debit_total'], $document['credit_total']]);
    }

    public function test_the_neighbors_skip_the_other_movements(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 5, '2026-03-10', 'R', movement: '401');
        $repository = $this->repositoryOver($con);

        $this->assertSame(['previous' => '4', 'next' => '6'], $repository->neighbors('5'));
        $this->assertSame(['previous' => null, 'next' => '5'], $repository->neighbors('4'));
        $this->assertSame(['previous' => '7', 'next' => null], $repository->neighbors('8'));
    }

    public function test_it_finds_a_collection_as_ver_showed_it(): void
    {
        $detail = $this->repositoryOver($this->database())->find('6');

        $this->assertNotNull($detail);
        $this->assertSame(['6', '2026-03-20', '2025', 'S', 'APORTES MARZO', '900', 'ANA PEREZ', '01', 'ADMINISTRACION'], [$detail->number, $detail->date, $detail->fiscalYear, $detail->status, $detail->concept, $detail->thirdParty, $detail->thirdPartyName, $detail->costCenter, $detail->costCenterName]);
        $this->assertSame(['123-45', 'CUENTA CORRIENTE AGRARIO', '111005'], [$detail->bankAccountNumber, $detail->bankName, $detail->bankAccount]);
        $this->assertSame([['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000'], ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '500.5']], $detail->lines);
        $this->assertSame(['pending', ''], [$detail->manualMode, $detail->manualVoucher]);
    }

    public function test_the_lines_are_those_of_the_creation_movement(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 6, '2026-03-20', 'R', values: ['9999'], movement: '401');

        $detail = $this->repositoryOver($con)->find('6');

        $this->assertSame(['1000', '500.5'], array_column($detail?->lines ?? [], 'value'));
    }

    public function test_the_manual_identification_is_read_from_the_voucher_table(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET estado = 'I' WHERE id_recaudo = 5");
        $con->query("UPDATE tesosinidentificar SET estado = 'I' WHERE id_recaudo = 6");
        $con->query("INSERT INTO tesoidentidicadoscont (id_identificado, comprobante) VALUES (6, 12)");
        $repository = $this->repositoryOver($con);

        $this->assertSame(['open', '12'], [$repository->find('6')?->manualMode, $repository->find('6')?->manualVoucher]);
        $this->assertSame(['locked', 'Con comprobante'], [$repository->find('5')?->manualMode, $repository->find('5')?->manualVoucher]);
        $this->assertSame('pending', $repository->find('8')?->manualMode);
    }

    public function test_it_links_the_identification_of_the_collection_preferring_the_active_one(): void
    {
        $con = $this->database();
        $repository = $this->repositoryOver($con);
        $this->assertNull($repository->find('6')?->identification);

        $this->savedIdentification($con, 3, 6, status: 'N');
        $this->savedIdentification($con, 4, 6, status: 'S');
        $this->savedIdentification($con, 5, 6, status: 'N');
        $this->savedIdentification($con, 6, 6, status: 'R', movement: '401');

        $this->assertSame('4', $repository->find('6')?->identification);
        $this->assertSame('4', $repository->find('6')?->toArray()['identification']);
        $this->assertNull($repository->find('5')?->identification);

        $con->query("UPDATE tesoidentificar SET estado = 'N' WHERE id = 4");
        $this->assertSame('5', $repository->find('6')?->identification, 'without an active one, the latest');
    }

    public function test_a_collection_that_does_not_exist_is_not_found(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 20, '2026-03-10', 'R', movement: '401');
        $repository = $this->repositoryOver($con);

        $this->assertNull($repository->find('99'));
        $this->assertNull($repository->find('20'));
    }

    /**
     * @return list<string>
     */
    private function numbers(mysqli $con, RecaudoSearch $search): array
    {
        return array_column($this->repositoryOver($con)->search($search)['rows'], 'number');
    }

    private function repositoryOver(mysqli $con): RecaudoRepository
    {
        return new RecaudoRepository($this->throwawayConnection(), new LegacyNames($con), new RecaudoCatalog($con));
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
}
