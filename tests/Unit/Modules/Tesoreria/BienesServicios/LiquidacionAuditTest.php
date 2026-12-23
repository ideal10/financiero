<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use Modules\Tesoreria\BienesServicios\Liquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionAudit;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use PHPUnit\Framework\TestCase;

final class LiquidacionAuditTest extends TestCase
{
    public function test_the_creation_lists_the_header_the_lines_and_the_withholdings(): void
    {
        $settlement = new Liquidacion(
            '2026-03-10',
            '2026',
            '1',
            '01',
            'venta',
            '900',
            [LiquidacionLine::calculate('01', 'Software', '02', '1.2.1', '1,190', '01', '03', '1', true, ['percentage' => '19', 'name' => 'IVA'])],
            [new RetencionLiquidacion('09', '09 - SERVICIOS 4%', '4', 40.0)],
        );

        $entry = LiquidacionAudit::created($this->context(), 8, $settlement);
        $detail = json_decode($entry->detail->toJson(), true);

        $this->assertSame([AuditAction::Create, 'Liquidación bienes y servicios', '8'], [$entry->action, $entry->functionName, $entry->reference]);
        $this->assertSame(['Liquidación|8', 'Fecha|10/03/2026', 'Vigencia|2026', 'Causación contable|Si', 'Centro de costo|01', 'Contribuyente|900', 'Concepto|VENTA', 'Total|$1,190.00'], $detail['cabecera']);
        $this->assertSame([
            'Ingreso|01 - Software|02|1.2.1|$1,000.00|$190.00|$1,190.00',
            'Retención|09 - SERVICIOS 4%|||4%||$40.00',
        ], $detail['detalle']['contenido']);
    }

    public function test_the_annulment_names_the_settlement_it_annulled(): void
    {
        $entry = LiquidacionAudit::annulled($this->context(), '3', ['date' => '2026-03-20', 'third_party' => '900 - ANA PEREZ', 'concept' => 'VENTA', 'total' => '1500'], true);

        $this->assertSame([AuditAction::Annul, '3'], [$entry->action, $entry->reference]);
        $this->assertSame(
            ['Liquidación|3', 'Fecha|20/03/2026', 'Contribuyente|900 - ANA PEREZ', 'Concepto|VENTA', 'Valor|$1,500.00', 'Estado|Activa → Anulada', 'Comprobante contable|41 - 3: Activo → Anulado'],
            json_decode($entry->detail->toJson(), true)['cabecera'],
        );
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 1922, 1, '10.0.0.1', '2026-03-10 09:30:00');
    }
}
