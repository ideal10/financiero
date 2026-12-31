<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\Parametros\CajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaDetail;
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
        $result = $this->repositoryOver($this->database())->search(new ReciboCajaSearch(dateFrom: '2026-01-01', dateTo: '2026-12-31'), withAddress: true);

        $this->assertSame(['12', '11', '10'], array_column($result['rows'], 'number'));
        $this->assertSame(
            ['number' => '12', 'concept' => 'Arriendo', 'date' => '2026-03-12', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'address' => 'CALLE 1', 'value' => 1000.0, 'settlement' => '40', 'type' => '3', 'type_label' => 'Otros Recaudos', 'account' => '111005', 'status' => 'N', 'status_label' => 'Anulado'],
            $result['rows'][0],
        );
        $this->assertSame(['800', '900'], [$result['rows'][1]['third_party'], $result['rows'][2]['third_party']]);
        $this->assertSame(3, $result['total']);
    }

    public function test_the_exact_number_ignores_the_other_filters(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['11'], $this->found($repository, new ReciboCajaSearch(text: 'nada', status: 'N', dateFrom: '2027-01-01', number: 11, type: '1')));
        $this->assertSame([], $this->found($repository, new ReciboCajaSearch(number: 1)));
        $this->assertSame([], $this->found($repository, new ReciboCajaSearch(number: 13)), 'A reversal is not listed.');
    }

    public function test_the_text_finds_the_concept_the_taxpayer_or_the_cadastral_code_in_any_date(): void
    {
        $repository = $this->repositoryOver($this->database());
        $byText = fn (string $text): array => $this->found($repository, new ReciboCajaSearch(text: $text, dateFrom: '2027-01-01'));

        $this->assertSame(['12', '11', '10'], $byText('arrien'));
        $this->assertSame(['12', '10'], $byText('ana per'));
        $this->assertSame(['11'], $byText('800'));
        $this->assertSame(['10'], $byText('0102000'));
        $this->assertSame([], $byText('%'));
    }

    public function test_the_settlement_the_type_the_account_the_value_and_the_dates_filter(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET cuentacaja = '110510', valor = 1000.5 WHERE id_recibos = 10");
        $repository = $this->repositoryOver($con);

        $this->assertSame(['11'], $this->found($repository, new ReciboCajaSearch(dateFrom: '2027-01-01', settlement: 50)));
        $this->assertSame(['10'], $this->found($repository, new ReciboCajaSearch(type: '1')));
        $this->assertSame(['10'], $this->found($repository, new ReciboCajaSearch(account: '110510')));
        $this->assertSame(['12'], $this->found($repository, new ReciboCajaSearch(account: '111005')));
        $this->assertSame(['10'], $this->found($repository, new ReciboCajaSearch(value: '1000.50')));
        $this->assertSame(['12', '11'], $this->found($repository, new ReciboCajaSearch(dateFrom: '2026-03-11')));
    }

    public function test_the_statuses_count_the_old_paid_receipts_as_active(): void
    {
        $repository = $this->repositoryOver($this->database());

        $this->assertSame(['11', '10'], $this->found($repository, new ReciboCajaSearch(status: 'S')));
        $this->assertSame(['12'], $this->found($repository, new ReciboCajaSearch(status: 'N')));
        $this->assertSame(
            ['S' => ['count' => 2, 'amount' => 2000.0], 'N' => ['count' => 1, 'amount' => 1000.0], 'R' => ['count' => 0, 'amount' => 0.0]],
            $repository->statusTotals(new ReciboCajaSearch(status: 'N')),
        );
    }

    public function test_the_search_is_paginated(): void
    {
        $result = $this->repositoryOver($this->database())->search(new ReciboCajaSearch(page: 2, perPage: 2));

        $this->assertSame(['10'], array_column($result['rows'], 'number'));
        $this->assertSame(3, $result['total']);
    }

    public function test_it_lists_the_accounts_money_was_collected_into(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET cuentacaja = '110510' WHERE id_recibos = 10");
        $this->insert($con, 'cuentasnicsp', ['cuenta' => '110510', 'nombre' => 'Caja principal']);

        $this->assertSame([['code' => '110510', 'name' => 'Caja principal'], ['code' => '111005', 'name' => '']], $this->repositoryOver($con)->accounts());
    }

    public function test_a_receipt_shows_the_lines_of_its_voucher(): void
    {
        $con = $this->database();
        $this->insert($con, 'cuentasnicsp', ['cuenta' => '111005', 'nombre' => 'Bancos']);
        $this->insert($con, 'comprobante_det', ['id_comp' => '5 12', 'tipo_comp' => 5, 'numerotipo' => 12, 'cuenta' => '111005', 'detalle' => 'Arriendo', 'valdebito' => 1000]);
        $this->insert($con, 'comprobante_det', ['id_comp' => '6 12', 'tipo_comp' => 6, 'numerotipo' => 12, 'cuenta' => '111005', 'detalle' => 'Otro', 'valdebito' => 9]);

        $this->assertSame(
            [['account' => '111005', 'name' => 'Bancos', 'detail' => 'Arriendo', 'debit' => 1000.0, 'credit' => 0.0]],
            $this->repositoryOver($con)->find('12', '2026', CobroRecibo::none())?->accountingEntries,
        );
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

        $con->query('CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT)');
        $con->query("INSERT INTO ccpet_parametros_rubro VALUES ('ingreso', 1, 1, 1, 1, 1)");

        $receipt = $this->repositoryOver($con)->find('12', '2026', CobroRecibo::none());

        $this->assertNotNull($receipt);
        $this->assertSame(['Arriendo', '900', 'ANA PEREZ', '1000', 'N', 'Nota vieja'], [$receipt->concept, $receipt->thirdParty, $receipt->thirdPartyName, $receipt->value, $receipt->status, $receipt->note]);
        $this->assertSame([['07', 'Arriendos', '1000']], $this->lines($receipt->lines));
        $this->assertSame(
            [['rubro' => '1.1.02-1.2.1-16-1-CSF', 'account' => '1.1.02', 'name' => 'Arrendamientos', 'source' => '1.2.1', 'source_name' => 'ICLD', 'section' => '16', 'section_name' => 'Central', 'value' => 1000.0]],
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

        $this->assertSame('Arriendo', $current?->concept);
        $this->assertSame([['01', 'Predial vigente 2026', '1500']], $this->lines($current->lines));
        // The screen read the incomes and the charge per receipt by the user's year, not the receipt's.
        $this->assertSame([['99', 'Estampilla 2027', '2000'], ['02', 'Predial anterior 2026', '1500']], $this->lines($later?->lines ?? []));
        $this->assertSame(['2026-03-10', 'S'], [$current->date, $current->status]);
    }

    public function test_an_agreement_receipt_keeps_the_legacy_screen_lookups(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 5, 'codcatastral' => '01020003', 'cuotas' => 4, 'valor_pago' => 300, 'cuota_pagada' => 1, 'tercero' => '900', 'recibo' => '3,10', 'estado' => 'S']);
        $this->insert($con, 'tesoacuerdopredial_det', ['idacuerdo' => 5, 'vigencia' => '2024']);
        $this->insert($con, 'tesoacuerdopredial_det', ['idacuerdo' => 5, 'vigencia' => '2025']);

        $receipt = $this->repositoryOver($con)->find('10', '2026', CobroRecibo::none());

        $this->assertTrue($receipt?->isAgreement);
        $this->assertSame(['Arriendo', '300', '2', '4'], [$receipt->concept, $receipt->value, $receipt->installment, $receipt->installments]);
        // The owner was looked up with an empty code.
        $this->assertSame('', $receipt->thirdPartyName);
        // The lines are those of the agreement numbered as the receipt's settlement: there is none.
        $this->assertSame([], $receipt->lines);
    }

    /**
     * La legacy los buscaba por la liquidación o el acuerdo: uno anulado de un
     * acuerdo salía ACTIVO y sin fecha, y uno sin liquidación, ANULADO.
     */
    public function test_the_date_and_the_status_are_always_those_of_the_receipt(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 5, 'recibo' => '3,10', 'estado' => 'S']);
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 10");
        $con->query('DELETE FROM tesoindustria');
        $repository = $this->repositoryOver($con);

        $agreement = $repository->find('10', '2026', CobroRecibo::none());
        $orphan = $repository->find('11', '2026', CobroRecibo::none());

        $this->assertSame(['2026-03-10', 'N', '2026-03-11', 'P'], [$agreement?->date, $agreement?->status, $orphan?->date, $orphan?->status]);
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

    public function test_a_receipt_with_its_own_taxpayer_shows_it_and_is_found_by_it(): void
    {
        $con = $this->database();
        $this->insert($con, 'terceros', ['cedulanit' => '700', 'razonsocial' => 'LUIS GIL']);
        $con->query("UPDATE tesoreciboscaja SET contribuyente = '700' WHERE id_recibos IN (10, 12)");
        $repository = $this->repositoryOver($con);
        $byText = fn (string $text): array => $this->found($repository, new ReciboCajaSearch(text: $text));

        foreach (['10', '12'] as $number) {
            $receipt = $repository->find($number, '2026', CobroRecibo::none());
            $this->assertSame(['700', 'LUIS GIL', '900 - ANA PEREZ'], [$receipt?->thirdParty, $receipt?->thirdPartyName, $receipt?->settledThirdParty]);
        }
        $this->assertSame('', $repository->find('11', '2026', CobroRecibo::none())?->settledThirdParty);
        $this->assertSame(['700', 'LUIS GIL'], array_values(array_intersect_key($repository->search(new ReciboCajaSearch(number: 12))['rows'][0], ['third_party' => 1, 'third_party_name' => 1])));
        $this->assertSame(['12', '10'], $byText('luis g'));
        $this->assertSame(['12', '10'], $byText('700'));
        // Por el de la liquidación también se encuentra.
        $this->assertSame(['12', '10'], $byText('ana per'));
    }

    public function test_the_concept_is_the_receipts_completed_when_it_was_cut_and_the_settlements_when_empty(): void
    {
        $con = $this->database();
        $cut = str_repeat('Canon ', 16).'años';
        $con->query("UPDATE tesoreciboscaja SET descripcion = '' WHERE id_recibos IN (10, 11)");
        $con->query("UPDATE tesoreciboscaja SET descripcion = '{$cut}' WHERE id_recibos = 12");
        $this->insert($con, 'comprobante_cab', ['numerotipo' => 12, 'tipo_comp' => 5, 'concepto' => $cut.' 2026', 'estado' => '1']);
        $repository = $this->repositoryOver($con);
        $concept = fn (string $number): ?string => $repository->find($number, '2026', CobroRecibo::none())?->concept;

        $this->assertSame(
            ['Predial Cod Catastral No 01020003', 'Liquidacion Industria y Comercio avisos y tableros - 2025', $cut.' 2026'],
            array_map($concept, ['10', '11', '12']),
        );
    }

    public function test_a_receipt_in_several_accounts_is_found_by_any_and_shows_them(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesobancosctas', ['cuenta' => '111006', 'tercero' => '800', 'ncuentaban' => '678', 'tipo' => 'Corriente', 'estado' => 'S']);
        foreach (['111005' => ['123-45', 700], '111006' => ['678', 300]] as $account => [$number, $value]) {
            $this->insert($con, 'tesoreciboscaja_cuentas', ['id_recibo' => 12, 'orden' => $account === 111005 ? 1 : 2, 'cuenta' => (string) $account, 'numero' => $number, 'valor' => $value]);
        }
        $repository = $this->repositoryOver($con);

        $this->assertSame(['12'], $this->found($repository, new ReciboCajaSearch(account: '111006')));
        $this->assertSame(['12'], $this->found($repository, new ReciboCajaSearch(account: '111005')));
        $this->assertSame('111005, 111006', $repository->search(new ReciboCajaSearch(number: 12))['rows'][0]['account']);
        $this->assertSame(['111005', '111006'], array_column($repository->accounts(), 'code'));
        $this->assertSame([
            ['account' => '111005', 'number' => '123-45', 'label' => '123-45 - Cuenta Ahorros', 'bank' => 'BANCO UNO', 'value' => 700.0],
            ['account' => '111006', 'number' => '678', 'label' => '678 - Cuenta Corriente', 'bank' => 'BANCO UNO', 'value' => 300.0],
        ], $repository->find('12', '2026', CobroRecibo::none())?->bankAccounts);
    }

    public function test_the_difference_is_one_more_line_so_the_total_is_what_came_in(): void
    {
        $con = $this->database();
        $repository = $this->repositoryOver($con);
        $find = function (string $set, string $number = '12') use ($con, $repository): ReciboCajaDetail {
            $con->query("UPDATE tesoreciboscaja SET {$set} WHERE id_recibos = {$number}");

            return $repository->find($number, '2026', CobroRecibo::none()) ?? $this->fail('No existe.');
        };

        $short = $find("valor = 990, ajuste_tipo = 'menor', ajuste_valor = 10, ajuste_cuenta = '580490'");
        $this->assertSame([['07', 'Arriendos', '1000'], ['', 'Menor valor pagado', '-10']], $this->lines($short->lines));
        $this->assertSame([990.0, '990', 'menor'], [$short->total(), $short->value, $short->paymentKind]);

        $this->assertSame(['', 'Mayor valor pagado: saldo a favor del contribuyente', '20'], $this->lines($find("valor = 1020, ajuste_tipo = 'mayor', ajuste_valor = 20, ajuste_cuenta = '249039'")->lines)[1]);

        // En predial Valor era lo liquidado (1500); con mayor valor es lo que entró.
        $income = $find("valor = 1501, ajuste_tipo = 'mayor', ajuste_valor = 1, ajuste_ingreso = '99'", '10');
        $this->assertSame(['99', 'Mayor valor pagado: Estampilla', '1'], $this->lines($income->lines)[1]);
        $this->assertSame([1501.0, '1501'], [$income->total(), $income->value]);

        // Industria y comercio lee el detalle guardado, donde el ingreso ya está de último.
        $this->insert($con, 'tesoingresos_ica', ['codigo' => '01', 'nombre' => 'Industria', 'estado' => 'S']);
        $this->insert($con, 'tesoreciboscaja_det', ['id_recibos' => 11, 'ingreso' => '01', 'valor' => 500]);
        $this->insert($con, 'tesoreciboscaja_det', ['id_recibos' => 11, 'ingreso' => '99', 'valor' => 5]);
        $this->assertSame([['01', 'Industria', '500'], ['99', 'Mayor valor pagado: Estampilla', '5']], $this->lines($find("valor = 505, ajuste_tipo = 'mayor', ajuste_valor = 5, ajuste_ingreso = '99'", '11')->lines));
    }

    public function test_an_unknown_receipt_is_null(): void
    {
        $this->assertNull($this->repositoryOver($this->database())->find('99', '2026', CobroRecibo::none()));
    }

    /**
     * @return list<string>
     */
    private function found(ReciboCajaRepository $repository, ReciboCajaSearch $search): array
    {
        return array_column($repository->search($search)['rows'], 'number');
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
        $this->insert($con, 'pptorecibocajappto', ['cuenta' => '1.1.02', 'idrecibo' => 12, 'valor' => 1000, 'vigencia' => '2026', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1']);
        $this->insert($con, 'pptorecibocajappto', ['cuenta' => '1.1.02', 'idrecibo' => 12, 'valor' => 50, 'vigencia' => '2025', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16']);
        $this->insert($con, 'cuentasingresosccpet', ['codigo' => '1.1.02', 'nombre' => 'Arrendamientos', 'version' => 2]);
        $this->insert($con, 'cuentasingresosccpet', ['codigo' => '1.1.02', 'nombre' => 'Viejo', 'version' => 1]);
        $this->insert($con, 'ccpet_fuentes_cuipo', ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD']);
        $this->insert($con, 'pptoseccion_presupuestal', ['id_seccion_presupuestal' => '16', 'nombre' => 'Central']);

        return $con;
    }
}
