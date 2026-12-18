<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\Parametros\CajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaLine;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaSearch;
use Modules\Tesoreria\ReciboCaja\CobroRecibo;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Buscar and Ver read what teso-buscarecibocaja.php and
 * teso-recibocajaver.php read, quirks included.
 */
final class ReciboCajaRepositoryTest extends TestCase
{
    use CashReceiptTables;

    public function test_the_search_lists_the_receipts_newest_first_with_their_taxpayer_but_reversals(): void
    {
        $con = $this->database();

        $result = $this->repositoryOver($con)->search(new ReciboCajaSearch('', '2026-01-01', '2026-12-31'), withAddress: true);

        $this->assertSame(['12', '11', '10'], array_column($result['rows'], 'number'));
        $this->assertSame(
            ['number' => '12', 'concept' => 'Arriendo', 'date' => '2026-03-12', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'address' => 'CALLE 1', 'value' => 1000.0, 'settlement' => '40', 'type' => '3', 'type_label' => 'Otros Recaudos', 'status' => 'N'],
            $result['rows'][0],
        );
        $this->assertSame(['800', '900'], [$result['rows'][1]['third_party'], $result['rows'][2]['third_party']]);
        $this->assertSame(3, $result['pagination']->toArray()['total_records']);
    }

    public function test_nothing_is_listed_without_a_number_or_a_date(): void
    {
        $result = $this->repositoryOver($this->database())->search(new ReciboCajaSearch(type: '1'));

        $this->assertSame([], $result['rows']);
    }

