<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\ReceiptCatalog;
use Modules\Tesoreria\BienesServicios\ReceiptLine;
use Modules\Tesoreria\BienesServicios\ReceiptWithholding;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The catalog looks up what teso-ingresoBienesServicios.php looked up,
 * quirks included; each quirk has its own test so a later fix is a
 * deliberate change.
 */
final class ReceiptCatalogTest extends TestCase
{
    use ReceiptTables;

    public function test_the_next_numbers_follow_the_highest_ones(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (4, 1, 'S')");
        $con->query("INSERT INTO teso_ingreso_bienes_servicios_det (id_det, id_recibos, tipo, estado) VALUES (12, 4, 'D', 'S')");

        $catalog = new ReceiptCatalog($con);

        $this->assertSame(5, $catalog->nextNumber());
        $this->assertSame(13, $catalog->nextLineId());
    }

    public function test_the_cash_account_is_the_last_parameters_row(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoparametros (cuentacaja) VALUES ('110501'), ('110502')");

        $this->assertSame('110502', (new ReceiptCatalog($con))->cashAccount());
    }

    public function test_a_receipt_takes_its_settlement_for_good_even_once_annulled(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesobienesservicios VALUES (9, 9, '2026-03-02', '2026', '900', 50, 'OTRA', 'S', '', '1'), (10, 10, '2026-03-03', '2026', '900', 50, 'ANULADA', 'N', '', '1'), (11, 11, '2026-03-04', '2026', '900', 50, 'RECAUDADA', 'S', '', '1')");
        $con->query("INSERT INTO teso_ingreso_bienes_servicios (id_recibos, id_recaudo, estado) VALUES (1, 9, 'N'), (2, 11, 'S')");

        $this->assertSame([['number' => '8', 'concept' => 'VENTA']], (new ReceiptCatalog($con))->pendingSettlements());
    }

    public function test_the_bank_picker_lists_the_active_accounts_that_match(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('800', 'BANCO AGRARIO'), ('801', 'BANCOLOMBIA')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('111005', 'CUENTA CORRIENTE', 'Auxiliar'), ('111006', 'CUENTA AHORROS', 'Auxiliar'), ('111007', 'INACTIVA', 'Auxiliar')");
        $con->query("INSERT INTO tesobancosctas VALUES ('111006', '801', '222', 'Ahorros', 'S', ''), ('111005', '800', '111', 'Corriente', 'S', ''), ('111007', '800', '333', 'Corriente', 'N', '')");

        $catalog = new ReceiptCatalog($con);

        $this->assertSame(['111', '222'], array_column($catalog->bankAccounts(), 'number'));
        $this->assertSame([['holder_name' => 'BANCOLOMBIA', 'account_name' => 'CUENTA AHORROS', 'account' => '111006', 'number' => '222', 'type' => 'Ahorros']], $catalog->bankAccounts('ahorros'));
        $this->assertSame('111007', $catalog->bankAccount('333'));
        $this->assertSame('', $catalog->bankAccount('999'));
    }

    public function test_choosing_a_settlement_loads_it_as_the_screen_did(): void
    {
        $con = $this->database();

        $settlement = (new ReceiptCatalog($con))->settlement('8');

        $this->assertSame('VENTA', $settlement['concept']);
        $this->assertSame('2026-03-01', $settlement['date']);
        $this->assertSame('2026', $settlement['fiscal_year']);
        $this->assertSame(1500.0, $settlement['value']);
        $this->assertSame('900', $settlement['third_party']);
        $this->assertSame('ACME', $settlement['third_party_name']);
        $this->assertEquals([
            new ReceiptLine('01', 'SOFTWARE', '01', '1.2.1', 1000.0, 1190.0, 190.0),
            new ReceiptLine('02', 'ASESORIA', '01', '1.2.1', 500.0, 500.0, 0.0),
        ], $settlement['lines']);
        // The id is padded and used as the code to find the name; the VAT ones are told apart.
        $this->assertEquals([
            new ReceiptWithholding('07', 'RETEIVA', '15.00', 28.5, 'L'),
            new ReceiptWithholding('06', 'ESTAMPILLAS', '2.00', 20.0, 'L'),
        ], $settlement['withholdings']);
        $this->assertSame(28.5, $settlement['vat_withheld']);
        $this->assertSame(20.0, $settlement['general_withheld']);
    }

