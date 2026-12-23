<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\BienesServicios\LiquidacionRepository;
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads what the legacy Buscar and Ver screens showed, quirks
 * included; each quirk has its own test.
 */
final class LiquidacionRepositoryTest extends TestCase
{
    use SettlementTables;

    public function test_it_searches_the_period_newest_first(): void
    {
        $rows = $this->repository()->search(new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'))['rows'];

        $this->assertSame(['3', '2'], array_column($rows, 'number'));
        $this->assertSame(['ANA PEREZ', '2026-03-05', 'VENTA SOFTWARE'], [$rows[1]['third_party_name'], $rows[1]['date'], $rows[1]['concept']]);
    }

    public function test_each_settlement_found_carries_its_line_and_withholding_sums(): void
    {
        $rows = $this->repository()->search(new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'))['rows'];

        $this->assertSame([1500.0, 190.0, 1690.0, 20.0], [$rows[1]['value'], $rows[1]['vat'], $rows[1]['total'], $rows[1]['withholdings']]);
        $this->assertSame([10.0, 0.0, 10.0, 0.0], [$rows[0]['value'], $rows[0]['vat'], $rows[0]['total'], $rows[0]['withholdings']]);
    }

    public function test_lines_without_the_vat_column_are_read_with_no_vat(): void
    {
        $con = $this->settlementDatabase();
        $con->query('ALTER TABLE tesobienesservicios_det DROP COLUMN iva, DROP COLUMN cod_iva');
        $con->query("INSERT INTO tesobienesservicios VALUES (4, 4, '2026-03-05', '2026', '900', 800, 'VIEJA', 'S', '', '2')");
        $con->query("INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente) VALUES (4, '01', 800, 'S', '01', '')");
        $repository = $this->repository($con);

        $rows = $repository->search(new LiquidacionSearch('', '', '2026-03-01', '2026-03-31'))['rows'];

        $this->assertSame([800.0, 0.0, 800.0], [$rows[0]['value'], $rows[0]['vat'], $rows[0]['total']]);
        $this->assertSame(0.0, $repository->find('4')?->lines[0]['vat']);
    }

    /**
     * @param  array<string, string>  $input
     * @param  list<string>  $numbers
     */
    #[DataProvider('searches')]
    public function test_the_search_finds(array $input, array $numbers): void
    {
        $found = $this->repository()->search(LiquidacionSearch::fromInput($input));

        $this->assertSame([$numbers, count($numbers)], [array_column($found['rows'], 'number'), $found['total']]);
    }

    /**
     * @return array<string, array{array<string, string>, list<string>}>
     */
    public static function searches(): array
    {
        return [
            'todas' => [[], ['3', '2', '1']],
            'por número exacto, sin los demás filtros' => [['numero' => '1', 'texto' => 'nada', 'estado' => 'S', 'fecha_inicial' => '2030-01-01'], ['1']],
            'el texto contiene, de cualquier fecha' => [['texto' => 'venta', 'fecha_inicial' => '2030-01-01'], ['2']],
            'por nombre' => [['texto' => 'ana perez', 'estado' => 'P'], ['2']],
            'un % no es comodín' => [['texto' => '%'], []],
            'por recaudo exacto, de cualquier fecha' => [['recaudo' => '5', 'fecha_inicial' => '2030-01-01'], ['2']],
            'por total con IVA' => [['valor' => '1,690.00'], ['2']],
            'el valor sin IVA no es el total' => [['valor' => '1500'], []],
            'pendientes de recaudo' => [['estado' => 'S'], ['3']],
            'recaudadas' => [['estado' => 'P'], ['2']],
            'anuladas' => [['estado' => 'N'], ['1']],
        ];
    }

    public function test_the_totals_by_status_use_the_other_filters_but_not_the_status(): void
    {
        $totals = $this->repository()->statusTotals(LiquidacionSearch::fromInput(['estado' => 'N', 'fecha_inicial' => '2026-03-01']));

        $this->assertSame(['S' => ['count' => 1, 'amount' => 10.0], 'P' => ['count' => 1, 'amount' => 1690.0], 'N' => ['count' => 0, 'amount' => 0.0]], $totals);
    }

    public function test_the_search_goes_by_pages(): void
    {
        $found = $this->repository()->search(LiquidacionSearch::fromInput(['pagina' => '2', 'por_pagina' => '2']));

        $this->assertSame([['1'], 3], [array_column($found['rows'], 'number'), $found['total']]);
    }

    public function test_a_settlement_with_an_active_receipt_is_collected_and_cannot_be_annulled(): void
    {
        $rows = $this->repository()->search(new LiquidacionSearch())['rows'];

        $this->assertSame([
            ['3', '0', 'allowed', null, 'Pendiente de recaudo'], ['2', '5', 'collected', '5', 'Recaudada'], ['1', '6', 'annulled', null, 'Anulada'],
        ], array_map(fn (array $row): array => [$row['number'], $row['receipt'], $row['annulment'], $row['collection'], $row['status_label']], $rows));
    }

    public function test_the_active_receipt_counts_before_an_annulled_one(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (20, 3, 'N'), (21, 3, 'S')");

        $this->assertSame(['receipt' => '21', 'annulment' => 'collected'], $this->repository($con)->annulment('3'));
    }

    public function test_it_tells_one_settlements_receipt_and_whether_it_can_be_annulled(): void
    {
        $repository = $this->repository();

        $this->assertSame(['receipt' => '0', 'annulment' => 'allowed'], $repository->annulment('3'));
        $this->assertSame(['receipt' => '5', 'annulment' => 'collected'], $repository->annulment('2'));
        $this->assertSame(['receipt' => '6', 'annulment' => 'annulled'], $repository->annulment('1'));
        $this->assertNull($repository->annulment('99'));
    }

    public function test_it_shows_a_settlement_as_the_legacy_screen_did(): void
    {
        $settlement = $this->repository()->find('2');

        $this->assertNotNull($settlement);
        $this->assertSame(['2', '2026-03-05', '2026', 'VENTA SOFTWARE', '900', 'ANA PEREZ'], [$settlement->number, $settlement->date, $settlement->fiscalYear, $settlement->concept, $settlement->thirdParty, $settlement->thirdPartyName]);
        $this->assertSame(1190.0 + 500.0, $settlement->total());
    }

    public function test_every_line_takes_the_first_lines_income_name_and_the_previous_lines_cost_center_name(): void
    {
        $lines = $this->repository()->find('2')->lines;

        $this->assertSame(['01', '02'], array_column($lines, 'income_code'));
        $this->assertSame(['SOFTWARE', 'SOFTWARE'], array_column($lines, 'income_name'));
        $this->assertSame(['01 - SOFTWARE', '02 - CENTRAL'], array_column($lines, 'cost_center'));
        $this->assertSame([[1000.0, 190.0, 1190.0], [500.0, 0.0, 500.0]], array_map(fn (array $line): array => [$line['value'], $line['vat'], $line['total']], $lines));
    }

    public function test_causation_shows_whether_the_first_income_is_taxed(): void
    {
        $repository = $this->repository();

        $this->assertSame('Si', $repository->find('2')->toArray()['causation']);
        $this->assertSame('No', $repository->find('3')->toArray()['causation']);
    }

    public function test_the_withholding_names_are_looked_up_by_code_with_the_id(): void
    {
        $settlement = $this->repository()->find('2', [new RetencionLiquidacion('9', ' - ', '1', 0.0)]);

        $this->assertSame([
            ['id' => '06', 'name' => 'NAMED BY CODE 06', 'percentage' => '2.00', 'value' => 20.0],
            ['id' => '9', 'name' => ' - ', 'percentage' => '1', 'value' => 0.0],
        ], array_map(fn (RetencionLiquidacion $withholding): array => $withholding->toArray(), $settlement->withholdings));
    }

    public function test_it_tells_the_settlements_before_and_after_a_number(): void
    {
        $repository = $this->repository();

        $this->assertSame(['previous' => '1', 'next' => '3'], $repository->neighbors('2'));
        $this->assertSame(['previous' => null, 'next' => '2'], $repository->neighbors('1'));
        $this->assertSame(['previous' => '2', 'next' => null], $repository->neighbors('3'));
        $this->assertSame(['previous' => '3', 'next' => null], $repository->neighbors('99'));
    }

    public function test_a_missing_settlement_is_null(): void
    {
        $this->assertNull($this->repository()->find('99'));
    }

    private ?mysqli $seeded = null;

    private function database(): mysqli
    {
        if ($this->seeded !== null) {
            return $this->seeded;
        }
        $con = $this->settlementDatabase();
        foreach ([
            "INSERT INTO tesobienesservicios VALUES (1, 1, '2026-02-01', '2026', '900', 10, 'OTRA', 'N', '', '1'), (2, 2, '2026-03-05', '2026', '900', 1500, 'VENTA SOFTWARE', 'S', '', '1'), (3, 3, '2026-03-20', '2026', '800', 10, 'NUBE', 'S', '', '1')",
            "INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES (2, '01', 1000, 'S', '01', '1.2.1', 190, '01'), (2, '02', 500, 'S', '02', '1.2.1', 0, ''), (3, '03', 10, 'S', '01', '', 0, '')",
            "INSERT INTO tesobienesservicios_retenciones VALUES ('6', 2, 2, 20, 'S', '', '')",
            "INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (5, 2, 'S'), (6, 1, 'N')",
            "INSERT INTO tesoingresos_ventas VALUES ('01', 'SOFTWARE', 'S', 'S', '', 'normal', 'S', '01'), ('02', 'NUBE', 'S', 'S', '', 'normal', 'S', '01'), ('03', 'OTRO', 'S', 'S', '', 'normal', 'N', '-1')",
            "INSERT INTO centrocosto VALUES ('01', 'CENTRAL', 'S'), ('02', 'NORTE', 'S')",
            "INSERT INTO terceros (cedulanit, nombre1, apellido1) VALUES ('900', 'ANA', 'PEREZ')",
            "INSERT INTO tesoretenciones (id, codigo, nombre, estado, retencion) VALUES (6, '01', 'ESTAMPILLAS', 'S', '2'), (7, '06', 'NAMED BY CODE 06', 'S', '1')",
        ] as $sql) {
            $con->query($sql);
        }

        return $this->seeded = $con;
    }

    private function repository(?mysqli $con = null): LiquidacionRepository
    {
        $con ??= $this->database();

        return new LiquidacionRepository($this->throwawayConnection(), new LegacyNames($con));
    }
}
