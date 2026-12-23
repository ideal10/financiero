<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\CertificadoProyecto;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyectoPdf;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\Documentos\DocumentosDePrueba;

final class CertificadoProyectoPdfTest extends TestCase
{
    public function test_declara_con_el_firmante_o_con_el_espacio_en_blanco(): void
    {
        $certificado = CertificadoProyecto::fromRow(DocumentosDePrueba::certificado());

        $this->assertStringStartsWith('El (La) suscrito(a) ANA RUIZ, en calidad de SECRETARIA del Municipio certifica a solicitud de DESARROLLO SOCIAL', $certificado->declaracion('ANA RUIZ', 'SECRETARIA', 'Municipio'));
        $this->assertStringContainsString('____, en calidad de profesional del banco de programa de proyectos', $certificado->declaracion('', '', 'Municipio'));
    }

    public function test_imprime_el_certificado_con_su_firmante(): void
    {
        $pdf = new CertificadoProyectoPdf(new Issuer('Municipio', '1'), CertificadoProyecto::fromRow(DocumentosDePrueba::certificado()), firmantes: [new Signatory('ANA RUIZ', 'SECRETARIA')]);
        $pdf->setCompression(false);

        $this->assertSame(1, $pdf->render()->getNumPages());
        $texto = $pdf->Output('', 'S');
        foreach (['ANA RUIZ', 'Hecho por: ANA RUIZ', '16/12/2026', '01/10/2026', '45.5', 'TOTAL GENERAL', 'Profesional Universitario', 'diciembre del 2026'] as $esperado) {
            $this->assertStringContainsString($esperado, $texto);
        }
    }

    public function test_imprime_el_anulado_en_varias_paginas_sin_firmante(): void
    {
        $pdf = new CertificadoProyectoPdf(new Issuer('', ''), CertificadoProyecto::fromRow(DocumentosDePrueba::certificado('N', 8)), selloAnulado: dirname(__DIR__, 5).'/assets/img/anulado.png');

        $this->assertGreaterThan(1, $pdf->render()->getNumPages());
        $this->assertStringStartsWith('%PDF-', $pdf->Output('', 'S'));
    }
}
