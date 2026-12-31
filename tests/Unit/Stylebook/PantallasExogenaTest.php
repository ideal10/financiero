<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use Modules\Contabilidad\Exogena\Catalogo\Catalogo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las pantallas de Información Exógena no tienen vistas propias: sin su archivo
 * en assets/js/Informes/Contabilidad/Exogena/ saldrían en blanco, y sus
 * scripts solo pueden llamar rutas que existen.
 */
final class PantallasExogenaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    private const string SCRIPTS = self::RAIZ.'assets/js/Informes/Contabilidad/Exogena/';

    private const string BASE = 'informes/contabilidad/informacion-exogena';

    #[DataProvider('scripts')]
    public function test_cada_pantalla_tiene_su_script_con_el_stylebook(string $script): void
    {
        $this->assertFileExists(self::SCRIPTS.$script);
        $this->assertDirectoryDoesNotExist(self::RAIZ.'Vistas/Informes/Contabilidad/Exogena');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function scripts(): iterable
    {
        foreach (['menu.js', 'carga.js', 'generar.js'] as $script) {
            yield $script => [$script];
        }
        foreach (['Catalogos', 'Conceptos', 'Formatos'] as $carpeta) {
            foreach (['buscar.js', 'crear.js', 'ver.js'] as $script) {
                yield "{$carpeta}/{$script}" => ["{$carpeta}/{$script}"];
            }
        }
    }

    public function test_los_scripts_llaman_rutas_que_existen(): void
    {
        $rutas = (string) file_get_contents(self::RAIZ.'routes/informes.php');
        $listas = ['busqueda', 'datos', 'guardar', 'actualizar'];
        $esperadas = [
            'carga' => ['cargar'],
            'generar' => ['formatos', 'getReporte', 'excel'],
            '{catalogo}' => [...$listas, 'estado'],
            'configurar-conceptos' => [...$listas, 'estado'],
            'configurar-formatos' => [...$listas, 'cuentas'],
        ];

        foreach ($esperadas as $parte => $metodos) {
            foreach ($metodos as $metodo) {
                $this->assertStringContainsString("Route::post('".self::BASE."/{$parte}/{$metodo}'", $rutas);
            }
        }
    }

    public function test_los_titulos_dicen_de_que_catalogo_son(): void
    {
        $this->assertSame(
            ['formato de exógena', 'concepto de exógena', 'columna calculada de exógena'],
            array_map(static fn (Catalogo $catalogo): string => $catalogo->noun(), Catalogo::cases()),
        );
    }
}
