<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Tesoreria\CambioBanco\ReceiptType;
use Modules\Tesoreria\ReciboCaja\CashReceiptCatalog;
use Modules\Tesoreria\ReciboCaja\CashReceiptLine;
use Modules\Tesoreria\ReciboCaja\InvalidCashReceipt;
use Modules\Tesoreria\ReciboCaja\ReceiptFee;
use Modules\Tesoreria\Parametros\CashBox;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * What typing the settlement on teso-recibocaja.php filled.
 */
final class CashReceiptCatalogTest extends TestCase
{
    use CashReceiptTables;

    public function test_a_property_tax_settlement_lists_its_years_after_the_charge_per_receipt(): void
    {
        $settlement = $this->catalog()->settlement(ReceiptType::PropertyTax, '31', '2026', new ReceiptFee('99', '2000', true));

        $this->assertTrue($settlement->found);
        $this->assertSame('Predial Cod Catastral No 00020003 000 001', $settlement->concept);
        // The taxpayer's name is the property's owner, not the third party's.
        $this->assertSame(['1500', '900', 'LUIS GOMEZ'], [$settlement->value, $settlement->thirdParty, $settlement->thirdPartyName]);
        $lines = array_map(fn (CashReceiptLine $line): array => [$line->code, $line->name, $line->value], $settlement->lines);
        $this->assertSame(['99', 'Estampilla 2026', '2000'], $lines[0]);
        // The years come in the order the database returns them, as on the legacy screen.
        $this->assertEqualsCanonicalizing([['03', 'Predial rural vigente 2026', '1000'], ['04', 'Predial rural anterior 2025', '500']], array_slice($lines, 1));
        $this->assertSame(3500, $settlement->total());
    }

    public function test_an_industry_settlement_charges_one_installment(): void
    {
        $settlement = $this->catalog()->settlement(ReceiptType::IndustryAndCommerce, '50', '2026', ReceiptFee::none());

        $this->assertSame('Liquidacion Industria y Comercio avisos y tableros - 2025', $settlement->concept);
        $this->assertSame(['2', '3', '01'], [$settlement->installment, $settlement->installments, $settlement->taxType]);
        $this->assertSame([['01', 'Industria y comercio', '300']], array_map(fn (CashReceiptLine $line): array => [$line->code, $line->name, $line->value], $settlement->lines));
    }

    public function test_an_industry_settlement_without_installments_is_refused(): void
    {
        $con = $this->database();
        $con->query('UPDATE tesoindustria SET ncuotas = 0');

        $this->expectException(InvalidCashReceipt::class);

        (new CashReceiptCatalog($con))->settlement(ReceiptType::IndustryAndCommerce, '50', '2026', ReceiptFee::none());
    }

    public function test_a_settlement_that_is_not_active_or_not_a_number_is_not_found(): void
    {
        $catalog = $this->catalog();

        $this->assertFalse($catalog->settlement(ReceiptType::Other, '41', '2026', ReceiptFee::none())->found);
        $this->assertFalse($catalog->settlement(ReceiptType::Other, '4x', '2026', ReceiptFee::none())->found);
    }

    public function test_the_charge_per_receipt_is_the_last_active_one_of_the_year(): void
    {
        $catalog = $this->catalog();

        $this->assertEquals(new ReceiptFee('99', '2500', true), $catalog->receiptFee('2026'));
        $this->assertEquals(ReceiptFee::none(), $catalog->receiptFee('2025'));
    }

    public function test_the_next_number_follows_the_highest(): void
    {
        $catalog = $this->catalog();

        $this->assertSame(1, $catalog->nextNumber());
        $this->assertSame([true, '07'], [$catalog->chargesEnvironmentalSurcharge(), $catalog->defaultBudgetSection()]);
    }

