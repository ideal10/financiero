<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\Parametrizacion\Nomina\PantallaNominaController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Parametrización > Nómina no tiene vistas propias: la página de cada pantalla
 * carga assets/js/Parametrizacion/Nomina/<SCRIPT>/<vista>.js, y sin ese archivo
 * saldría en blanco.
 */
final class PantallasNominaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    public static function setUpBeforeClass(): void
    {
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
    }

    #[DataProvider('pantallas')]
    public function test_cada_pantalla_tiene_su_script_con_el_stylebook(string $controlador, string $metodo): void
    {
        $clase = new ReflectionClass('App\Http\Controllers\Parametrizacion\Nomina\\'.$controlador);
        $vista = $metodo === 'parametros' ? 'ver' : $metodo;

        $this->assertTrue($clase->isSubclassOf(PantallaNominaController::class));
        $this->assertFileExists(self::RAIZ.'assets/js/Parametrizacion/Nomina/'.$clase->getConstant('SCRIPT')."/{$vista}.js");
    }

    /**
     * Las páginas de la opción que tienen ruta.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function pantallas(): iterable
    {
        preg_match_all("#Route::get\('parametrizacion/nomina/[^']+', \[(\w+)::class, '(\w+)'\]\)#", (string) file_get_contents(self::RAIZ.'routes/parametrizacion.php'), $rutas, PREG_SET_ORDER);
        foreach ($rutas as [, $controlador, $metodo]) {
            yield "{$controlador} {$metodo}" => [$controlador, $metodo];
        }
    }
}
