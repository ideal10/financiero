<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja\Anulacion;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\Parametros\CajaRepository;
use Modules\Tesoreria\ReciboCaja\Anulacion\AnulacionRepository;
use Modules\Tesoreria\ReciboCaja\Anulacion\AnulacionSearch;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRepository;
use PHPUnit\Framework\TestCase;

/**
 * Buscar and Ver of Anular recibo de caja read what teso-anularecibocaja.php
 * and teso-anularrecibover.php read, quirks included.
 */
final class AnulacionRepositoryTest extends TestCase
{
    use AnnulmentTables;

    public function test_the_search_matches_the_exact_concept_and_lists_reversals_too(): void
    {
        $con = $this->annulmentDatabase();
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 15, 'fecha' => '2026-03-11', 'estado' => 'N', 'tipo' => '3', 'id_recaudo' => 40, 'descripcion' => 'Arriendo', 'tipo_mov' => '301']);
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 16, 'fecha' => '2026-03-11', 'estado' => 'S', 'tipo' => '3', 'id_recaudo' => 40, 'descripcion' => 'Arriendo de marzo']);
        $repository = new ReciboCajaRepository($this->throwawayConnection(), new LegacyNames($con), new ReciboCajaCatalog($con), new CajaRepository($con));

        $result = $repository->search(new AnulacionSearch(concept: 'Arriendo', perPage: 3));

        $this->assertSame(['15', '14', '13'], array_column($result['rows'], 'number'));
        $this->assertSame(6, $result['pagination']->toArray()['total_records']);
        $this->assertSame(['12'], array_column($repository->search(new AnulacionSearch('12', 'Arriendo'))['rows'], 'number'));
        $this->assertSame([], $repository->search(new AnulacionSearch())['rows']);
    }

    public function test_a_property_tax_receipt_shows_its_settlement_years_and_bank(): void
    {
        $receipt = (new AnulacionRepository($this->annulmentDatabase()))->find('10');

        $this->assertSame(
            ['10', '10/03/2026', '2026', 'Predial', '31', 'banco', 'Predial Cod Catastral No 01020003', '900', 'ANA PEREZ', '1700', 'ACTIVO'],
            [$receipt['number'], $receipt['date'], $receipt['fiscal_year'], $receipt['type_label'], $receipt['settlement'], $receipt['mode'], $receipt['concept'], $receipt['third_party'], $receipt['third_party_name'], $receipt['value'], $receipt['status']],
        );
        $this->assertSame(['111005', '123-45', '123-45 - Cuenta Ahorros', 'BANCO UNO'], [$receipt['bank_account'], $receipt['bank_account_number'], $receipt['bank_account_label'], $receipt['bank_name']]);
        // Each 01 line names the settled year whose total equals its value.
        $this->assertSame(
            [['code' => '01', 'name' => 'Predial vigente 2025', 'value' => 500.0], ['code' => '01', 'name' => 'Predial vigente 2026', 'value' => 1200.0]],
            $receipt['lines'],
        );
        $this->assertSame(1700.0, $receipt['total']);
    }

    public function test_a_taxpayer_without_a_third_party_takes_the_property_owner(): void
    {
        $con = $this->annulmentDatabase();
        $con->query("UPDATE tesoliquidapredial SET tercero = '555' WHERE idpredial = 31");
        $this->insert($con, 'tesopredios', ['cedulacatastral' => '01020003', 'nombrepropietario' => 'LUIS GOMEZ']);

        $this->assertSame('LUIS GOMEZ', (new AnulacionRepository($con))->find('10')['third_party_name']);
    }

    public function test_a_receipt_whose_settlement_is_missing_shows_no_lines(): void
    {
        $receipt = (new AnulacionRepository($this->annulmentDatabase()))->find('13');

        $this->assertSame(['', '', '10/03/2026', 'ACTIVO', [], 0], [$receipt['concept'], $receipt['value'], $receipt['date'], $receipt['status'], $receipt['lines'], $receipt['total']]);
    }

    public function test_an_other_collections_receipt_keeps_its_cash_account_as_the_account_number(): void
    {
        $con = $this->annulmentDatabase();
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 12");

        $receipt = (new AnulacionRepository($con))->find('12');

        $this->assertSame(['Arriendo local', '1000', 'ANA PEREZ', '110505', 'ANULADO'], [$receipt['concept'], $receipt['value'], $receipt['third_party_name'], $receipt['bank_account_number'], $receipt['status']]);
        $this->assertSame([['code' => '07', 'name' => 'Arriendos', 'value' => 1000.0]], $receipt['lines']);
    }

    public function test_an_industry_and_commerce_receipt_reads_its_declaration(): void
    {
        $receipt = (new AnulacionRepository($this->annulmentDatabase()))->find('11');

        $this->assertSame(['Liquidacion Industria y Comercio avisos y tableros - 2025', '300', '800', 'BANCO UNO'], [$receipt['concept'], $receipt['value'], $receipt['third_party'], $receipt['third_party_name']]);
    }

    public function test_a_receipt_of_an_unknown_type_shows_as_annulled_without_a_date(): void
    {
        $receipt = (new AnulacionRepository($this->annulmentDatabase()))->find('14');

        $this->assertSame(['', '', 'ANULADO', []], [$receipt['date'], $receipt['type_label'], $receipt['status'], $receipt['lines']]);
    }

    public function test_an_unknown_receipt_is_null(): void
    {
        $this->assertNull((new AnulacionRepository($this->annulmentDatabase()))->find('99'));
    }

    public function test_it_tells_the_receipts_of_agreement_payments_apart(): void
    {
        $con = $this->annulmentDatabase();
        $this->insert($con, 'tesoabono', ['id_abono' => 31, 'tipomovimiento' => '201', 'recibo' => 10]);
        $this->insert($con, 'tesoabono', ['id_abono' => 32, 'tipomovimiento' => '401', 'recibo' => 11]);
        $repository = new AnulacionRepository($con);

        $this->assertTrue($repository->isAgreementPayment('10'));
        $this->assertFalse($repository->isAgreementPayment('11'), 'A reversal movement is not a payment.');
        $this->assertFalse($repository->isAgreementPayment('12'));
    }
}
