<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\RubroInversionQuery;
use Modules\Presupuesto\SolicitudCdp\SaldoSolicitudQuery;
use PHPUnit\Framework\TestCase;

final class RubroInversionQueryTest extends TestCase
{
    use SolicitudCdpDatabase;

    protected function setUp(): void
    {
        $this->solicitudDatabase();
    }

    public function test_it_lists_each_budget_line_of_the_projects_with_its_names_and_the_balance_the_request_validates(): void
    {
        $this->seedRequest();
        $this->seedRequestLine(['valor' => 250]);

        $search = $this->query()->search('2026');

        $this->assertSame(1, $search['total']);
        $line = $search['rows'][0];
        $this->assertSame([345, self::PROJECT, '33', 'CULTURA', '3301', 'Promoción y acceso', '3301053', 'Servicio de promoción', 'Eventos realizados', 'Libre destinación', 750.0], [
            $line['projectId'], $line['project'], $line['sector'], $line['sectorName'], $line['program'], $line['programName'],
            $line['product'], $line['productName'], $line['indicatorName'], $line['sourceName'], $line['balance'],
        ]);
    }

    public function test_a_line_found_in_the_modifications_is_listed_with_a_goal_of_zero_read_as_none(): void
    {
        $this->seedModification('ccpet_traslados', ['bpim' => self::PROJECT, 'programatico' => '330105301', 'fuente' => self::SOURCE, 'meta' => '0', 'valor' => 40]);

        $rows = $this->query()->search('2026')['rows'];

        $this->assertSame([[self::PROGRAM, ''], ['330105301', '']], $this->pairs($rows));
    }

    public function test_the_keyword_matches_the_start_of_the_project_or_source_and_the_filters_the_indicator(): void
    {
        $this->assertSame(1, $this->query()->search('2026', '2025')['total']);
        $this->assertSame(1, $this->query()->search('2026', 'Promo')['total']);
        $this->assertSame(0, $this->query()->search('2026', 'cultural')['total']);
        $this->assertSame(1, $this->query()->search('2026', '', '33', '3301', '3301053')['total']);
        $this->assertSame(0, $this->query()->search('2026', '', '34')['total']);
        $this->assertSame(0, $this->query()->search('2025')['total']);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{string, string}>
     */
    private function pairs(array $rows): array
    {
        $pairs = array_map(fn (array $row): array => [$row['indicator'], $row['goal']], $rows);
        sort($pairs);

        return $pairs;
    }

    private function query(): RubroInversionQuery
    {
        return new RubroInversionQuery($this->db, new SaldoSolicitudQuery($this->db));
    }
}
