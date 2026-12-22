<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use App\Pdf\Issuer;
use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use Modules\Mipg\AtencionCiudadano\Radicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionListado;
use Modules\Mipg\AtencionCiudadano\RadicacionPdf;
use Modules\Mipg\AtencionCiudadano\SelloRadicacionPdf;
use PHPUnit\Framework\TestCase;

final class RadicacionDocumentsTest extends TestCase
{
    private const array ROW = ['number' => 2026000001, 'date' => '2026-03-02', 'limit_label' => 'Sin límite', 'answered_label' => '', 'sender' => 'VECINO', 'description' => 'Queja', 'status_label' => 'Sin responder', 'light' => 'warning', 'concluded_label' => 'No concluida'];

    public function test_the_excel_lists_what_the_screen_shows(): void
    {
        $sheet = $this->listing()->spreadsheet()->getActiveSheet();

        $this->assertSame(
            ['2026000001', 'Sin límite', 'VECINO', 'Queja', 'Sin responder', 'No concluida'],
            array_map(fn (string $column): string => (string) $sheet->getCell($column.'7')->getValue(), ['A', 'C', 'E', 'F', 'G', 'H']),
        );
        $this->assertSame('Clase de proceso: Pendientes', $this->listing()->filterLabel());
    }

    public function test_the_listing_pdf(): void
    {
        $this->assertStringStartsWith('%PDF-', $this->listing()->pdf('jdoe')->Output('', 'S'));
    }

    public function test_the_report_fits_a_page_and_the_receipt_has_a_copy_for_each(): void
    {
        $this->assertSame(1, $this->pdf()->report()->getNumPages());
        $this->assertSame(2, $this->pdf()->receipt()->getNumPages());
    }

    public function test_the_stamp_is_a_page(): void
    {
        $pdf = (new SelloRadicacionPdf(new Issuer('Municipio', '1'), $this->filing()))->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    private function listing(): RadicacionListado
    {
        return new RadicacionListado(new Issuer('Municipio', '1'), ['Clase de proceso' => 'Pendientes'], [self::ROW], '02/03/2026 10:00');
    }

    private function pdf(): RadicacionPdf
    {
        return new RadicacionPdf(new Issuer('Municipio', '1'), $this->filing());
    }

    private function filing(): Radicacion
    {
        return new Radicacion(
            2026000001,
            '2026-03-02',
            '09:30:00',
            'DIAZ LUIS',
            ['code' => 3, 'name' => 'Queja', 'classification' => 'Q'],
            '2026-03-12',
            'Alumbrado',
            true,
            false,
            false,
            '2',
            'O',
            '900',
            'MARIA LOPEZ',
            'CALLE 1',
            '',
            '',
            '',
            '100',
            EstadoRadicado::of('AN', '0', '2026-03-12', '', '2026-03-10'),
            [['id' => 1, 'document' => '100', 'name' => 'PEREZ ANA', 'position' => 10, 'position_name' => 'TESORERO', 'status' => 'AN', 'kind' => 'Tarea', 'status_label' => 'Sin responder', 'assigned_date' => '', 'assigned_time' => '', 'assigned_by' => '', 'answered_date' => '', 'answered_time' => '', 'answer' => '', 'query' => '', 'process' => '', 'history' => 0, 'files' => []]],
            [['id' => 1, 'name' => 'queja.pdf']],
        );
    }
}