    public function test_the_number_is_matched_without_wildcards_and_a_single_date_does_not_filter(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['11'], array_column($repository->search(new ReciboCajaSearch('11', '2027-01-01'))['rows'], 'number'));
        $this->assertSame([], $repository->search(new ReciboCajaSearch('1'))['rows']);
        $this->assertSame(['10'], array_column($repository->search(new ReciboCajaSearch('', '2026-01-01', '2026-12-31', '1'))['rows'], 'number'));
    }

    public function test_the_search_is_paginated(): void
    {
        $result = $this->repositoryOver($this->database())->search(new ReciboCajaSearch('', '2026-01-01', '2026-12-31', '', 2, 2));

        $this->assertSame(['10'], array_column($result['rows'], 'number'));
        $this->assertSame(2, $result['pagination']->toArray()['total_pages']);
    }

    public function test_the_arrows_skip_the_numbers_without_a_receipt(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 20, 'tipo' => '3', 'estado' => 'S']);
        $repository = $this->repositoryOver($con);

        $this->assertSame(['previous' => '10', 'next' => '12'], $repository->neighbors('11'));
        $this->assertSame(['previous' => '13', 'next' => '20'], $repository->neighbors('15'));
        $this->assertSame(['previous' => null, 'next' => '11'], $repository->neighbors('10'));
        $this->assertSame(['previous' => '13', 'next' => null], $repository->neighbors('20'));
    }

    public function test_an_other_collections_receipt_shows_its_collection_lines_and_budget(): void
    {
        $con = $this->database();

        $receipt = $this->repositoryOver($con)->find('12', '2026', CobroRecibo::none());

        $this->assertNotNull($receipt);
        $this->assertSame(['Arriendo', '900', 'ANA PEREZ', '1000', 'ANULADO', 'Nota vieja'], [$receipt->concept, $receipt->thirdParty, $receipt->thirdPartyName, $receipt->value, $receipt->statusLabel(), $receipt->note]);
        $this->assertSame([['07', 'Arriendos', '1000']], $this->lines($receipt->lines));
        $this->assertSame(
            [['account' => '1.1.02', 'name' => 'Arrendamientos', 'source' => '1.2.1', 'source_name' => 'ICLD', 'section' => '16', 'section_name' => 'Central', 'value' => 1000.0]],
            $receipt->budget,
        );
        $this->assertSame(['123-45', '123-45 - Cuenta Ahorros', 'BANCO UNO'], [$receipt->bankAccountNumber, $receipt->bankAccountLabel, $receipt->bankName]);
    }

    public function test_a_property_tax_receipt_shows_its_years_with_the_incomes_of_the_users_year(): void
    {
        $con = $this->database();

        $repository = $this->repositoryOver($con);
        $current = $repository->find('10', '2026', CobroRecibo::none());
        $later = $repository->find('10', '2027', new CobroRecibo('99', '2000', true));

        $this->assertSame('Predial Cod Catastral No 01020003', $current?->concept);
        $this->assertSame([['01', 'Predial vigente 2026', '1500']], $this->lines($current->lines));
        // The screen read the incomes and the charge per receipt by the user's year, not the receipt's.
        $this->assertSame([['99', 'Estampilla 2027', '2000'], ['02', 'Predial anterior 2026', '1500']], $this->lines($later?->lines ?? []));
        $this->assertSame(['2026-03-10', 'ACTIVO'], [$current->date, $current->statusLabel()]);
    }

    public function test_an_agreement_receipt_keeps_the_legacy_screen_lookups(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 5, 'codcatastral' => '01020003', 'cuotas' => 4, 'valor_pago' => 300, 'cuota_pagada' => 1, 'tercero' => '900', 'recibo' => '3,10', 'estado' => 'S']);
        $this->insert($con, 'tesoacuerdopredial_det', ['idacuerdo' => 5, 'vigencia' => '2024']);
        $this->insert($con, 'tesoacuerdopredial_det', ['idacuerdo' => 5, 'vigencia' => '2025']);

        $receipt = $this->repositoryOver($con)->find('10', '2026', CobroRecibo::none());

        $this->assertTrue($receipt?->isAgreement);
        $this->assertSame(['Años liquidados: 2024-2025 Cod Catastral No 01020003', '300', '2', '4'], [$receipt->concept, $receipt->value, $receipt->installment, $receipt->installments]);
        // The owner was looked up with an empty code, and the status and date by the agreement number.
        $this->assertSame(['', '', 'ACTIVO'], [$receipt->thirdPartyName, $receipt->date, $receipt->statusLabel()]);
        // The lines are those of the agreement numbered as the receipt's settlement: there is none.
        $this->assertSame([], $receipt->lines);
    }

    public function test_a_cash_receipt_shows_the_cash_box_of_its_account(): void
    {
        $con = $this->database();
        $this->insert($con, 'teso_cajas', ['id' => 1, 'nombre' => 'Caja sede norte', 'cuenta' => '110510', 'principal' => 1, 'estado' => 'N']);
        $con->query("UPDATE tesoreciboscaja SET cuentacaja = '110510' WHERE id_recibos IN (10, 12)");
        $repository = $this->repositoryOver($con);

        $this->assertSame('Caja sede norte', $repository->find('10', '2026', CobroRecibo::none())->cashBoxName);
        $this->assertSame('', $repository->find('12', '2026', CobroRecibo::none())->cashBoxName, 'A bank receipt has no cash box.');
        $this->assertSame('', $repository->find('13', '2026', CobroRecibo::none())->cashBoxName, 'No box has an empty account.');
    }

    public function test_an_unknown_receipt_is_null(): void
    {
        $this->assertNull($this->repositoryOver($this->database())->find('99', '2026', CobroRecibo::none()));
    }

    public function test_the_note_is_replaced_with_the_receipt_value_and_an_empty_date(): void
    {
        $con = $this->database();

        $this->repositoryOver($con)->saveNote('12', 'Nota nueva', '1000', 'x', '9:5');

        $this->assertSame([['9:5', '0000-00-00', 'x', 'teso', '5', '12', '1000', 'Nota nueva']], $this->rows($con, 'SELECT hora, fecha, usuario, modulo, tipo_documento, numero_documento, valor_total_transaccion, nota FROM teso_notasrevelaciones'));
    }

    /**
     * @param  list<ReciboCajaLine>  $lines
     * @return list<array{string, string, string}>
     */
    private function lines(array $lines): array
    {
        return array_map(fn (ReciboCajaLine $line): array => [$line->code, $line->name, $line->value], $lines);
    }

    private function repositoryOver(mysqli $con): ReciboCajaRepository
    {
        return new ReciboCajaRepository($this->throwawayConnection(), new LegacyNames($con), new ReciboCajaCatalog($con), new CajaRepository($con));
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'terceros', ['cedulanit' => '900', 'razonsocial' => 'ANA PEREZ', 'direccion' => 'CALLE 1']);
        $this->insert($con, 'terceros', ['cedulanit' => '800', 'razonsocial' => 'BANCO UNO']);
        $this->insert($con, 'tesobancosctas', ['cuenta' => '111005', 'tercero' => '800', 'ncuentaban' => '123-45', 'tipo' => 'Ahorros', 'estado' => 'S']);

        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 31, 'codigocatastral' => '01020003', 'tercero' => '900', 'totaliquida' => 1500, 'concepto' => 'Predial', 'estado' => 'P']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2026', 'totaliquidavig' => 1500, 'estado' => 'S']);
        $this->insert($con, 'tesoingresos_predial', ['codigo' => '01', 'nombre' => 'Predial vigente']);
        $this->insert($con, 'tesoingresos_predial', ['codigo' => '02', 'nombre' => 'Predial anterior']);
        $this->insert($con, 'tesoindustria', ['id_industria' => 50, 'ageliquidado' => '2025', 'tercero' => '800', 'ncuotas' => 1]);
        $this->insert($con, 'tesorecaudos', ['id_recaudo' => 40, 'tercero' => '900', 'concepto' => 'Arriendo']);
        $this->insert($con, 'tesorecaudos_det', ['id_recaudo' => 40, 'ingreso' => '07', 'valor' => 1000, 'estado' => 'N']);
        $this->insert($con, 'tesoingresos', ['codigo' => '07', 'nombre' => 'Arriendos', 'estado' => 'S']);
        $this->insert($con, 'tesoingresos', ['codigo' => '99', 'nombre' => 'Estampilla', 'estado' => 'S']);

        $receipt = fn (int $number, int $settlement, string $type, string $date, string $status, string $movement = '', string $mode = 'caja') => $this->insert($con, 'tesoreciboscaja', [
            'id_recibos' => $number, 'fecha' => $date, 'vigencia' => substr($date, 0, 4), 'id_recaudo' => $settlement, 'recaudado' => $mode,
            'cuentabanco' => $mode === 'banco' ? '111005' : '', 'valor' => 1000, 'estado' => $status, 'tipo' => $type, 'descripcion' => 'Arriendo', 'usuario' => 'ANA', 'tipo_mov' => $movement,
        ]);
        $receipt(10, 31, '1', '2026-03-10', 'S');
        $receipt(11, 50, '2', '2026-03-11', 'P');
        $receipt(12, 40, '3', '2026-03-12', 'N', '101', 'banco');
        $receipt(13, 40, '3', '2026-03-13', 'S', '301');

        $this->insert($con, 'teso_notasrevelaciones', ['modulo' => 'teso', 'tipo_documento' => '5', 'numero_documento' => '12', 'nota' => 'Nota vieja']);
        $this->insert($con, 'pptorecibocajappto', ['cuenta' => '1.1.02', 'idrecibo' => 12, 'valor' => 1000, 'vigencia' => '2026', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16']);
        $this->insert($con, 'pptorecibocajappto', ['cuenta' => '1.1.02', 'idrecibo' => 12, 'valor' => 50, 'vigencia' => '2025', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16']);
        $this->insert($con, 'cuentasingresosccpet', ['codigo' => '1.1.02', 'nombre' => 'Arrendamientos', 'version' => 2]);
        $this->insert($con, 'cuentasingresosccpet', ['codigo' => '1.1.02', 'nombre' => 'Viejo', 'version' => 1]);
        $this->insert($con, 'ccpet_fuentes_cuipo', ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD']);
        $this->insert($con, 'pptoseccion_presupuestal', ['id_seccion_presupuestal' => '16', 'nombre' => 'Central']);

        return $con;
    }
}
