<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OrdenPago;

use Modules\Tesoreria\OrdenPago\OrdenPagoGuardada;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\Egreso\DisbursementTables;
use Tests\Unit\Modules\Tesoreria\Egreso\PrintTables;

final class OrdenPagoGuardadaTest extends TestCase
{
    use DisbursementTables;
    use PrintTables;

    public function test_it_reads_what_the_screen_posted(): void
    {
        $con = $this->disbursementDatabase();
        $this->createPrintTables($con);
        $con->query("UPDATE tesoordenpago SET base = 900, iva = 100, user = 'jdoe' WHERE id_orden = 50");
        $con->query('UPDATE tesoordenpago_retenciones SET base = 900 WHERE id_orden = 50');

        $order = (new OrdenPagoGuardada($this->throwawayConnection()))->find(50, null);

        $this->assertNotNull($order);
        $this->assertSame(['50', '01/02/2026', '2026', '7', 'S'], [$order->number, $order->date, $order->fiscalYear, $order->budgetRegistration, $order->status]);
        $this->assertSame([1000.0, 940.0, 60.0, 900.0, 100.0], [$order->amount, $order->amountToPay, $order->withholdingsAmount, $order->withholdingBase, $order->vat]);
        $this->assertSame(['ANA PEREZ', '900', 'HONORARIOS FEBRERO', '165', 'JANE DOE'], [$order->beneficiaryName, $order->beneficiaryDocument, $order->detail, $order->contractNumber, $order->madeBy]);
        $this->assertSame([
            ['name' => '01 - ICA', 'base' => 900.0, 'percentage' => '4.00', 'value' => 40.0],
            ['name' => '02 - ESTAMPILLA TERCEROS', 'base' => 900.0, 'percentage' => '2.00', 'value' => 20.0],
        ], $order->withholdings);
    }

    public function test_an_order_that_does_not_exist_is_null(): void
    {
        $this->disbursementDatabase();
        $saved = new OrdenPagoGuardada($this->throwawayConnection());

        $this->assertNull($saved->find(999, null));
        $this->assertNull($saved->date(999));
        $this->assertSame('2026-02-01', $saved->date(50));
    }
}
