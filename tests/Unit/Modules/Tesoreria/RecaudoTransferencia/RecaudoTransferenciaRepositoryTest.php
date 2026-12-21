<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoTransferencia;

use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaFilters;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSearch;
use PHPUnit\Framework\TestCase;

final class RecaudoTransferenciaRepositoryTest extends TestCase
{
    use TransferCollectionTables;

    public function test_the_search_lists_the_collections_of_the_range_newest_first_with_the_settlements_data(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');
        $this->insertCollection($con, 3, 11, '2026-03-07', 'N', medium: '2', account: '899');

        $result = $this->repository()->search($this->search(['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31']));

        $this->assertSame(3, $result['total']);
        $this->assertSame(
            [
                ['number' => 3, 'settlement' => 11, 'concept' => 'Recaudo SSF', 'date' => '07/03/2026', 'third_party' => '1007', 'third_party_name' => 'ANA PEREZ GOMEZ', 'value' => 500.0, 'status' => 'N', 'status_label' => 'Anulado', 'without_financing' => true],
                ['number' => 2, 'settlement' => 10, 'concept' => 'Aportes de marzo', 'date' => '06/03/2026', 'third_party' => '892', 'third_party_name' => 'DEPARTAMENTO DEL META', 'value' => 1000.5, 'status' => 'S', 'status_label' => 'Activo', 'without_financing' => false],
                ['number' => 1, 'settlement' => 13, 'concept' => 'Con recaudo activo', 'date' => '05/03/2026', 'third_party' => '892', 'third_party_name' => 'DEPARTAMENTO DEL META', 'value' => 200.0, 'status' => 'S', 'status_label' => 'Activo', 'without_financing' => false],
            ],
            array_map(fn ($row): array => $row->toArray(), $result['rows']),
        );
    }

    public function test_the_dates_of_the_range_are_included(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');

        $this->assertSame([2], $this->numbers(['fecha_inicial' => '2026-03-06', 'fecha_final' => '2026-03-06', 'codigo' => '2']));
        $this->assertSame([], $this->numbers(['fecha_inicial' => '2026-03-07', 'fecha_final' => '2026-03-31']));
    }

    /**
     * Legacy quirk: the search is `fecha BETWEEN from AND to` on the raw
     * values, so a date left blank is 0000-00-00: a missing start finds every
     * collection up to the end, a missing end finds nothing.
     */
    public function test_a_missing_start_date_lists_up_to_the_end_and_a_missing_end_date_lists_nothing(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');

        $this->assertSame([2, 1], $this->numbers(['fecha_final' => '2026-12-31']));
        $this->assertSame([], $this->numbers(['fecha_inicial' => '2026-01-01']));
        $this->assertSame([], $this->numbers([]));
    }

    public function test_the_text_is_matched_against_the_concept_and_the_collections_number(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 12, 10, '2026-03-06');
        $filters = $this->transferDates(['buscar' => 'recaudo activo']);

