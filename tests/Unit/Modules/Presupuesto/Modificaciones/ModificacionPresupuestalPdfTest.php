<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\ModificacionPresupuestal;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestalLine;
use Modules\Presupuesto\Modificaciones\ModificacionPresupuestalPdf;
use App\Pdf\Signatory;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class ModificacionPresupuestalPdfTest extends TestCase
{
    public function test_it_renders_a_one_page_certificate(): void
    {
        $pdf = $this->pdf($this->modification(ModificacionPresupuestal::ADDITION, 6, 1));

        $pdf->render();

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }

    public function test_long_tables_and_many_signatures_flow_onto_more_pages(): void
    {
        $pdf = $this->pdf($this->modification(ModificacionPresupuestal::TRANSFER, 60, 5));

        $pdf->render();

        $this->assertGreaterThan(2, $pdf->getNumPages());
    }

    public function test_the_reason_for_unbalanced_sources_goes_under_the_source_control(): void
    {
        $text = function (string $justification, bool $balanced): string {
            $base = $this->modification(ModificacionPresupuestal::TRANSFER, $balanced ? 2 : 1, 2);
            $modification = new ModificacionPresupuestal(
                $base->title,
                $base->number,
                $base->date,
                $base->fiscalYear,
                $base->kind,
                $base->administrativeAct,
                $base->amount,
                $base->lines,
                $base->signatories,
                $justification,
            );
            $pdf = $this->pdf($modification);
            $pdf->setCompression(false);

            return $pdf->render()->Output('', 'S');
        };

        $this->assertStringContainsString('Lo ordena el acuerdo', $text('Lo ordena el acuerdo', balanced: false));
        $this->assertStringContainsString('(DESCUADRADAS)', $text('Lo ordena el acuerdo', balanced: false));
        $this->assertStringNotContainsString('(DESCUADRADAS)', $text('', balanced: false));
        $this->assertStringNotContainsString('(DESCUADRADAS)', $text('Lo ordena el acuerdo', balanced: true), 'Si las fuentes ya cuadran no se muestra.');
    }

    public function test_it_renders_without_lines_signatures_logo_or_contact_details(): void
    {
        $modification = new ModificacionPresupuestal('', '', '', '', ModificacionPresupuestal::REDUCTION, '', 0.0, []);
        $pdf = new ModificacionPresupuestalPdf(new Issuer('', ''), $modification, '/nonexistent/logo.jpg');

        $this->assertStringStartsWith('%PDF-', $pdf->render()->Output('', 'S'));
    }

    private function pdf(ModificacionPresupuestal $modification): ModificacionPresupuestalPdf
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000', 'Calle 1', '3000000000', 'www.prueba.gov.co', 'hacienda@prueba.gov.co');

        return new ModificacionPresupuestalPdf($issuer, $modification, null, 'jdoe', '10.0.0.1');
    }

    private function modification(string $kind, int $lineCount, int $signatoryCount): ModificacionPresupuestal
    {
        $lines = [];
        for ($index = 0; $index < $lineCount; $index++) {
            $lines[] = new ModificacionPresupuestalLine(
                '2.3.2.02.02.009-1.2.1.0.00-CSF-'.$index,
                'Servicios para la comunidad, sociales y personales del municipio',
                '1.2.1.0.00',
                'Ingresos corrientes de libre destinación',
                $index % 2 === 0 ? 1500000.0 : 0.0,
                $index % 2 === 0 ? 0.0 : 1500000.0,
            );
        }

        $signatories = [];
        for ($index = 0; $index < $signatoryCount; $index++) {
            $signatories[] = new Signatory("Firmante {$index}", 'Secretario de Hacienda');
        }

        return new ModificacionPresupuestal(
            'CERTIFICADO DE TRASLADO PRESUPUESTAL',
            '15',
            '02/03/2026',
            '2026',
            $kind,
            'Acuerdo 004 de 2026 por medio del cual se modifica el presupuesto de rentas y gastos.',
            30000000.0,
            $lines,
            $signatories,
        );
    }
}
