<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\TestCase;

final class InformesContraloriaMenuTest extends TestCase
{
    public function test_the_option_keeps_its_key_and_its_menu_with_the_new_route(): void
    {
        $menu = (string) file_get_contents(dirname(__DIR__, 3).'/Librerias/services/Navegacion/Utiles/Variables.php');

        // With the key, the menu keeps the permissions when the route changes.
        $this->assertSame(1, substr_count($menu, '"llave"=>"opciones.legacy.400"'));
        $this->assertStringNotContainsString('cont-contraloriadpto', $menu);

        $option = strrpos($menu, '"ruta"=>"informes/contabilidad/informes-contraloria"');
        $this->assertIsInt($option);
        $before = substr($menu, 0, $option);
        preg_match_all('/"llave"=>"(menus|opciones)\.legacy\.\d+"/', $before, $keys);
        $this->assertSame('"llave"=>"opciones.legacy.400"', end($keys[0]));
        preg_match_all('/"llave"=>"menus\.legacy\.\d+"/', $before, $menus);
        $this->assertSame('"llave"=>"menus.legacy.62"', end($menus[0]));
    }
}
