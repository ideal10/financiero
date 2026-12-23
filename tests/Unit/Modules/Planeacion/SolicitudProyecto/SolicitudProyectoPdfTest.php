<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\SolicitudProyecto;

use App\Pdf\Issuer;
use App\Pdf\Signatory;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyecto;
use Modules\Planeacion\SolicitudProyecto\SolicitudProyectoPdf;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Planeacion\Documentos\DocumentosDePrueba;

final class SolicitudProyectoPdfTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $fila
     * @param  list<Signatory>  $firmantes
     */
    private static function pdf(array $fila, array $firmantes = []): SolicitudProyectoPdf
    {
        $pdf = new SolicitudProyectoPdf(new Issuer('Municipio', '1'), SolicitudProyecto::fromRow($fila), hechoPor: 'ANA RUIZ', selloAnulado: dirname(__DIR__, 5).'/assets/img/anulado.png', firmantes: $firmantes);
        $pdf->setCompression(false);

        return $pdf->render();
    }

    public function test_imprime_la_solicitud_con_quien_la_firma(): void
    {
        $pdf = self::pdf(DocumentosDePrueba::solicitud(futuras: 209716275), [new Signatory('GLADYS CUTIVA', 'SECRETARIA DE DESARROLLO')]);

        $this->assertSame(1, $pdf->getNumPages());
        $texto = $pdf->Output('', 'S');
        foreach (['GLADYS CUTIVA', 'SECRETARIA DE DESARROLLO', 'ANA RUIZ', '$77,113,095.00', '$209,716,275.00', '29/01/2027', 'octubre del 2026', 'Valor solicitado'] as $esperado) {
            $this->assertStringContainsString($esperado === 'Valor solicitado' ? mb_strtoupper($esperado) : $esperado, $texto);
        }
    }

    public function test_reparte_muchos_proyectos_en_varias_paginas_y_admite_la_anulada(): void
    {
        $pdf = self::pdf(DocumentosDePrueba::solicitud('N', 8));

        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringContainsString('Componente 8', $pdf->Output('', 'S'));
    }
}
