<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InventarioMenuTest extends TestCase
{
    /**
     * El permiso de la pantalla se busca con la ruta de su opción: si no son la
     * misma, nadie puede entrar.
     */
    #[DataProvider('options')]
    public function test_cada_opcion_abre_la_ruta_con_la_que_su_controlador_pide_permiso(string $key, string $base, string $controller): void
    {
        $root = dirname(__DIR__, 3);
        $menu = (string) file_get_contents($root.'/Librerias/services/Navegacion/Utiles/Variables.php');
        $source = (string) file_get_contents("{$root}/app/Http/Controllers/Almacen/Inventario/{$controller}Controller.php");

        $this->assertSame(1, preg_match('/"llave"=>"'.preg_quote($key, '/').'",[^\]]*"ruta"=>"'.preg_quote("{$base}/buscar", '/').'"/', $menu));
        $this->assertStringContainsString("const string BASE = '{$base}';", $source);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function options(): iterable
    {
        yield 'entradas' => ['opciones.inventario.1', 'almacen/inventario/entradas', 'Entradas'];
        yield 'salidas' => ['opciones.inventario.2', 'almacen/inventario/salidas', 'Salidas'];
        yield 'traslados' => ['opciones.inventario.3', 'almacen/inventario/traslados', 'Traslados'];
        yield 'artículos' => ['opciones.inventario.4', 'almacen/inventario/articulos', 'Articulos'];
        yield 'kardex' => ['opciones.inventario.5', 'almacen/inventario/kardex', 'Kardex'];
        yield 'existencias' => ['opciones.inventario.6', 'almacen/inventario/existencias', 'Existencias'];
        yield 'bodegas' => ['opciones.inventario.7', 'parametrizacion/almacen/inventario-bodegas', 'Bodegas'];
        yield 'grupos' => ['opciones.inventario.8', 'parametrizacion/almacen/inventario-grupos', 'Grupos'];
    }
}
