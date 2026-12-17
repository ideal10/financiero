<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use Modules\Presupuesto\Cdp\CertificadoCdp;
use App\Pdf\Signatory;
use PHPUnit\Framework\TestCase;

final class CertificadoCdpTest extends TestCase
{
    public function test_the_certifier_position_heads_the_statement(): void
    {
        $certificate = new CertificadoCdp('1', '', '', '2026', 0.0, new Signatory('ANA', 'SECRETARIA DE HACIENDA'));

        $this->assertSame('SECRETARIA DE HACIENDA', $certificate->certifyingPosition());
    }

    public function test_without_a_certifier_the_budget_head_certifies(): void
    {
        $certificate = new CertificadoCdp('1', '', '', '2026', 0.0, new Signatory('', ''));

        $this->assertSame('JEFE DE PRESUPUESTO', $certificate->certifyingPosition());
    }

    public function test_the_items_total_adds_every_item(): void
    {
        $certificate = new CertificadoCdp('1', '', '', '2026', 0.0, new Signatory('', ''), items: [
            ['code' => 'a', 'description' => '', 'value' => 1500.5],
            ['code' => 'b', 'description' => '', 'value' => 500.0],
        ]);

        $this->assertSame(2000.5, $certificate->itemsTotal());
    }
}
