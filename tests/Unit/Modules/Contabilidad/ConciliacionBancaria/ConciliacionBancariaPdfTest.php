<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ConciliacionBancaria;

use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaLine;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaPdf;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaStatus;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ConciliacionBancariaPdfTest extends TestCase
{
    public function test_it_lays_out_the_rows_on_landscape_pages(): void
    {
        $lines = array_fill(0, 60, new ConciliacionBancariaLine('111005001', 'BANCO DE BOGOTA CTA CTE 123-456', 1500.0, 1498.5, 1.5, 1500.0, ConciliacionBancariaStatus::InProgress));
        $pdf = (new ConciliacionBancariaPdf(new Issuer('Municipio', '1'), $lines, new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), null, 'jdoe', '10.0.0.1', '11/12/2026 10:30'))->build();

        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_report(): void
    {
        $pdf = (new ConciliacionBancariaPdf(new Issuer('', ''), [], new ConciliacionBancariaCriteria('2026-10-01', '2026-10-31'), '/nonexistent/logo.jpg'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
