<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;

final class ReporteContratosMenuTest extends TestCase
{
    /** Con la llave de siempre, la opción cambia de módulo sin perder los permisos ya dados. */
    public function test_el_reporte_de_contratos_esta_en_los_reportes_de_contratacion_con_su_llave(): void
    {
        require_once __DIR__.'/../../../Librerias/services/Navegacion/Utiles/Variables.php';

        $lugares = [];
        foreach (MODULOS as $modulo) {
            foreach ($modulo['menu'] ?? [] as $menu) {
                foreach ($menu['opciones'] ?? [] as $opcion) {
                    if ($opcion['llave'] === 'opciones.legacy.395') {
                        $lugares[] = [$modulo['nombre'], $menu['nombre'], $opcion['ruta'], $opcion['estado']];
                    }
                }
            }
        }

        $this->assertSame([['Contratación', 'Reportes', 'contratacion/reportes/contratos/buscar', 1]], $lugares);
    }
}
