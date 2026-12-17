<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Egreso;

use App\Pdf\Issuer;
use Modules\Tesoreria\Egreso\DisbursementList;
use Modules\Tesoreria\Egreso\DisbursementListPdf;
use PHPUnit\Framework\TestCase;

final class DisbursementListPdfTest extends TestCase
{
    public function test_it_lays_out_the_list_on_landscape_pages(): void
    {
        $rows = array_fill(0, 60, ['id_egreso' => '1', 'id_orden' => '2', 'nombre' => 'NURY ROMERO', 'fecha' => '2026-11-11', 'valortotal' => 1000, 'concepto' => 'Tercer pago CPS 165', 'pago' => 'transferencia', 'estado' => 'S']);
        $pdf = (new DisbursementListPdf(new Issuer('Municipio', '1'), DisbursementList::fromScreen($rows), '05/12/2026', null, 'jdoe', '10.0.0.1', '05/12/2026 10:30'))->build();

        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_list(): void
    {
        $pdf = (new DisbursementListPdf(new Issuer('', ''), new DisbursementList([]), '', '/nonexistent/logo.jpg'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
