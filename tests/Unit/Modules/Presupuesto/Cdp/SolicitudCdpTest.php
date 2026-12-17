<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\SolicitudCdp;
use App\Pdf\Signatory;
use PHPUnit\Framework\TestCase;

final class SolicitudCdpTest extends TestCase
{
    public function test_the_amount_adds_the_items_and_the_future_years(): void
    {
        $items = [['code' => 'a', 'description' => '', 'value' => 1500.5], ['code' => 'b', 'description' => '', 'value' => 500.0]];
        $request = new SolicitudCdp('1', '', '', '2026', '', new Signatory('', ''), items: $items, futureYears: ['agreementNumber' => '', 'purpose' => '', 'total' => 1000.0, 'rows' => []]);

        $this->assertSame(2000.5, $request->itemsTotal());
        $this->assertSame(3000.5, $request->amount());
    }

    public function test_without_future_years_the_amount_is_the_items_total(): void
    {
        $request = new SolicitudCdp('1', '', '', '2026', '', new Signatory('', ''), items: [['code' => 'a', 'description' => '', 'value' => 10.0]]);

        $this->assertSame(10.0, $request->amount());
    }
}
