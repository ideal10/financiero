<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediosYCuentasMenuTest extends TestCase
{
    #[DataProvider('options')]
    public function test_cada_opcion_esta_una_vez_con_su_llave(string $key, string $route, string $removedKey): void
    {
        $menu = (string) file_get_contents(dirname(__DIR__, 3).'/Librerias/services/Navegacion/Utiles/Variables.php');

        // La llave no cambia: con ella el menú conserva los permisos al cambiar la ruta.
        $this->assertMatchesRegularExpression('/"llave"=>"'.preg_quote($key, '/').'",[^\]]*"ruta"=>"'.preg_quote($route, '/').'"/', $menu);
        $this->assertSame(1, substr_count($menu, "\"ruta\"=>\"{$route}\""));
        $this->assertStringNotContainsString("\"llave\"=>\"{$removedKey}\"", $menu);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function options(): iterable
    {
        yield 'medios de pago' => ['opciones.legacy.493', 'parametrizacion/tesoreria/medios-pago/buscar', 'opciones.legacy.88'];
        yield 'cuentas bancarias' => ['opciones.legacy.494', 'parametrizacion/tesoreria/cuentas-bancarias/buscar', 'opciones.legacy.93'];
    }
}
