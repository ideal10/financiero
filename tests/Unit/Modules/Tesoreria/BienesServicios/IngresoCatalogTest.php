<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\IngresoCatalog;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use Modules\Tesoreria\BienesServicios\InvalidIngreso;
use Modules\Tesoreria\BienesServicios\RetencionIngreso;
use PHPUnit\Framework\TestCase;

final class IngresoCatalogTest extends TestCase
{
    use IngresoTables;

    public function test_the_next_numbers_follow_the_highest_ones(): void
    {
        $catalog = new IngresoCatalog($this->collectionDatabase());

        $this->assertSame(5, $catalog->nextNumber());
        $this->assertSame(13, $catalog->nextLineId());
    }

    public function test_the_cash_account_is_the_last_parameters_row(): void
    {
        $con = $this->collectionDatabase();
        $con->query("INSERT INTO tesoparametros (cuentacaja) VALUES ('110502')");
        $catalog = new IngresoCatalog($con);

        $this->assertSame('110502', $catalog->cashAccount());
        $this->assertSame(['key' => '110502', 'number' => '', 'name' => 'Caja', 'account' => '110502', 'account_name' => ''], $catalog->cash());

        $con->query("UPDATE tesoparametros SET cuentacaja = ''");
        $this->assertNull($catalog->cash());
    }

    public function test_only_the_active_bank_accounts_are_offered(): void
    {
        $catalog = new IngresoCatalog($this->collectionDatabase());

        $this->assertSame(['123-45', '222'], array_column($catalog->activeBankAccounts(), 'number'));
        $this->assertSame(['key' => '111006', 'number' => '222', 'name' => 'BANCO AGRARIO', 'account' => '111006', 'account_name' => 'AGRARIO AHORROS', 'holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'type' => 'Ahorros'], $catalog->activeBankAccount('111006'));
        $this->assertNull($catalog->activeBankAccount('111007'));
        $this->assertNull($catalog->activeBankAccount('999'));
    }

    public function test_the_lookups_of_the_cash_receipt_keep_their_shape(): void
    {
        $catalog = new IngresoCatalog($this->collectionDatabase());

        $this->assertSame([['holder' => '800', 'holder_name' => 'BANCO AGRARIO', 'account_name' => 'AGRARIO CORRIENTE', 'account' => '111005', 'number' => '123-45', 'type' => 'Corriente']], $catalog->bankAccounts('123'));
        $this->assertSame('111006', $catalog->bankAccount('222'));
        // Por número, también las inactivas.
        $this->assertSame('111007', $catalog->bankAccount('333'));
        $this->assertSame('', $catalog->bankAccount('no'));
    }

    public function test_a_settlement_brings_its_incomes_and_its_withholdings(): void
    {
        $con = $this->collectionDatabase();
        $this->settlement($con, 9, [['01', 1000, 190], ['02', 500, 0]]);
        // El id de la retención no es su código.
        $con->query("INSERT INTO tesoretenciones (id, codigo, nombre, estado, retencion, iva) VALUES (6, '26', 'ESTAMPILLAS', 'S', '2', '0'), (7, '06', 'RETEIVA', 'S', '15', '1')");
        $con->query("INSERT INTO tesobienesservicios_retenciones VALUES ('6', 9, 2, 20, 'S', '', ''), ('07', 9, 15, 28.5, 'S', '', '')");
        $catalog = new IngresoCatalog($con);

        $settlement = $catalog->settlement(9);

        $this->assertNotNull($settlement);
        $this->assertSame(['Venta', '2026-03-01', '900', 'ACME', 'S', null, 1500.0], [$settlement->concept, $settlement->date, $settlement->thirdParty, $settlement->thirdPartyName, $settlement->status, $settlement->collection, $settlement->value]);
        $this->assertEquals([
            new IngresoLine('01', 'Software', '01', '1.2.1', 1000.0, 1190.0, 190.0),
            new IngresoLine('02', 'Asesoria', '01', '1.2.1', 500.0, 500.0, 0.0),
        ], $settlement->lines);
        $this->assertEquals([
            new RetencionIngreso('06', 'RETEIVA', '15.00', 28.5, 'L'),
            new RetencionIngreso('26', 'ESTAMPILLAS', '2.00', 20.0, 'L'),
        ], $settlement->withholdings);
        $this->assertSame([28.5, 20.0, 190.0], [$settlement->vatWithheld, $settlement->generalWithheld, $settlement->vatTotal()]);
        $this->assertNull($catalog->settlement(99));
    }

    public function test_only_an_active_receipt_collects_the_settlement(): void
    {
        $con = $this->collectionDatabase();
        $con->query("INSERT INTO teso_ingreso_bienes_servicios VALUES (5, '2026-03-02', 2026, 8, '', '111005', '', '900', 1, 0, 0, 1, 'N', '201')");
        $catalog = new IngresoCatalog($con);
        $this->assertNull($catalog->settlement(8)?->collection);

        $con->query("INSERT INTO teso_ingreso_bienes_servicios VALUES (6, '2026-03-02', 2026, 8, '', '111005', '', '900', 1, 0, 0, 1, 'S', '201')");
        $this->assertSame(6, $catalog->settlement(8)?->collection);
    }

    public function test_an_added_withholding_takes_its_code_and_name_from_the_settings(): void
    {
        $catalog = new IngresoCatalog($this->collectionDatabase());
        $ica = ['id' => '3', 'percentage' => '1', 'value' => 5.0];

        $this->assertEquals([new RetencionIngreso('07', '07 - ICA', '1', 5.0, 'N')], $catalog->addedWithholdings([$ica]));

        $this->expectException(InvalidIngreso::class);
        $this->expectExceptionMessage('La retención 07 - ICA está repetida.');
        $catalog->addedWithholdings([$ica, $ica]);
    }

    public function test_the_vat_lists_the_lines_with_a_vat_concept_and_vat(): void
    {
        $con = $this->collectionDatabase();
        $con->query("INSERT INTO tesoingresos_ventas VALUES ('03', 'ARRIENDO', 'S', 'S', '', '', 'S', '01'), ('04', 'SIN CONCEPTO', 'S', 'S', '', '', 'S', '')");

        $vat = (new IngresoCatalog($con))->vat([
            new IngresoLine('01', 'Software', '01', '', 1000.0, 1190.0, 190.0),
            new IngresoLine('03', 'ARRIENDO', '01', '', 100.0, 100.0, 0.0),
            new IngresoLine('04', 'SIN CONCEPTO', '01', '', 100.0, 119.0, 19.0),
            new IngresoLine('02', 'Asesoria', '01', '', 500.0, 500.0, 7.0),
        ]);

        $this->assertSame([['code' => '01', 'name' => 'Iva generado', 'percentage' => '19', 'value' => 190.0]], $vat['rows']);
        // Una línea cuyo ingreso no tiene concepto de IVA no entra en el total.
        $this->assertSame(190.0, $vat['total']);
    }
}
