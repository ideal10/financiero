<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Documentos;

use Modules\Planeacion\Documentos\Componente;
use Modules\Planeacion\Documentos\VigenciasFuturas;
use PHPUnit\Framework\TestCase;

final class ComponenteTest extends TestCase
{
    public function test_lee_el_proyecto_con_sus_indicadores_metas_y_fuentes(): void
    {
        $componente = Componente::fromRow(DocumentosDePrueba::solicitud()['detalle'][0]);

        $this->assertSame('41 - INCLUSIÓN SOCIAL', $componente->sector);
        $this->assertSame('41.04 - Atención integral', $componente->programa);
        $indicador = $componente->indicadores[0];
        $this->assertSame('41.04.008.00', $indicador['codigo']);
        $this->assertSame(['Atender', 'Alimentar'], $indicador['actividades']);
        $this->assertSame(['120', '45.5'], [$indicador['metas'][0]['programada'], $indicador['metas'][0]['certificada']]);
        $this->assertSame(['codigo' => '1.3.3', 'nombre' => 'Estampillas', 'medioPago' => 'CSF', 'valor' => 77113095.0], $indicador['metas'][0]['fuentes'][0]);
    }

    public function test_hay_vigencias_futuras_solo_si_comprometen_valor(): void
    {
        $this->assertNull(VigenciasFuturas::fromSolicitud(DocumentosDePrueba::solicitud()));

        $futuras = VigenciasFuturas::fromSolicitud(DocumentosDePrueba::solicitud(futuras: 500));
        $this->assertSame(['008', 500.0, '2027'], [$futuras?->acuerdo, $futuras?->total, $futuras?->filas[0]['vigencia']]);
    }
}
