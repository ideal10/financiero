<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\CertificadoRetencion;

use App\Pdf\Issuer;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionDetail;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionPdf;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionSearch;
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionSpreadsheet;
use Modules\Tesoreria\CertificadoRetencion\ConsultaRetenciones;
use Modules\Tesoreria\CertificadoRetencion\RetencionDocumento;
use Modules\Tesoreria\CertificadoRetencion\RetencionesPracticadas;
use Modules\Tesoreria\CertificadoRetencion\RetencionesSpreadsheet;
use Modules\Tesoreria\CertificadoRetencion\TipoRetencion;
use PHPUnit\Framework\TestCase;

final class CertificadoRetencionPrintTest extends TestCase
{
    public function test_every_type_fits_one_page(): void
    {
        foreach (TipoRetencion::cases() as $type) {
            $pdf = $this->pdf($type)->render();
            $this->assertSame(1, $pdf->getNumPages());
            $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
        }
    }

    public function test_an_annulled_one_carries_the_watermark(): void
    {
        $this->assertGreaterThan(strlen($this->pdf(TipoRetencion::Nacional)->render()->Output('', 'S')), strlen($this->pdf(TipoRetencion::Nacional, 'N')->render()->Output('', 'S')));
    }

    public function test_only_the_national_one_speaks_of_the_dian(): void
    {
        $legends = static fn (TipoRetencion $type): string => implode(' ', $type->legends('MUNICIPIO', 'CUBARRAL', '2026'));

        foreach (['artículo 381', 'DIAN) en CUBARRAL', 'año gravable 2026', 'No requiere firma autógrafa'] as $text) {
            $this->assertStringContainsString($text, $legends(TipoRetencion::Nacional));
        }
        foreach ([TipoRetencion::Departamental, TipoRetencion::Municipal] as $type) {
            $this->assertStringNotContainsString('DIAN', $legends($type));
            $this->assertStringNotContainsString('381', $legends($type));
        }
    }

    public function test_a_period_of_several_years_names_them(): void
    {
        $this->assertSame('2024, 2025 y 2026', $this->detail(TipoRetencion::Nacional, 'S', '2024-06-01')->fiscalYear());
    }

    public function test_the_sheet_of_one_groups_its_documents_by_retention(): void
    {
        $certificate = $this->detail(TipoRetencion::Nacional);
        $sheet = (new RetencionesSpreadsheet(new Issuer('MUNICIPIO', '1'), 'Certificado de retención 7', '900 ASEO', $certificate->request, $certificate->withheld, '27/12/2026 10:30'))->build()->getActiveSheet();
        $rows = $sheet->rangeToArray('A7:G13', null, false, true);

        $this->assertSame('08 - SERVICIOS', $rows[0][0]);
        $this->assertSame(['Obligación', '10', '10', '10/03/2026', '=1+1', '1,000.00', '40.00'], $rows[1]);
        $this->assertSame(['Egreso no presupuestal', '7'], array_slice($rows[2], 0, 2));
        $this->assertSame(['1,200.00', '48.00'], array_slice($rows[3], 5));
        $this->assertSame('14 - IVA', $rows[4][0]);
        // Un texto que empieza por = no es una fórmula.
        $this->assertSame('s', $sheet->getCell('E8')->getDataType());
        $this->assertSame(76.5, $sheet->getCell('G14')->getValue());
    }

    public function test_the_history_sheet_leaves_the_annulled_ones_out_of_the_total(): void
    {
        $row = ['number' => 7, 'date' => '2026-12-27', 'type_label' => 'Nacional', 'third_party' => '0900', 'third_party_name' => 'ASEO', 'from' => '2026-01-01', 'until' => '2026-12-27', 'value' => 76.5, 'user' => 'ANA', 'status' => 'S', 'status_label' => 'Vigente'];
        $sheet = (new CertificadoRetencionSpreadsheet(new Issuer('MUNICIPIO', '1'), new CertificadoRetencionSearch(), [$row, [...$row, 'number' => 6, 'status' => 'N', 'status_label' => 'Anulado']], '27/12/2026 10:30'))->build()->getActiveSheet();

        $this->assertSame(['7', '27/12/2026', 'Nacional', '0900', 'ASEO', '01/01/2026', '27/12/2026', '76.50', 'ANA', 'Vigente'], $sheet->rangeToArray('A7:J7', null, false, true)[0]);
        $this->assertSame('TOTAL 1 CERTIFICADO', $sheet->getCell('A9')->getValue());
        $this->assertSame(76.5, $sheet->getCell('H9')->getValue());
        $this->assertSame('1 certificado anulado, fuera del total', $sheet->getCell('A10')->getValue());
    }

    public function test_the_filters_in_words(): void
    {
        $this->assertStringContainsString('Municipal', (new CertificadoRetencionSearch(type: 'M'))->label());
        $this->assertStringNotContainsString('Municipal', (new CertificadoRetencionSearch(number: 7, type: 'M'))->label());
        $this->assertStringNotContainsString('2026', (new CertificadoRetencionSearch(dateFrom: '2026-01-01', order: 10))->label());
    }

    private function pdf(TipoRetencion $type, string $status = 'S'): CertificadoRetencionPdf
    {
        return new CertificadoRetencionPdf(new Issuer('Municipio', '1'), $this->detail($type, $status), null, 'jdoe', '10.0.0.1', dirname(__DIR__, 5).'/assets/img/anulado.png');
    }

    private function detail(TipoRetencion $type, string $status = 'S', string $from = '2026-01-01'): CertificadoRetencionDetail
    {
        return new CertificadoRetencionDetail(7, '2026-12-27', $status, new ConsultaRetenciones('900', $type, $from, '2026-12-27'), '3', 'ASEO S.A.S.', 'CUBARRAL', 'ANA', new RetencionesPracticadas([
            new RetencionDocumento(RetencionDocumento::OBLIGACION, 10, 10, '2026-03-10', '=1+1', '08', 'SERVICIOS', 1000.0, 40.0),
            new RetencionDocumento(RetencionDocumento::OBLIGACION, 10, 10, '2026-03-10', 'ASEO', '14', 'IVA', 190.0, 28.5),
            new RetencionDocumento(RetencionDocumento::EGRESO_NO_PRESUPUESTAL, 7, 0, '2026-06-01', 'DEVOLUCION', '08', 'SERVICIOS', 200.0, 8.0),
        ]));
    }
}