        $this->assertSame([1], $this->numbers($filters));
        // "1" is also in 12: the number is matched with LIKE %text%.
        $this->assertSame([12, 1], $this->numbers($this->transferDates(['buscar' => '1'])));
    }

    public function test_the_number_the_settlement_and_the_document_filter(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');
        $con->query("UPDATE tesorecaudotransferencialiquidar SET tercero = '892-1' WHERE id_recaudo = 10");

        $this->assertSame([2], $this->numbers($this->transferDates(['codigo' => '2'])));
        $this->assertSame([2], $this->numbers($this->transferDates(['liquidacion' => '10'])));
        // Legacy quirk: the document was interpolated as a number, so it is matched as one: "892" finds "892-1".
        $this->assertSame([2, 1], $this->numbers($this->transferDates(['documento' => '892'])));
    }

    /**
     * Legacy quirk: the settlement is joined by its number alone, so one
     * that was reversed (it keeps a 101 and a 301 row) lists its collection twice.
     */
    public function test_a_collection_of_a_reversed_settlement_is_listed_once_for_each_of_its_settlement_rows(): void
    {
        $con = $this->transferDatabase();
        $con->query("INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, banco, ncuentaban, concepto, tercero, cc, valortotal, estado, medio_pago, tipo_mov) VALUES (13, 0, '2026-03-04', '2026', '', '', 'Reversion', '892', '', 200, 'R', 1, '301')");

        $result = $this->repository()->search($this->search($this->transferDates([])));

        $this->assertSame(2, $result['total']);
        $concepts = array_map(fn ($row): string => $row->concept, $result['rows']);
        sort($concepts);
        $this->assertSame(['Con recaudo activo', 'Reversion'], $concepts);
    }

    public function test_the_movements_other_than_101_are_not_listed(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 1, 13, '2026-03-05', 'R', '301');

        $this->assertSame([1], $this->numbers($this->transferDates([])));
        $this->assertSame(1, $this->repository()->search($this->search($this->transferDates([])))['total']);
    }

    public function test_it_pages_the_results_and_counts_them_all(): void
    {
        $con = $this->transferDatabase();
        foreach ([2, 3, 4, 5, 6] as $number) {
            $this->insertCollection($con, $number, 10, '2026-03-06');
        }
        $filters = RecaudoTransferenciaFilters::fromInput($this->transferDates([]));

        $second = $this->repository()->search(new RecaudoTransferenciaSearch($filters, 2, 4));
        $all = $this->repository()->search(RecaudoTransferenciaSearch::all($filters));

        $this->assertSame(6, $second['total']);
        $this->assertSame([2, 1], array_map(fn ($row): int => $row->number, $second['rows']));
        $this->assertCount(6, $all['rows']);
    }

    public function test_a_blank_document_is_left_unnamed_and_a_name_is_matched_by_prefix(): void
    {
        $con = $this->transferDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET tercero = '' WHERE id_recaudo = 13");

        $this->assertSame([''], array_map(fn ($row): string => $row->thirdPartyName, $this->repository()->search($this->search($this->transferDates([])))['rows']));
        $this->assertSame('ANA PEREZ GOMEZ', $this->repository()->thirdPartyName('100'));
        $this->assertSame('', $this->repository()->thirdPartyName('55'));
    }

    public function test_find_gives_the_collection_its_settlement_and_where_it_was_collected(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');

        $collection = $this->repository()->find(2);

        $this->assertNotNull($collection);
        $this->assertSame(2, $collection->number);
        $this->assertSame('2026-03-06', $collection->date);
        $this->assertSame('S', $collection->status);
        $this->assertSame('1', $collection->paymentMedium);
        $this->assertSame(['banco', '45050', '800', '111005', 'BANCO AGRARIO'], [$collection->collectedIn->kind, $collection->collectedIn->number, $collection->collectedIn->holder, $collection->collectedIn->account, $collection->collectedIn->name]);
        $settlement = $collection->settlement;
        $this->assertSame([10, '892', 'DEPARTAMENTO DEL META', 'Aportes de marzo', '1000.5', true], [$settlement->number, $settlement->thirdParty, $settlement->thirdPartyName, $settlement->concept, $settlement->total, $settlement->withFunds()]);
        $this->assertSame(
            [['13', 'Alumbrado publico', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '600.25'], ['14', 'Aseo', '16', 'ADMINISTRACION CENTRAL', '1.2.3', 'SOBRETASA', '400.25']],
            array_map(fn ($line): array => [$line->income, $line->incomeName, $line->section, $line->sectionName, $line->source, $line->sourceName, $line->value], $settlement->lines),
        );
    }

    public function test_a_collection_of_a_settlement_without_financing_is_read_from_the_medium_whose_tercero_is_its_account(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 11, '2026-03-06', medium: '2', account: '899');
        // Medium 1 has the tercero 899; 45050 is a bank's number, not a medium's.
        $this->assertSame(['medio', '899', '', '190404001', 'SSF FONPET', 1], $this->collectedIn($this->repository()->find(2)));
        $con->query("UPDATE tesorecaudotransferencia SET ncuentaban = '45050' WHERE id_recaudo = 2");

        $this->assertNull($this->repository()->find(2)->collectedIn);
    }

    /**
     * Legacy quirk: Ver reads the lines with an INNER JOIN on the incomes, so
     * a line whose income no longer exists is not shown (the settlement Crear reads keeps it,
     * unnamed).
     */
    public function test_find_leaves_out_the_lines_of_an_income_that_does_not_exist_and_crear_keeps_them(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');
        $con->query("INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado, fuente, cc) VALUES (10, '99', 5, 'S', '1.2.3', '16')");

        $this->assertSame(['13', '14'], array_map(fn ($line): string => $line->income, $this->repository()->find(2)->settlement->lines));
        $this->assertSame(['13', '14', '99'], array_map(fn ($line): string => $line->income, $this->repository()->settlement(10)->lines));
        $this->assertSame(['', 'Aseo'], [$this->repository()->settlement(10)->lines[2]->incomeName, $this->repository()->settlement(10)->lines[1]->incomeName]);
    }

    public function test_the_budget_rows_are_named_one_per_row_and_the_voucher_is_summed_per_account(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');
        $con->query("INSERT INTO pptoingtranppto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES
            ('1.1.02.01', 2, 600.25, '2026', '1.2.3', 'CPC-1', '16', 'CSF', '1'), ('1.1.02.02', 2, 400.25, '2026', '1.2.3', 'CPC-2', '16', 'CSF', '1'), ('9.9.9', 2, 1, '2026', '', '', '', 'CSF', '1'), ('1.1.02.01', 3, 7, '2026', '', '', '', 'CSF', '1')");
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral) VALUES
            ('1', '4110', '892', '02', 'Ingreso ALUMBRADO', '', 0, 600.25, '1', '2026', 14, 2, 0, 0, ''),
            ('1', '111005', '892', '02', 'Ingreso ALUMBRADO', '', 600.25, 0, '1', '2026', 14, 2, 0, 0, ''),
            ('1', '4110', '892', '02', 'Ingreso ASEO', '', 0, 400.25, '1', '2026', 14, 2, 0, 0, ''),
            ('1', '111005', '892', '02', 'Ingreso ASEO', '', 400.25, 0, '1', '2026', 14, 2, 0, 0, ''),
            ('1', '4110', '892', '02', 'Otro comprobante', '', 0, 5, '1', '2026', 15, 2, 0, 0, '')");

        $collection = $this->repository()->find(2);

        $this->assertSame([['1.1.02.01', 'IMPUESTO ALUMBRADO', '600.25'], ['1.1.02.02', 'TASA ASEO', '400.25']], array_map(fn (array $row): array => array_values($row), $collection->budget));
        $this->assertSame(
            [['111005', 'AGRARIO AHORROS', 'Ingreso ALUMBRADO', 1000.5, 0.0], ['4110', 'INGRESOS ALUMBRADO', 'Ingreso ALUMBRADO', 0.0, 1000.5]],
            array_map(fn (array $row): array => array_values($row), $collection->voucher),
        );
    }

    /**
     * Legacy quirks of the GROUP BYs: the voucher shows, for an account with
     * several lines, the detail that sorts first; the budget row shows the
     * name of the first row of the account in the selected-accounts table.
     */
    public function test_the_voucher_detail_is_the_one_that_sorts_first_and_the_budget_name_the_first_rows(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06');
        $con->query("INSERT INTO cuentasingresosccpetseleccionadas (codigo, nombre, tipo, nivel, user) VALUES ('1.1.02.01', 'OTRO NOMBRE', 'C', 5, '')");
        $con->query("INSERT INTO pptoingtranppto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES ('1.1.02.01', 2, 5, '2026', '', '', '', 'CSF', '1')");
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral) VALUES
            ('1', '111005', '892', '02', 'Ingreso ZETA', '', 3, 0, '1', '2026', 14, 2, 0, 0, ''),
            ('1', '111005', '892', '02', 'Ingreso ALFA', '', 4, 0, '1', '2026', 14, 2, 0, 0, '')");

        $collection = $this->repository()->find(2);

        $this->assertSame([['1.1.02.01', 'IMPUESTO ALUMBRADO', '5']], array_map(fn (array $row): array => array_values($row), $collection->budget));
        $this->assertSame(['Ingreso ALFA', 7.0], [$collection->voucher[0]['detail'], $collection->voucher[0]['debit']]);
    }

    public function test_a_contributor_is_named_by_the_first_document_that_starts_with_the_given_one(): void
    {
        $con = $this->transferDatabase();
        // The longer document comes first by id; the legacy index scan found the shorter first.
        $con->query("UPDATE terceros SET id_tercero = 50 WHERE cedulanit = '892'");
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('8926', 'OTRO TERCERO')");

        $this->assertSame('DEPARTAMENTO DEL META', $this->repository()->thirdPartyName('892'));
        $this->assertSame('DEPARTAMENTO DEL META', $this->repository()->search($this->search($this->transferDates([])))['rows'][0]->thirdPartyName);
    }

    public function test_an_unknown_collection_or_one_of_another_movement_is_not_found(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 2, 10, '2026-03-06', 'R', '301');

        $this->assertNull($this->repository()->find(2));
        $this->assertNull($this->repository()->find(99));
    }

    public function test_the_neighbors_and_the_latest_are_those_of_movement_101(): void
    {
        $con = $this->transferDatabase();
        $this->insertCollection($con, 3, 10, '2026-03-06');
        $this->insertCollection($con, 5, 11, '2026-03-06');
        $this->insertCollection($con, 7, 12, '2026-03-06', 'R', '301');

        $repository = $this->repository();

        $this->assertSame(['previous' => 1, 'next' => 5], $repository->neighbors(3));
        $this->assertSame(['previous' => null, 'next' => 3], $repository->neighbors(1));
        $this->assertSame(['previous' => 3, 'next' => null], $repository->neighbors(5));
        $this->assertSame(5, $repository->latest());
    }

    public function test_there_is_no_latest_without_collections(): void
    {
        $con = $this->transferDatabase();
        $con->query('DELETE FROM tesorecaudotransferencia');

        $this->assertNull($this->repository()->latest());
    }

    public function test_pending_settlements_are_the_pending_ones_without_an_active_collection_newest_first(): void
    {
        $con = $this->transferDatabase();

        $pending = $this->repository()->pending('');

        // 12 is paid (P) and 13 has the active collection 1.
        $this->assertSame([11, 10], array_map(fn ($settlement): int => $settlement->number, $pending['rows']));
        $this->assertSame(2, $pending['total']);
        $this->assertSame(['ANA PEREZ GOMEZ', 'Recaudo SSF', '500', false], [$pending['rows'][0]->thirdPartyName, $pending['rows'][0]->concept, $pending['rows'][0]->total, $pending['rows'][0]->withFunds()]);
        $this->assertSame('1000.5', $pending['rows'][1]->total);
        $this->assertSame('2026-03-01', $pending['rows'][1]->date);

        $con->query("UPDATE tesorecaudotransferencia SET estado = 'N'");
        $this->assertSame([13, 11, 10], array_map(fn ($settlement): int => $settlement->number, $this->repository()->pending('')['rows']));
    }

    public function test_pending_settlements_are_found_by_the_start_of_their_number_contributor_or_concept(): void
    {
        $this->transferDatabase();
        $repository = $this->repository();

        // "10" starts the number 10 and the document 1007.
        $this->assertSame([11, 10], array_map(fn ($settlement): int => $settlement->number, $repository->pending('10')['rows']));
        $this->assertSame([11], array_map(fn ($settlement): int => $settlement->number, $repository->pending('1007')['rows']));
        $this->assertSame([10], array_map(fn ($settlement): int => $settlement->number, $repository->pending('Aportes')['rows']));
        // A prefix, not a substring.
        $this->assertSame([], $repository->pending('marzo')['rows']);
        $this->assertSame([10], array_map(fn ($settlement): int => $settlement->number, $repository->pending('', 2, 1)['rows']));
        $this->assertSame(2, $repository->pending('', 2, 1)['total']);
    }

    public function test_a_settlement_is_read_by_its_number_with_exact_decimals(): void
    {
        $con = $this->transferDatabase();
        $con->query("UPDATE tesorecaudotransferencialiquidar SET valortotal = 1234.5678 WHERE id_recaudo = 10");
        $con->query("UPDATE tesorecaudotransferencialiquidar_det SET valor = 1234.5678 WHERE id_recaudo = 10 AND ingreso = '13'");

        $settlement = $this->repository()->settlement(10);

        $this->assertSame('1234.5678', $settlement->total);
        $this->assertSame('1234.5678', $settlement->lines[0]->value);
        $this->assertNull($this->repository()->settlement(99));
    }

    /**
     * @param  array<string, string>  $input
     * @return list<int>
     */
    private function numbers(array $input): array
    {
        return array_map(fn ($row): int => $row->number, $this->repository()->search($this->search($input))['rows']);
    }

    /**
     * @param  array<string, string>  $input
     */
    private function search(array $input): RecaudoTransferenciaSearch
    {
        return RecaudoTransferenciaSearch::fromInput($input + ['por_pagina' => '0']);
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private function transferDates(array $input): array
    {
        return $input + ['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31'];
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string, 5: int|null}
     */
    private function collectedIn(mixed $collection): array
    {
        $account = $collection->collectedIn;

        return [$account->kind, $account->number, $account->holder, $account->account, $account->name, $account->mediumId];
    }
}
