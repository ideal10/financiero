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

    /** Bancos y Tarifas ARL solo se editan en estas páginas, y las usan los contratos. */
    public function test_el_menu_de_nomina_abre_paginas_que_existen(): void
    {
        $vista = $this->file('Vistas/GestionHumana/Procesos/Nomina/nomina-menu.php');

        $this->assertStringContainsString('/gestion-humana/procesos/nomina/aprobar/buscar', $vista);
        $this->assertSame(2, preg_match_all('#/(hum-[a-z]+\.php)#', $vista, $paginas));
        $this->assertSame(['hum-bancosbuscar.php', 'hum-nivelesarlbuscar.php'], $paginas[1]);
        foreach ($paginas[1] as $pagina) {
            $this->assertFileExists(dirname(__DIR__, 3).'/'.$pagina);
        }
    }

    private function file(string $path): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3).'/'.$path);
    }
}
