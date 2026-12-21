<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use PHPUnit\Framework\TestCase;

/**
 * Las columnas calculadas y la alerta (fila en amarillo) de la ejecución.
 */
final class ValoresEjecucionTest extends TestCase
{
    public function test_el_definitivo_y_los_saldos_salen_de_las_columnas(): void
    {
        $valores = new ValoresEjecucion(1000, 200, 50, 30, 80, 900, 700, 600, 450);

        $this->assertSame(1100.0, $valores->definitivo());
        $this->assertSame(200.0, $valores->saldo());
        $this->assertSame(400.0, $valores->saldoPorComprometer());
        $this->assertSame(100.0, $valores->compromisosEnEjecucion());
        $this->assertSame(150.0, $valores->cuentasPorPagar());
        $this->assertSame(1100.0, $valores->completos()['definitivo']);
        $this->assertFalse($valores->alerta());
    }

    public function test_con_y_mas_suman_a_dos_decimales(): void
    {
        $valores = (new ValoresEjecucion())->con('cdp', 0.1)->con('cdp', 0.2)->con('inicial', 10);

        $this->assertSame(0.3, $valores->cdp);
        $this->assertSame(10.3, $valores->mas(new ValoresEjecucion(inicial: 0.3))->inicial);
        $this->assertFalse($valores->vacio());
        $this->assertTrue((new ValoresEjecucion())->vacio());
    }

    /**
     * Como colorFila1 de la legacy: saldo negativo, cdp < rp, rp < cxp o cxp < egreso.
     */
    public function test_la_alerta_es_la_de_la_legacy(): void
    {
        $this->assertTrue((new ValoresEjecucion(inicial: 100, cdp: 150, rp: 150, cxp: 150, egreso: 150))->alerta());
        $this->assertTrue((new ValoresEjecucion(inicial: 100, cdp: 50, rp: 60))->alerta());
        $this->assertTrue((new ValoresEjecucion(inicial: 100, cdp: 50, rp: 50, cxp: 60))->alerta());
        $this->assertTrue((new ValoresEjecucion(inicial: 100, cdp: 50, rp: 50, cxp: 50, egreso: 60))->alerta());
        $this->assertFalse((new ValoresEjecucion(inicial: 100, cdp: 100, rp: 100, cxp: 100, egreso: 100))->alerta());
    }
}
