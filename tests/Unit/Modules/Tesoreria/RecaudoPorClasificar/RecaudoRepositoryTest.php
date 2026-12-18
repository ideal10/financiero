<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoRepository;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoSearch;
use DateTimeImmutable;
use DateTimeZone;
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
        $repository = $this->repositoryOver($this->database());

        $found = $repository->search(new RecaudoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'));

        $this->assertSame(['7', '6', '5'], array_column($found, 'number'));
        $this->assertSame([
            'number' => '6', 'date' => '2026-03-20', 'concept' => 'APORTES MARZO', 'third_party' => '900',
            'third_party_name' => 'ANA PEREZ', 'value' => 1500.5, 'status' => 'S',
        ], $found[1]);
    }

    public function test_the_dates_include_both_ends(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['6', '5'], array_column($repository->search(new RecaudoSearch(dateFrom: '2026-03-10', dateTo: '2026-03-20')), 'number'));
    }

    public function test_only_the_creation_movement_is_listed(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 5, '2026-03-10', 'R', movement: '401');
        $repository = $this->repositoryOver($con);

        $this->assertSame(['7', '6', '5'], array_column($repository->search(new RecaudoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31')), 'number'));
    }

    public function test_the_end_date_is_today_when_it_is_blank(): void
    {
        $con = $this->database();
        $today = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
        $tomorrow = (new DateTimeImmutable('tomorrow', new DateTimeZone('America/Bogota')))->format('Y-m-d');
        $this->savedCollection($con, 20, $today);
        $this->savedCollection($con, 21, $tomorrow);
        $repository = $this->repositoryOver($con);

        $this->assertSame(['20', '8', '7', '6', '5'], array_column($repository->search(new RecaudoSearch(dateFrom: '2026-03-01')), 'number'));
    }

    public function test_an_end_date_alone_lists_every_collection(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['8', '7', '6', '5', '4'], array_column($repository->search(new RecaudoSearch(dateTo: '2026-03-01')), 'number'));
    }

    public function test_without_a_filter_nothing_is_listed(): void
    {
        $this->assertSame([], $this->repositoryOver($this->database())->search(new RecaudoSearch()));
    }

    public function test_the_number_and_the_concept_are_patterns_without_wildcards_added(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['6'], array_column($repository->search(new RecaudoSearch(number: '6')), 'number'));
        $this->assertSame(['8', '7', '6', '5', '4'], array_column($repository->search(new RecaudoSearch(number: '%')), 'number'));
        $this->assertSame(['8', '7', '6', '5', '4'], array_column($repository->search(new RecaudoSearch(number: '_')), 'number'));
        $this->assertSame([], $repository->search(new RecaudoSearch(number: '66')));
        $this->assertSame(['7', '6'], array_column($repository->search(new RecaudoSearch(concept: 'aportes marzo')), 'number'));
        $this->assertSame([], $repository->search(new RecaudoSearch(concept: 'MARZO')));
        $this->assertSame(['7', '6'], array_column($repository->search(new RecaudoSearch(concept: '%MARZO')), 'number'));
    }

    public function test_the_filters_are_added_together(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['7'], array_column($repository->search(new RecaudoSearch(number: '7', concept: 'APORTES MARZO', dateFrom: '2026-03-01', dateTo: '2026-03-31')), 'number'));
        $this->assertSame([], $repository->search(new RecaudoSearch(number: '7', concept: 'OTRO')));
    }

    public function test_a_quote_in_the_search_is_just_text(): void
    {
        $this->assertSame([], $this->repositoryOver($this->database())->search(new RecaudoSearch(concept: "x' OR '1'='1")));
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
