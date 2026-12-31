<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use Modules\GestionHumana\Norma\ConceptoNorma;
use PHPUnit\Framework\TestCase;

final class ConceptoNormaTest extends TestCase
{
    public function test_cada_concepto_tiene_titulo_propio_y_su_porque(): void
    {
        $titulos = array_map(static fn (ConceptoNorma $concepto): string => $concepto->titulo(), ConceptoNorma::cases());

        $this->assertSame($titulos, array_unique($titulos));
        foreach (ConceptoNorma::cases() as $concepto) {
            $this->assertNotSame('', $concepto->porque());
        }
    }

    public function test_solo_los_aportes_las_horas_los_periodos_los_descuentos_la_retencion_las_novedades_la_vinculacion_la_prima_y_las_vacaciones_no_cambian_cada_anio(): void
    {
        $fijos = array_filter(ConceptoNorma::cases(), static fn (ConceptoNorma $concepto): bool => ! $concepto->cambiaCadaAnio());

        $this->assertSame(['base_fondo', 'arl', 'parafiscales', 'base_cotizacion', 'salud', 'pension', 'horas_mensuales', 'periodo_pago', 'descuentos', 'redondeo_aportes', 'retencion_pagos', 'retencion_procedimiento', 'retencion_deducciones', 'retencion_exenta', 'retencion_tope', 'retencion_tarifa', 'horas_extras', 'incapacidades', 'tipo_vinculacion', 'prima_servicios', 'cesantias', 'intereses_cesantias', 'vacaciones', 'prima_vacaciones', 'indemnizacion_vacaciones', 'retroactivos', 'aprobacion_nomina', 'certificado_laboral', 'encargo'], array_column($fijos, 'value'));
    }
}