    public function test_the_active_cash_boxes_list_the_primary_first(): void
    {
        $catalog = $this->catalog();

        $this->assertSame(['Caja principal', 'Caja norte'], array_map(fn (CashBox $cashBox): string => $cashBox->name, $catalog->cashBoxes()));
        $this->assertSame('110510', $catalog->cashBox(3)->account);
    }

    public function test_an_inactive_or_missing_cash_box_is_refused(): void
    {
        $catalog = $this->catalog();

        foreach ([2, 9, null] as $id) {
            try {
                $catalog->cashBox($id);
                $this->fail("Cash box {$id} was accepted.");
            } catch (InvalidCashReceipt $e) {
                $this->assertSame('La caja elegida no existe o está inactiva; elija otra.', $e->getMessage());
            }
        }
    }

    private function catalog(): CashReceiptCatalog
    {
        return new CashReceiptCatalog($this->database());
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'tesoparametros', ['cuentacaja' => '0', 'cobro_ambiental' => 'N']);
        $this->insert($con, 'tesoparametros', ['cuentacaja' => '110505', 'cobro_ambiental' => 'S']);
        $this->insert($con, 'centrocostos_seccionpresupuestal', ['id_sp' => '7']);
        $this->insert($con, 'teso_cajas', ['id' => 1, 'nombre' => 'Caja principal', 'cuenta' => '110505', 'principal' => 1, 'estado' => 'S']);
        $this->insert($con, 'teso_cajas', ['id' => 2, 'nombre' => 'Caja cerrada', 'cuenta' => '110520', 'principal' => 0, 'estado' => 'N']);
        $this->insert($con, 'teso_cajas', ['id' => 3, 'nombre' => 'Caja norte', 'cuenta' => '110510', 'principal' => 0, 'estado' => 'S']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'COBRO_RECIBOS', 'valor_inicial' => '99', 'valor_final' => '2000', 'descripcion_valor' => '2026', 'tipo' => 'S']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'COBRO_RECIBOS', 'valor_inicial' => '99', 'valor_final' => '2500', 'descripcion_valor' => '2026', 'tipo' => 'S']);
        $this->insert($con, 'terceros', ['cedulanit' => '900', 'razonsocial' => 'ANA PEREZ']);
        $this->insert($con, 'tesoingresos', ['codigo' => '99', 'nombre' => 'Estampilla', 'estado' => 'S']);

        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 31, 'codigocatastral' => '00020003', 'tercero' => '900', 'totaliquida' => 1500, 'concepto' => 'Predial', 'estado' => 'S', 'ord' => '000', 'tot' => '001']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2026', 'totaliquidavig' => 1000, 'estado' => 'S']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2025', 'totaliquidavig' => 500, 'estado' => 'S']);
        $this->insert($con, 'tesoliquidapredial_det', ['idpredial' => 31, 'vigliquidada' => '2024', 'totaliquidavig' => 700, 'estado' => 'P']);
        $this->insert($con, 'predios', ['id' => 4, 'codigo_catastro' => '00020003']);
        $this->insert($con, 'predio_propietarios', ['predio_id' => 4, 'orden' => 1, 'nombre_propietario' => 'LUIS GOMEZ']);
        $this->insert($con, 'tesoingresos_predial', ['codigo' => '03', 'nombre' => 'Predial rural vigente']);
        $this->insert($con, 'tesoingresos_predial', ['codigo' => '04', 'nombre' => 'Predial rural anterior']);

        $this->insert($con, 'tesoindustria', ['id_industria' => 50, 'ageliquidado' => '2025', 'tercero' => '900', 'valortotal' => 900, 'estado' => 'S', 'ncuotas' => 3, 'pagos' => 1, 'tipoingreso' => '01']);
        $this->insert($con, 'tesoingresos_ica', ['codigo' => '01', 'nombre' => 'Industria y comercio', 'estado' => 'S']);

        $this->insert($con, 'tesorecaudos', ['id_recaudo' => 41, 'tercero' => '900', 'estado' => 'P']);

        return $con;
    }
}
