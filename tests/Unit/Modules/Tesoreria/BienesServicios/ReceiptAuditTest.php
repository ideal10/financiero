<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use Modules\Tesoreria\BienesServicios\Receipt;
use Modules\Tesoreria\BienesServicios\ReceiptAudit;
use Modules\Tesoreria\BienesServicios\ReceiptLine;
use Modules\Tesoreria\BienesServicios\ReceiptWithholding;
use PHPUnit\Framework\TestCase;

final class ReceiptAuditTest extends TestCase
{
    public function test_the_creation_lists_the_header_the_lines_the_withholdings_and_the_vat(): void
    {
        $receipt = new Receipt(
            '2026-03-10',
            'banco',
            '123-45',
            '8',
            'Venta software',
            '900',
            1000.0,
            [new ReceiptLine('01', 'SOFTWARE', '01', '1.2.1', 1000.0, 1190.0, 190.0)],
            [new ReceiptWithholding('06', 'ESTAMPILLAS', '2.00', 20.0, 'L'), new ReceiptWithholding('07', '07 - ICA', '1', 5.0, 'N')],
            0.0,
            20.0,
        );

        $entry = ReceiptAudit::created(new AuditContext(4, 1930, 1, '10.0.0.1', '2026-03-10 09:30:00'), 5, $receipt, '111005', [['code' => '01', 'name' => 'IVA GENERADO', 'percentage' => '19', 'value' => 190.0]], 190.0);
        $detail = json_decode($entry->detail->toJson(), true);

        $this->assertSame([AuditAction::Create, 'Ingreso bienes y servicios', '5'], [$entry->action, $entry->functionName, $entry->reference]);
        $this->assertSame([
            'Recibo|5', 'Fecha|10/03/2026', 'Vigencia|2026', 'Recaudado en|Banco', 'Cuenta|111005', 'Liquidación|8', 'Contribuyente|900',
            'Concepto|Venta software', 'Valor|$1,000.00', 'Retenciones|$25.00', 'IVA|$190.00', 'Neto a pagar|$1,165.00',
        ], $detail['cabecera']);
        $this->assertSame([
            'Ingreso|01 - SOFTWARE|01|1.2.1||$1,190.00',
            'Retención liquidación|06 - ESTAMPILLAS|||2.00%|$20.00',
            'Retención agregada|07 - ICA|||1%|$5.00',
            'IVA|01 - IVA GENERADO|||19%|$190.00',
        ], $detail['detalle']['contenido']);
    }
}
