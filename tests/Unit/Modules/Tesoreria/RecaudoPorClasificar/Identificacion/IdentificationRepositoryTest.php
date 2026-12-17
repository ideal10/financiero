<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificationRepository;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificationSearch;
use DateTimeImmutable;
use DateTimeZone;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\CollectionTables;

/**
 * The repository reads what teso-sinidentificar-ventana.php, teso-identificar.php,
 * teso-buscaidentificar.php and teso-editaidentificar.php read, quirks included.
 */
final class IdentificationRepositoryTest extends TestCase
{
    use CollectionTables;

    public function test_the_pending_collections_are_the_active_ones_newest_first(): void
    {
        $found = (new IdentificationRepository($this->database()))->pending();

        $this->assertSame(['8', '6', '4'], array_column($found, 'number'));
        $this->assertSame(
            ['number' => '6', 'date' => '2026-03-20', 'fiscal_year' => '2025', 'concept' => 'APORTES MARZO', 'value' => 1500.5],
            $found[1],
        );
    }

    public function test_the_pending_collections_include_any_movement(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 9, '2026-04-10', 'S', 'REVERSION', values: ['5'], movement: '401');

        $this->assertSame(['9', '8', '6', '4'], array_column((new IdentificationRepository($con))->pending(), 'number'));
    }

    public function test_the_pending_search_looks_in_the_number_and_the_concept_together(): void
    {
        $repository = new IdentificationRepository($this->database());

        $this->assertSame(['6'], array_column($repository->pending('MARZO'), 'number'));
        $this->assertSame(['6'], array_column($repository->pending('marzo'), 'number'));
        // Joined by a space, as CONCAT_WS(' ', id_recaudo, concepto).
        $this->assertSame(['6'], array_column($repository->pending('6 APORTES'), 'number'));
        $this->assertSame([], $repository->pending('6APORTES'));
        $this->assertSame(['8', '6', '4'], array_column($repository->pending('_'), 'number'));
        $this->assertSame(['8', '6', '4'], array_column($repository->pending('%'), 'number'));
        $this->assertSame([], $repository->pending("x' OR '1'='1"));
    }

    public function test_it_loads_the_picked_collection_with_its_bank_and_lines(): void
    {
        $collection = (new IdentificationRepository($this->database()))->collection('6');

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
        $data = (new IdentificationRepository($this->database()))->collection('6')?->toArray();

        $this->assertSame(['6', '111005', '123-45', true, 1500.5], [$data['number'], $data['bank_account'], $data['bank_account_number'], $data['has_bank'], $data['total']]);
        $this->assertSame([['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000'], ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '500.5']], $data['lines']);
    }

    public function test_the_next_number_is_the_largest_plus_one(): void
    {
        $con = $this->identifications();

        $this->assertSame(5, (new IdentificationRepository($con))->nextNumber());
        $con->query('DELETE FROM tesoidentificar');
        $this->assertSame(1, (new IdentificationRepository($con))->nextNumber());
    }

    public function test_a_collection_that_does_not_exist_is_not_loaded(): void
    {
        $this->assertNull((new IdentificationRepository($this->database()))->collection('99'));
    }

    public function test_the_lines_are_every_row_whatever_the_movement_and_the_taxpayer_is_the_last_rows(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 6, '2026-03-20', 'R', 'REVERSION', '800', ['9999'], '401');

        $collection = (new IdentificationRepository($con))->collection('6');

        $this->assertSame(['1000', '500.5', '9999'], array_column(array_map(fn ($line): array => (array) $line, $collection?->lines ?? []), 'value'));
        $this->assertSame(['800', 'BANCO AGRARIO'], [$collection?->thirdParty, $collection?->thirdPartyName]);
    }

    public function test_the_voucher_account_is_found_even_when_the_bank_account_is_inactive_but_the_bank_is_not_shown(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesobancosctas SET estado = 'N'");

        $collection = (new IdentificationRepository($con))->collection('6');

        $this->assertSame(['111005', '', '', '', false], [$collection?->bankAccount, $collection?->bankAccountNumber, $collection?->bankHolder, $collection?->bankHolderName, $collection?->hasBank()]);
    }

    public function test_a_collection_whose_account_number_matches_no_bank_account_keeps_that_number_as_its_account(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET ncuentaban = '999' WHERE id_recaudo = 6");

        $collection = (new IdentificationRepository($con))->collection('6');

        $this->assertSame(['999', false], [$collection?->bankAccount, $collection?->hasBank()]);
    }

    public function test_of_several_bank_accounts_with_the_number_the_last_account_wins(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesobancosctas VALUES ('111010', '800', '123-45', 'Ahorros', 'S', '')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111010', 'CUENTA AHORROS AGRARIO', 'Auxiliar')");

        $collection = (new IdentificationRepository($con))->collection('6');

        $this->assertSame(['111010', 'CUENTA AHORROS AGRARIO', 'Ahorros'], [$collection?->bankAccount, $collection?->bankName, $collection?->bankType]);
    }

    public function test_a_bank_account_without_a_name_in_the_chart_is_still_a_bank(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM cuentasnicsp');

        $collection = (new IdentificationRepository($con))->collection('6');

        $this->assertSame(['111005', '', true], [$collection?->bankAccount, $collection?->bankName, $collection?->hasBank()]);
    }

    public function test_the_search_by_dates_lists_the_identifications_newest_first(): void
    {
        $found = (new IdentificationRepository($this->identifications()))->search(new IdentificationSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'));

        $this->assertSame(['2', '1'], array_column($found, 'number'));
        $this->assertSame([
            'number' => '2', 'collection' => '5', 'date' => '2026-03-20', 'concept' => 'ENERO PASADO', 'third_party' => '800',
            'third_party_name' => 'BANCO AGRARIO', 'value' => 10.0, 'status' => 'N',
        ], $found[0]);
    }

    public function test_the_dates_include_both_ends(): void
    {
        $repository = new IdentificationRepository($this->identifications());

        $this->assertSame(['2', '1'], array_column($repository->search(new IdentificationSearch(dateFrom: '2026-03-05', dateTo: '2026-03-20')), 'number'));
    }

    public function test_every_status_and_movement_is_listed_and_a_number_saved_twice_once(): void
    {
        $found = (new IdentificationRepository($this->identifications()))->search(new IdentificationSearch(number: '%'));

        $this->assertSame(['4', '3', '2', '1'], array_column($found, 'number'));
        // Number 3 was reversed: its creation and reversal rows are one entry, the first.
        $this->assertSame(['S', 'N', 'R', 'S'], array_reverse(array_column($found, 'status')));
        $this->assertSame([1500.5], [$found[1]['value']]);
    }

    public function test_the_end_date_is_today_when_it_is_blank(): void
    {
        $con = $this->identifications();
        $today = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
        $tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone('America/Bogota')))->format('Y-m-d');
        $this->savedIdentification($con, 20, 4, $today);
        $this->savedIdentification($con, 21, 4, $tomorrow);

        $this->assertSame(['20', '4', '3', '2', '1'], array_column((new IdentificationRepository($con))->search(new IdentificationSearch(dateFrom: '2026-03-01')), 'number'));
    }

    public function test_an_end_date_alone_lists_every_identification(): void
    {
        $this->assertSame(['4', '3', '2', '1'], array_column((new IdentificationRepository($this->identifications()))->search(new IdentificationSearch(dateTo: '2026-03-01')), 'number'));
    }

    public function test_without_a_filter_nothing_is_listed(): void
    {
        $this->assertSame([], (new IdentificationRepository($this->identifications()))->search(new IdentificationSearch()));
    }

    public function test_the_number_and_the_concept_are_patterns_without_wildcards_added(): void
    {
        $repository = new IdentificationRepository($this->identifications());

        $this->assertSame(['2'], array_column($repository->search(new IdentificationSearch(number: '2')), 'number'));
        $this->assertSame([], $repository->search(new IdentificationSearch(number: '22')));
        $this->assertSame(['4', '3', '2', '1'], array_column($repository->search(new IdentificationSearch(number: '_')), 'number'));
        $this->assertSame(['1'], array_column($repository->search(new IdentificationSearch(concept: 'identifica marzo')), 'number'));
        $this->assertSame([], $repository->search(new IdentificationSearch(concept: 'MARZO')));
        $this->assertSame(['3', '1'], array_column($repository->search(new IdentificationSearch(concept: '%MARZ%')), 'number'));
    }

    public function test_the_filters_are_added_together(): void
    {
        $repository = new IdentificationRepository($this->identifications());

        $this->assertSame(['1'], array_column($repository->search(new IdentificationSearch(number: '1', concept: 'IDENTIFICA MARZO', dateFrom: '2026-03-01', dateTo: '2026-03-31')), 'number'));
        $this->assertSame([], $repository->search(new IdentificationSearch(number: '1', concept: 'OTRO')));
    }

    public function test_a_quote_in_the_search_is_just_text(): void
    {
        $this->assertSame([], (new IdentificationRepository($this->identifications()))->search(new IdentificationSearch(concept: "x' OR '1'='1")));
    }

    public function test_the_neighbors_skip_the_other_movements(): void
    {
        $con = $this->identifications();
        $this->savedIdentification($con, 9, 4, '2026-04-02', 'R', movement: '401');
        $repository = new IdentificationRepository($con);

        $this->assertSame(['previous' => '1', 'next' => '3'], $repository->neighbors('2'));
        $this->assertSame(['previous' => null, 'next' => '2'], $repository->neighbors('1'));
        $this->assertSame(['previous' => '3', 'next' => null], $repository->neighbors('4'));
    }

    public function test_it_finds_an_identification_as_ver_showed_it(): void
    {
        $detail = (new IdentificationRepository($this->identifications()))->find('3');

        $this->assertNotNull($detail);
        $this->assertSame(['3', '6', '2026-04-01', '2025', 'R', 'APORTES MARZO', '900', 'ANA PEREZ', '01', 'ADMINISTRACION'], [
            $detail->number, $detail->collection, $detail->date, $detail->fiscalYear, $detail->status, $detail->concept,
            $detail->thirdParty, $detail->thirdPartyName, $detail->costCenter, $detail->costCenterName,
        ]);
        $this->assertSame(['123-45', 'CUENTA CORRIENTE AGRARIO', '111005'], [$detail->bankAccountNumber, $detail->bankName, $detail->bankAccount]);
        $this->assertSame([['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '1000'], ['code' => '99', 'name' => 'INGRESOS POR CLASIFICAR', 'value' => '500.5']], $detail->lines);
        $this->assertSame('REVERSADO', $detail->statusLabel());
    }

    public function test_the_lines_are_those_of_the_creation_movement(): void
    {
        $detail = (new IdentificationRepository($this->identifications()))->find('3');

        $this->assertSame(['1000', '500.5'], array_column($detail?->lines ?? [], 'value'));
    }

    public function test_an_identification_that_does_not_exist_is_not_found(): void
    {
        $con = $this->identifications();
        $this->savedIdentification($con, 20, 4, '2026-04-02', 'R', movement: '401');
        $repository = new IdentificationRepository($con);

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
