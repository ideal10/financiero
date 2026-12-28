<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DeclaracionIca;

use App\Pdf\Issuer;
use Modules\Tesoreria\DeclaracionIca\ActividadesIca;
use Modules\Tesoreria\DeclaracionIca\ContribuyentesIca;
use Modules\Tesoreria\DeclaracionIca\DeclaracionIcaRepository;
use Modules\Tesoreria\DeclaracionIca\DeclaracionIcaSearch;
use Modules\Tesoreria\DeclaracionIca\DeclaracionIcaSpreadsheet;
use PHPUnit\Framework\TestCase;

final class DeclaracionIcaRepositoryTest extends TestCase
{
    use DeclaracionIcaTables;

    private DeclaracionIcaRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new DeclaracionIcaRepository($this->icaDatabase());
    }

    public function test_it_searches_by_each_filter(): void
    {
        $numbers = fn (array $input): array => array_column($this->repository->search(DeclaracionIcaSearch::fromInput($input))['rows'], 'number');

        $this->assertSame([7, 6, 5, 4, 3, 2, 1], $numbers([]), 'la fila 401 de la reversión no repite la 7');
        $this->assertSame([7, 6, 4, 3, 2, 1], $numbers(['fecha_inicial' => '2026-01-01']));
        $this->assertSame([5], $numbers(['fecha_final' => '2025-12-31']));
        $this->assertSame([5], $numbers(['numero' => '5', 'fecha_inicial' => '2026-01-01', 'estado' => 'pagada']), 'el número ignora lo demás');
        $this->assertSame([2], $numbers(['recibo' => '21', 'fecha_inicial' => '2026-12-01']), 'el recibo se busca en todas las fechas');
        $this->assertSame([], $numbers(['recibo' => '50']), 'ese recibo es de otro recaudo');
        $this->assertSame([7, 3, 2], $numbers(['texto' => 'ana díaz', 'fecha_inicial' => '2026-12-01']));
        $this->assertSame([5], $numbers(['texto' => '902']));
        $this->assertSame([1], $numbers(['valor' => '1,000.00']));
        $this->assertSame([5, 4], $numbers(['anio' => '2024']));
        $this->assertSame([1], $numbers(['actividad' => '0111']));
        $this->assertSame([], $numbers(['texto' => "' OR 1=1 -- "]));
        $this->assertSame([], $numbers(['actividad' => "' OR 1=1 -- "]));
        $this->assertSame([2, 1], $numbers(['por_pagina' => '5', 'pagina' => '2']));
        $this->assertSame([5, 1], [$this->repository->neighbors(6)['previous'], $this->repository->neighbors(2)['previous']]);
        $this->assertSame(['previous' => 6, 'next' => null], $this->repository->neighbors(7));
    }

    public function test_the_status_looks_at_the_receipts(): void
    {
        $status = array_column($this->repository->search(new DeclaracionIcaSearch(perPage: null))['rows'], 'status', 'number');

        $this->assertEquals([1 => 'pagada', 2 => 'pendiente', 3 => 'pagada', 4 => 'anulada', 5 => 'sin_valor', 6 => 'pendiente', 7 => 'anulada'], $status);
        $totals = $this->repository->statusTotals(new DeclaracionIcaSearch(status: 'pagada'));
        $this->assertSame(['pendiente' => 2, 'pagada' => 2, 'sin_valor' => 1, 'anulada' => 2], array_column(array_map(static fn (string $key, array $total): array => [$key, $total['count']], array_keys($totals), $totals), 1, 0));
        $this->assertSame(1050.0, $totals['pagada']['amount']);
    }

    public function test_the_whole_declaration(): void
    {
        $declaration = $this->repository->find(1);

        $this->assertSame(['2025', 'pagada', 'TIENDA <b>UNO</b>', 1000.0, 1000.0, 0.0, []], [$declaration['tax_year'], $declaration['status'], $declaration['third_party_name'], $declaration['value'], $declaration['received'], $declaration['balance'], $declaration['notices']]);
        $this->assertSame(['type' => 'Nit', 'address' => 'CARRERA 9', 'phone' => '310', 'email' => 'uno@x.co', 'establishment' => 'LA TIENDA'], $declaration['contact']);
        $this->assertSame([['0111', 'Cultivo de cereales'], ['4711', 'Comercio al por menor']], array_map(static fn (array $activity): array => [$activity['code'], $activity['name']], $declaration['activities']));
        $lines = array_column($declaration['settlement'], 'value', 'line');
        $this->assertSame([1200.0, 60.0, 50.0, 90.0, 1000.0], [$lines[25], $lines[27], $lines[32], $lines[36], $lines[40]]);
        $this->assertSame([100000.0, 90000.0], [$declaration['base'][0]['value'], array_column($declaration['base'], 'value', 'line')[16]]);
        $this->assertSame([[10, true]], array_map(static fn (array $receipt): array => [$receipt['number'], $receipt['is_active']], $declaration['receipts']));
        $this->assertNull($this->repository->find(99));
    }

    public function test_what_does_not_match_is_warned(): void
    {
        $this->assertStringContainsString('No la cobre otra vez', $this->repository->find(3)['notices'][0]);
        $this->assertStringContainsString('recibo de caja 40', $this->repository->find(4)['notices'][0]);
        $this->assertSame([], $this->repository->find(2)['notices']);
        $this->assertSame([100.0, [true, true, false]], [$this->repository->find(2)['balance'], array_column($this->repository->find(2)['receipts'], 'is_active')]);
        $this->assertSame([[], [], []], [$this->repository->find(6)['settlement'], $this->repository->find(6)['activities'], $this->repository->find(6)['base']]);
    }

    public function test_the_catalogs(): void
    {
        $db = $this->throwawayConnection();

        $this->assertSame(['0111' => '0111 - Cultivo de cereales', 4711 => '4711 - Comercio al por menor'], (new ActividadesIca($db))->used());
        $this->assertSame(['2025', '2024'], $this->repository->taxYears());
        $this->assertSame([], (new ContribuyentesIca($db))->of(['0', '902']), 'los establecimientos sin documento no son de nadie');
    }

    public function test_the_excel_does_not_add_the_annulled_ones(): void
    {
        $search = new DeclaracionIcaSearch(perPage: null, taxYear: '2025');
        $sheet = DeclaracionIcaSpreadsheet::build(new Issuer('Municipio', '1'), $search, $this->repository->search($search)['rows'], '')->getActiveSheet();
        $cells = array_merge(...$sheet->toArray(null, false, false));

        $this->assertContains('TOTAL SIN ANULADAS: 3', $cells);
        $this->assertContains(1350.0, array_filter($cells, is_float(...)));
        $this->assertStringContainsString('Año gravable: 2025', $search->label());
    }
}
