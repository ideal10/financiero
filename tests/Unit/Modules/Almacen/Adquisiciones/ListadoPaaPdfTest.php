<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use App\Pdf\Issuer;
use Modules\Almacen\Adquisiciones\ListadoPaa;
use Modules\Almacen\Adquisiciones\ListadoPaaPdf;
use PHPUnit\Framework\TestCase;

final class ListadoPaaPdfTest extends TestCase
{
    public function test_it_lays_out_the_list_on_landscape_pages(): void
    {
        $rows = array_fill(0, 60, ['codigo' => '12', 'descripcion' => 'Prestación de servicios profesionales de apoyo a la gestión de la secretaría de planeación', 'fecha' => '2026-02-01', 'duracion_estimada' => 3, 'dias' => 15, 'nombre_modalidad' => 'Contratación directa', 'nombre_fuente' => 'SGP libre inversión', 'valor_estimado' => 1500000, 'valor_vigencia' => 1000000, 'contacto_respon' => 'SECRETARIA DE PLANEACION']);
        $pdf = (new ListadoPaaPdf(new Issuer('Municipio', '1'), ListadoPaa::fromScreen($rows), '05/12/2026', null, 'jdoe', '10.0.0.1', '05/12/2026 10:30'))->build();

        $pdf->render();

        $this->assertGreaterThan($pdf->getPageHeight(), $pdf->getPageWidth());
        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_it_renders_an_empty_list(): void
    {
        $pdf = (new ListadoPaaPdf(new Issuer('', ''), new ListadoPaa([]), '', '/nonexistent/logo.jpg'))->build();

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }
}
