<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Tesoreria\BienesServicios\Ingreso;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use Modules\Tesoreria\BienesServicios\RetencionIngreso;
use PHPUnit\Framework\TestCase;

final class IngresoTest extends TestCase
{
    public function test_the_totals_follow_the_legacy_screen(): void
    {
        $receipt = new Ingreso('2026-03-10', 'caja', '110505', 8, 'Venta', '900', 1190.0, [new IngresoLine('01', 'SOFTWARE', '01', '1.2.1', 1000.0, 1190.0, 190.0)], [
            new RetencionIngreso('06', 'ESTAMPILLAS', '2', 20.0, 'L'),
            new RetencionIngreso('07', '07 - ICA', '1', 5.0, 'N'),
            new RetencionIngreso('08', '08 - OTRA', '1', 3.0, 'N'),
        ], 0.0, 20.0);

        $this->assertSame('2026', $receipt->fiscalYear());
        $this->assertSame(28.0, $receipt->withheldTotal());
        $this->assertSame(8.0, $receipt->addedWithheld());
        $this->assertSame(1352.0, $receipt->netValue(190.0));
    }
}
