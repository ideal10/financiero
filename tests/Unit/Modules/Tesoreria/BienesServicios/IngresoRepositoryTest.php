<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\BienesServicios\IngresoRepository;
use Modules\Tesoreria\BienesServicios\IngresoSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class IngresoRepositoryTest extends TestCase
{
    use ReceiptTables;

    public function test_the_search_by_dates_lists_the_receipts_newest_first(): void
    {
        $found = $this->search(['fecha_inicial' => '2026-03-01', 'fecha_final' => '2026-03-31']);

        $this->assertSame([7, 6, 5], array_column($found['rows'], 'number'));
        $this->assertSame(3, $found['total']);
        $this->assertSame([
            'number' => 5, 'settlement' => '8', 'date' => '2026-03-10', 'concept' => 'Venta software', 'third_party' => '900',
            'third_party_name' => 'ACME', 'account' => '111005', 'value' => 1190.0, 'withheld' => 20.0, 'vat_total' => 190.0, 'net_value' => 1360.0, 'status' => 'S', 'status_label' => 'Activo',
        ], $found['rows'][2]);
        // Un recaudo guardado sin liquidación ni líneas también sale.
        $this->assertSame('', $found['rows'][0]['settlement']);
    }

    public function test_the_exact_number_ignores_the_other_filters(): void
    {
        $this->assertSame([5], $this->numbers(['numero' => '5', 'texto' => 'nada', 'estado' => 'N', 'fecha_inicial' => '2020-01-01', 'fecha_final' => '2020-01-31']));
        $this->assertSame([], $this->numbers(['numero' => '50']));
    }

    public function test_the_text_and_the_settlement_ignore_the_dates(): void
    {
        $dates = ['fecha_inicial' => '2020-01-01', 'fecha_final' => '2020-01-31'];

        $this->assertSame([5], $this->numbers($dates + ['texto' => 'soft']));
        $this->assertSame([7, 6, 5], $this->numbers($dates + ['texto' => 'acme']));
        $this->assertSame([], $this->numbers($dates + ['texto' => '%']));
        $this->assertSame([5], $this->numbers($dates + ['liquidacion' => '8']));
        $this->assertSame([], $this->numbers($dates));
    }

    public function test_the_value_the_account_and_the_status_combine(): void
    {
        $this->assertSame([5], $this->numbers(['valor' => '1,190.00']));
        $this->assertSame([5], $this->numbers(['valor' => '1360']));
        $this->assertSame([7, 6], $this->numbers(['cuenta' => '110505']));
        $this->assertSame([6], $this->numbers(['cuenta' => '110505', 'estado' => 'N']));
        $this->assertSame([6], $this->numbers(['por_pagina' => '1', 'pagina' => '2']));
    }

    public function test_the_statuses_are_counted_without_the_status_filter(): void
    {
        $this->assertSame([
            'S' => ['count' => 2, 'amount' => 1360.0],
            'N' => ['count' => 1, 'amount' => 50.0],
            'R' => ['count' => 0, 'amount' => 0.0],
        ], $this->repository()->statusTotals(IngresoSearch::fromInput(['estado' => 'N'])));
    }

    public function test_the_accounts_used_and_the_latest_number(): void
    {
        $repository = $this->repository();

        $this->assertSame([['code' => '110505', 'name' => 'CAJA PRINCIPAL'], ['code' => '111005', 'name' => '']], $repository->accounts());
        $this->assertSame(7, $repository->latest());
    }

    public function test_it_finds_a_receipt_as_ver_showed_it(): void
    {
        $receipt = $this->repository()->find('5');

        $this->assertNotNull($receipt);
        $this->assertSame('banco', $receipt->mode());
        $this->assertSame('111005', $receipt->bankAccount);
        $this->assertSame('123-45', $receipt->bankAccountNumber);
        $this->assertSame('BANCO AGRARIO Corriente 123-45', $receipt->bankAccountLabel);
        $this->assertSame(['key' => '111005', 'number' => '123-45', 'name' => 'BANCO AGRARIO', 'account' => '111005'], $receipt->toArray()['collected_in']);
        $this->assertSame('8', $receipt->settlement);
        $this->assertSame('VENTA', $receipt->settlementConcept);
        $this->assertSame('ACME', $receipt->thirdPartyName);
        $this->assertSame([1190.0, 20.0, 190.0, 1360.0], [$receipt->value, $receipt->withheld, $receipt->vatTotal, $receipt->netValue]);
        $this->assertSame([['code' => '01', 'name' => 'SOFTWARE', 'percentage' => '0', 'value' => 1190.0, 'cost_center' => '01', 'source' => '1.2.1', 'type' => 'D']], $receipt->lines);
        $this->assertSame(['06', '07'], array_column($receipt->withholdings, 'code'));
        $this->assertSame(['RL', 'RN'], array_column($receipt->withholdings, 'type'));
        $this->assertSame(['01'], array_column($receipt->vat, 'code'));
        $data = $receipt->toArray();
        $this->assertSame([['111005', 'Causación SOFTWARE', 1360.0, 0.0], ['130', 'Causación SOFTWARE', 0.0, 1360.0]], array_map(static fn (array $entry): array => [$entry['account'], $entry['detail'], $entry['debit'], $entry['credit']], $data['accounting_entries']));
        $this->assertSame([1360.0, 1360.0], [$data['debit_total'], $data['credit_total']]);
    }

    public function test_a_cash_receipt_or_a_missing_settlement_shows_empty(): void
    {
        $receipt = $this->repository()->find('6');

        $this->assertNotNull($receipt);
        $this->assertSame('caja', $receipt->mode());
        $this->assertSame(['', '', ''], [$receipt->bankAccountNumber, $receipt->bankAccountLabel, $receipt->settlement]);
        $this->assertSame(['key' => '110505', 'number' => '', 'name' => 'CAJA PRINCIPAL', 'account' => '110505'], $receipt->toArray()['collected_in']);
        $this->assertSame('Anulado', $receipt->toArray()['status_label']);
        $this->assertNull($this->repository()->find('99'));
    }

    public function test_it_tells_the_receipts_before_and_after_a_number(): void
    {
        $repository = $this->repository();

        $this->assertSame(['previous' => '5', 'next' => '7'], $repository->neighbors('6'));
        $this->assertSame(['previous' => null, 'next' => '6'], $repository->neighbors('5'));
        $this->assertSame(['previous' => '6', 'next' => null], $repository->neighbors('7'));
    }

    /**
     * @param  array<string, string>  $input
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    private function search(array $input): array
    {
        return $this->repository()->search(IngresoSearch::fromInput($input));
    }

    /**
     * @param  array<string, string>  $input
     * @return list<int>
     */
    private function numbers(array $input): array
    {
        $numbers = array_column($this->search($input)['rows'], 'number');
        $this->tearDown();

        return $numbers;
    }

    private function repository(): IngresoRepository
    {
        $con = $this->database();

        return new IngresoRepository($this->throwawayConnection(), new LegacyNames($con));
    }

    private function database(): mysqli
    {
        $con = $this->receiptDatabase();
        $con->query("INSERT INTO tesobienesservicios VALUES (8, 8, '2026-03-01', '2026', '900', 1000, 'VENTA', 'S', '01', '1')");
        $con->query("INSERT INTO teso_ingreso_bienes_servicios VALUES
            (5, '2026-03-10', 2026, 8, '', '111005', 'Venta software', '900', 1190, 20, 190, 1360, 'S', '201'),
            (6, '2026-03-12', 2026, 77, '110505', '', 'Arriendo', '900', 50, 0, 0, 50, 'N', '201'),
            (7, '2026-03-13', 2026, 0, '110505', '', 'Sin lineas', '900', 0, 0, 0, 0, 'S', '201')");
        $con->query("INSERT INTO teso_ingreso_bienes_servicios_det VALUES
            (1, 5, '01', 'SOFTWARE', 'D', '0', 1190, '01', '1.2.1', 'S'),
            (2, 5, '01', 'IVA GENERADO', 'I', '19', 190, '01', '1.2.1', 'S'),
            (3, 5, '06', 'ESTAMPILLAS', 'RL', '2.00', 15, '01', '1.2.1', 'S'),
            (4, 5, '07', '07 - ICA', 'RN', '1', 5, '01', '1.2.1', 'S'),
            (5, 6, '02', 'ARRIENDO', 'D', '0', 50, '01', '', 'S')");
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('900', 'ACME'), ('800', 'BANCO AGRARIO')");
        $con->query("INSERT INTO tesobancosctas VALUES ('111005', '800', '123-45', 'Corriente', 'S', '')");

        $con->query("INSERT INTO cuentasnicsp VALUES ('110505', 'CAJA PRINCIPAL', 'Auxiliar')");
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral) VALUES
            ('42 5', '111005', '900', '01', 'Causación SOFTWARE', '', 1360, 0, '1', '2026', 42, 5, 0, 0, ''),
            ('42 5', '130', '900', '01', 'Causación SOFTWARE', '', 0, 1360, '1', '2026', 42, 5, 0, 0, ''),
            ('41 5', '999', '900', '01', 'De otro tipo', '', 9, 9, '1', '2026', 41, 5, 0, 0, '')");

        return $con;
    }
}
