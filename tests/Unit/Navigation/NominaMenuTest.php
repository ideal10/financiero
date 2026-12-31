<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;

/** El menú de nómina hasta 2024 se eliminó; aprobar sigue dentro de Menu Nomina. */
final class NominaMenuTest extends TestCase
{
    public function test_la_nomina_tiene_una_sola_opcion_en_procesos(): void
    {
        $menu = $this->file('Librerias/services/Navegacion/Utiles/Variables.php');

        $this->assertSame(1, substr_count($menu, '"ruta"=>"gestion-humana/procesos/nomina/menu"'));
        foreach (['opciones.legacy.78"', 'opciones.legacy.431"', 'opciones.aprobarNomina', 'hum-menunomina', 'hum-funcionarios'] as $retirada) {
            $this->assertStringNotContainsString($retirada, $menu);
        }
    }

    /** Mientras un paso no reemplace una opción, sigue en el menú. */
    public function test_el_menu_de_nomina_abre_paginas_que_existen(): void
    {
        $menu = $this->file('assets/js/GestionHumana/Procesos/Nomina/menu.js');
        $rutas = $this->file('routes/gestion_humana.php');

        $this->assertSame(11, preg_match_all('#opcion\("([^"]+)"#', $menu, $opciones));
        $this->assertContains('aprobar/buscar', $opciones[1]);
        // Es un tipo de pago de Pago de empleados.
        $this->assertNotContains('retroactivos', $opciones[1]);
        // Están en Planilla, en Comparar con el operador.
        $this->assertNotContains('validar', $opciones[1]);
        $this->assertNotContains('/hum-ams-raw_planillas', $opciones[1]);
        foreach ($opciones[1] as $opcion) {
            if (str_starts_with($opcion, '/')) {
                $this->assertFileExists(dirname(__DIR__, 3).$opcion.(str_ends_with($opcion, '.php') ? '' : '.php'));
            } else {
                $this->assertMatchesRegularExpression("#'gestion-humana/procesos/nomina/{$opcion}(/\\{id\\?\\})?'#", $rutas);
            }
        }
    }

    private function file(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3).'/'.$path);
    }
}
