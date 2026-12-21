<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use Modules\Presupuesto\EjecucionGastos\ClasificadorRubros;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use PHPUnit\Framework\TestCase;

/**
 * El filtro por clasificador, con los dos formatos de `rubros`.
 */
final class ClasificadorRubrosTest extends TestCase
{
    public function test_el_formato_de_la_pantalla_de_clasificadores_compara_todo_el_rubro(): void
    {
        $clasificador = ClasificadorRubros::desde([
            '2.1.1.01-01-1.2.1-16-1-CSF',
            '459903100-B1-1.3.2-16-1-SSF',
            '459903200-B2-META7-1.2.1-21-1-CSF',
        ]);

        $this->assertTrue($clasificador->incluye(Movimiento::funcionamiento('cdp', 1, '2.1.1.01-01', '1.2.1', '16', '1', 'CSF')));
        $this->assertFalse($clasificador->incluye(Movimiento::funcionamiento('cdp', 1, '2.1.1.01', '1.2.1', '16', '1', 'CSF')));
        $this->assertFalse($clasificador->incluye(Movimiento::funcionamiento('cdp', 1, '2.1.1.01-01', '1.2.1', '21', '1', 'CSF')));
        $this->assertTrue($clasificador->incluye(Movimiento::inversion('cdp', 1, '459903100', 'B1', '1.3.2', '16', '1', 'SSF')));
        $this->assertFalse($clasificador->incluye(Movimiento::inversion('cdp', 1, '459903100', 'B1', '1.3.2', '16', '1', 'CSF')));
        $this->assertTrue($clasificador->incluye(Movimiento::inversion('rp', 1, '459903200', 'B2', '1.2.1', '21', '1', 'CSF')));
    }

    /**
     * El formato viejo que comparaba la legacy: cuenta-fuente y programático-bpin-fuente.
     */
    public function test_el_formato_viejo_compara_solo_sus_partes(): void
    {
        $clasificador = ClasificadorRubros::desde(['2.1.1.01-1.2.1', '459903100-B1-1.3.2', '']);

        $this->assertTrue($clasificador->incluye(Movimiento::funcionamiento('inicial', 1, '2.1.1.01', '1.2.1', '16', '1', 'CSF')));
        $this->assertTrue($clasificador->incluye(Movimiento::funcionamiento('inicial', 1, '2.1.1.01', '1.2.1', '21', '2', 'SSF')));
        $this->assertFalse($clasificador->incluye(Movimiento::funcionamiento('inicial', 1, '2.1.1.01', '1.3.2', '16', '1', 'CSF')));
        $this->assertTrue($clasificador->incluye(Movimiento::inversion('inicial', 1, '459903100', 'B1', '1.3.2', '21', '2', 'CSF')));
        $this->assertFalse($clasificador->incluye(Movimiento::inversion('inicial', 1, '459903100', 'B2', '1.3.2', '21', '2', 'CSF')));
    }

    public function test_un_clasificador_sin_rubros_no_deja_nada(): void
    {
        $this->assertFalse(ClasificadorRubros::desde([])->incluye(Movimiento::funcionamiento('inicial', 1, '2.1', '1.2.1', '16', '1', 'CSF')));
    }
}
