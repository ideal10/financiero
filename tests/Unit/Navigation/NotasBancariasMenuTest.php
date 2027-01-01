<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;

final class NotasBancariasMenuTest extends TestCase
{
    public function test_la_opcion_esta_una_sola_vez_y_en_tesoreria_recursos(): void
    {
        $menu = (string) file_get_contents(dirname(__DIR__, 3).'/Librerias/services/Navegacion/Utiles/Variables.php');

        // La llave no cambia: con ella el menú conserva los permisos al mover la opción.
        $this->assertSame(1, substr_count($menu, '"llave"=>"opciones.legacy.495"'));
        $this->assertStringNotContainsString('teso-notasBancariasBuscar', $menu);
        $this->assertStringNotContainsString('teso-buscagastosbancarios', $menu);

        $option = strpos($menu, '"ruta"=>"tesoreria/recursos/notas-bancarias/buscar"');
        $this->assertIsInt($option);
        $before = substr($menu, 0, $option);
        preg_match_all('/"llave"=>"menus\.legacy\.\d+"/', $before, $menus);
        $this->assertSame('"llave"=>"menus.legacy.16"', end($menus[0]));
    }

    public function test_las_paginas_viejas_llevan_a_la_pantalla_nueva(): void
    {
        foreach (['teso-notasbancarias.php' => 'crear', 'teso-buscarnotasbancarias.php' => 'buscar'] as $page => $screen) {
            $this->assertStringContainsString("/tesoreria/pagos/notas-bancarias/{$screen}'", (string) file_get_contents(dirname(__DIR__, 3)."/{$page}"));
        }
    }
}
