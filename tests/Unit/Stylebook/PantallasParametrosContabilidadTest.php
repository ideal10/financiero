<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\Parametrizacion\Nomina\PantallaNominaController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Las pantallas de Parametrización > Contabilidad no tienen vistas propias: sin
 * su archivo en assets/js/Parametrizacion/Contabilidad/ saldrían en blanco. Y
 * las opciones del menú deben abrir una ruta que existe.
 */
final class PantallasParametrosContabilidadTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    private const string RUTAS = "#Route::get\('(parametrizacion/contabilidad/[^']+)', \[(\w+)::class, '(\w+)'\]\)#";

    public static function setUpBeforeClass(): void
    {
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
    }

    #[DataProvider('pantallas')]
    public function test_cada_pantalla_tiene_su_script_con_el_stylebook(string $controlador, string $metodo): void
    {
        $clase = new ReflectionClass('App\Http\Controllers\Parametrizacion\Contabilidad\\'.$controlador);

        $this->assertTrue($clase->isSubclassOf(PantallaNominaController::class));
        $this->assertFileExists(self::RAIZ.'assets/js/Parametrizacion/Contabilidad/'.$clase->getConstant('SCRIPT')."/{$metodo}.js");
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function pantallas(): iterable
    {
        foreach (self::rutas() as [, , $controlador, $metodo]) {
            yield "{$controlador} {$metodo}" => [$controlador, $metodo];
        }
    }

    public function test_el_menu_abre_rutas_que_existen(): void
    {
        $menu = (string) file_get_contents(self::RAIZ.'Librerias/services/Navegacion/Utiles/Variables.php');
        preg_match_all('#"ruta"=>"(parametrizacion/contabilidad/[^"]+)"#', $menu, $opciones);

        $this->assertCount(9, array_unique($opciones[1]));
        $this->assertSame([], array_values(array_diff(array_unique($opciones[1]), array_column(self::rutas(), 1))));
        $this->assertDoesNotMatchRegularExpression('#"cont-(buscacentrocosto|categorias|buscatipodoc|crearUnionCCySP|parametroscierre|programacioncontable)#', $menu);
    }

    /**
     * @return list<array{string, string, string, string}>
     */
    private static function rutas(): array
    {
        preg_match_all(self::RUTAS, (string) file_get_contents(self::RAIZ.'routes/parametrizacion.php'), $rutas, PREG_SET_ORDER);

        return $rutas;
    }
}