    public function test_the_lines_keep_the_vat_of_the_settlement_chosen_before(): void
    {
        $con = $this->database();

        $settlement = (new ReceiptCatalog($con))->settlement('8', [5.0]);

        $this->assertSame([5.0, 190.0], array_map(fn (ReceiptLine $line): float => $line->vat, $settlement['lines']));
        $this->assertSame([1190.0, 500.0], array_map(fn (ReceiptLine $line): float => $line->total, $settlement['lines']));
    }

    public function test_seleccione_empties_the_screen_and_dates_it_1969(): void
    {
        $con = $this->database();

        $settlement = (new ReceiptCatalog($con))->settlement('', [190.0, 0.0]);

        $this->assertSame('1969-12-31', $settlement['date']);
        $this->assertSame('', $settlement['fiscal_year']);
        $this->assertSame('', $settlement['concept']);
        $this->assertSame(0.0, $settlement['value']);
        $this->assertSame([], $settlement['lines']);
        $this->assertSame([], $settlement['withholdings']);
    }

    public function test_the_vat_tab_lists_the_lines_with_a_vat_concept_and_vat(): void
    {
        $con = $this->database();
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('03', 'ARRIENDO', 'S', 'S', '', '', 'S', '01'), ('04', 'SIN CONCEPTO', 'S', 'S', '', '', 'S', '')");

        $vat = (new ReceiptCatalog($con))->vat([
            new ReceiptLine('01', 'SOFTWARE', '01', '', 1000.0, 1190.0, 190.0),
            new ReceiptLine('03', 'ARRIENDO', '01', '', 100.0, 100.0, 0.0),
            new ReceiptLine('04', 'SIN CONCEPTO', '01', '', 100.0, 119.0, 19.0),
            new ReceiptLine('02', 'ASESORIA', '01', '', 500.0, 500.0, 7.0),
        ]);

        $this->assertSame([['code' => '01', 'name' => 'IVA GENERADO', 'percentage' => '19', 'value' => 190.0]], $vat['rows']);
        // A line whose income has no VAT concept is left out of the total.
        $this->assertSame(190.0, $vat['total']);
    }

    private function database(): mysqli
    {
        $con = $this->receiptDatabase();
        $con->query("INSERT INTO tesobienesservicios VALUES (8, 8, '2026-03-01', '2026', '900', 1500, 'VENTA', 'S', '01', '1')");
        $con->query("INSERT INTO tesobienesservicios_det (id_recaudo, ingreso, valor, estado, cc, fuente, iva, cod_iva) VALUES (8, '01', 1000, 'S', '01', '1.2.1', 190, '01'), (8, '02', 500, 'S', '01', '1.2.1', 0, '')");
        $con->query("INSERT INTO tesobienesservicios_retenciones VALUES ('6', 8, 2, 20, 'S', '', ''), ('07', 8, 15, 28.5, 'S', '', '')");
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('01', 'SOFTWARE', 'S', 'S', '', '', 'S', '01'), ('02', 'ASESORIA', 'S', 'S', '', '', 'N', '')");
        $con->query("INSERT INTO tesoretenciones (codigo, nombre, estado, retencion, iva) VALUES ('06', 'ESTAMPILLAS', 'S', '2', '0'), ('07', 'RETEIVA', 'S', '15', '1')");
        $con->query("INSERT INTO conceptoscontables VALUES ('01', 'IVA GENERADO', '4', 'IG', '19')");
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('900', 'ACME')");

        return $con;
    }
}
