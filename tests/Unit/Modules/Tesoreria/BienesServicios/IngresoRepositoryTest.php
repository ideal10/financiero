<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\BienesServicios\IngresoRepository;
use Modules\Tesoreria\BienesServicios\IngresoSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads what teso-buscarIngresosBienesServicios.php and
 * teso-visualizarIngresosBienesServicios.php read, quirks included.
 */
final class IngresoRepositoryTest extends TestCase
{
    use ReceiptTables;

    public function test_the_search_by_dates_lists_the_receipts_with_lines_newest_first(): void
    {
        $repository = $this->repository();

        $found = $repository->search(new IngresoSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31'));

        $this->assertSame(['6', '5'], array_column($found, 'number'));
        $this->assertSame([
            'number' => '5', 'settlement' => '8', 'date' => '2026-03-10', 'concept' => 'Venta software', 'third_party' => '900',
            'third_party_name' => 'ACME', 'value' => 1190.0, 'status' => 'S',
        ], $found[1]);
    }

    public function test_a_filter_replaces_the_dates(): void
    {
        $repository = $this->repository();

        $this->assertSame(['5'], array_column($repository->search(new IngresoSearch(number: '5', dateFrom: '2020-01-01', dateTo: '2020-01-31')), 'number'));
        $this->assertSame(['5'], array_column($repository->search(new IngresoSearch(concept: 'soft', dateFrom: '2020-01-01', dateTo: '2020-01-31')), 'number'));
        $this->assertSame(['6', '5'], array_column($repository->search(new IngresoSearch(document: '0900', dateFrom: '2020-01-01', dateTo: '2020-01-31')), 'number'));
    }

    public function test_the_number_is_a_pattern_without_wildcards_added(): void
    {
        $repository = $this->repository();

        $this->assertSame([], $repository->search(new IngresoSearch(number: '50', dateFrom: '2026-03-01', dateTo: '2026-03-31')));
        $this->assertSame(['6', '5'], array_column($repository->search(new IngresoSearch(number: '%', dateFrom: '2026-03-01', dateTo: '2026-03-31')), 'number'));
    }

    public function test_two_filters_or_a_document_with_letters_find_nothing(): void
    {
        $repository = $this->repository();

        $this->assertSame([], $repository->search(new IngresoSearch(number: '5', concept: 'soft', dateFrom: '2026-03-01', dateTo: '2026-03-31')));
        $this->assertSame([], $repository->search(new IngresoSearch(document: '900-1', dateFrom: '2026-03-01', dateTo: '2026-03-31')));
        $this->assertSame([], $repository->search(new IngresoSearch(number: '5')));
    }

    public function test_it_finds_a_receipt_as_ver_showed_it(): void
    {
        $receipt = $this->repository()->find('5');

        $this->assertNotNull($receipt);
        $this->assertSame('banco', $receipt->mode());
        $this->assertSame('111005', $receipt->bankAccount);
        $this->assertSame('123-45', $receipt->bankAccountNumber);
        $this->assertSame('BANCO AGRARIO Corriente 123-45', $receipt->bankAccountLabel);
        $this->assertSame('BANCO AGRARIO Corriente 123-45', $receipt->toArray()['bank_account_label']);
        $this->assertSame('8', $receipt->settlement);
        $this->assertSame('VENTA', $receipt->settlementConcept);
        $this->assertSame('ACME', $receipt->thirdPartyName);
        $this->assertSame([1190.0, 20.0, 190.0, 1360.0], [$receipt->value, $receipt->withheld, $receipt->vatTotal, $receipt->netValue]);
        $this->assertSame([['code' => '01', 'name' => 'SOFTWARE', 'percentage' => '0', 'value' => 1190.0, 'cost_center' => '01', 'source' => '1.2.1']], $receipt->lines);
        $this->assertSame(['06', '07'], array_column($receipt->withholdings, 'code'));
        $this->assertSame(['01'], array_column($receipt->vat, 'code'));
    }

    public function test_a_cash_receipt_or_a_missing_settlement_shows_empty(): void
    {
        $receipt = $this->repository()->find('6');

        $this->assertNotNull($receipt);
        $this->assertSame('caja', $receipt->mode());
        $this->assertSame(['', '', ''], [$receipt->bankAccountNumber, $receipt->bankAccountLabel, $receipt->settlement]);
        $this->assertSame('', $receipt->toArray()['bank_account_label']);
        $this->assertNull($this->repository()->find('99'));
    }

    public function test_it_tells_the_receipts_before_and_after_a_number(): void
    {
        $repository = $this->repository();

        $this->assertSame(['previous' => '5', 'next' => '7'], $repository->neighbors('6'));
        $this->assertSame(['previous' => null, 'next' => '6'], $repository->neighbors('5'));
        $this->assertSame(['previous' => '6', 'next' => null], $repository->neighbors('7'));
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

        return $con;
    }
}
