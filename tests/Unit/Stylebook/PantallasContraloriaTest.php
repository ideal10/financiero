<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las pantallas de Informes Contraloría no tienen vistas propias: sin su
 * archivo en assets/js/Informes/Contabilidad/Contraloria/ saldrían en blanco,
 * y sus scripts solo pueden llamar rutas que existen.
 */
final class PantallasContraloriaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    private const string SCRIPTS = self::RAIZ.'assets/js/Informes/Contabilidad/Contraloria/';

    private const string BASE = 'informes/contabilidad/informes-contraloria';

    /** El script de cada pantalla y lo que le pide al servidor. */
    private const array PANTALLAS = [
        'f01-agr' => ['f01.js', ['getReporte', 'clasificar', 'pdf', 'txt']],
        'anexo-6' => ['anexo6.js', ['getReporte', 'getCuentas', 'pdf', 'excel']],
        'f03-cuentas-bancarias' => ['f03.js', ['getReporte', 'excel', 'txt']],
    ];

    /**
     * @param  list<string>  $metodos
     */
    #[DataProvider('pantallas')]
    public function test_cada_pantalla_tiene_su_script_y_sus_rutas(string $ruta, string $script, array $metodos): void
    {
        $rutas = (string) file_get_contents(self::RAIZ.'routes/informes.php');

        $this->assertFileExists(self::SCRIPTS.$script);
        $this->assertStringContainsString("Route::get('".self::BASE."/{$ruta}'", $rutas);
        foreach ($metodos as $metodo) {
            $this->assertStringContainsString("Route::post('".self::BASE."/{$ruta}/{$metodo}'", $rutas);
        }
    }

    /**
     * @return iterable<string, array{string, string, list<string>}>
     */
    public static function pantallas(): iterable
    {
        foreach (self::PANTALLAS as $ruta => [$script, $metodos]) {
            yield $ruta => [$ruta, $script, $metodos];
        }
    }

    public function test_el_menu_abre_todas_las_pantallas(): void
    {
        preg_match_all('/opcion\("([^"]+)"/', (string) file_get_contents(self::SCRIPTS.'menu.js'), $opciones);

        $this->assertSame(array_keys(self::PANTALLAS), $opciones[1]);
    }
}
