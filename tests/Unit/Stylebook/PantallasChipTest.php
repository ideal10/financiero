<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las pantallas de Saldos y movimientos CHIP no tienen vistas propias: sin su
 * archivo en assets/js/Informes/Contabilidad/Chip/ saldrían en blanco, y sus
 * scripts solo pueden llamar rutas que existen.
 */
final class PantallasChipTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    private const string SCRIPTS = self::RAIZ.'assets/js/Informes/Contabilidad/Chip/';

    private const string BASE = 'informes/contabilidad/saldos-movimientos-chip';

    /** Lo que cada pantalla le pide al servidor. */
    private const array PANTALLAS = [
        'importar-cuentas' => ['datos', 'revisar', 'cargar'],
        'importar-saldos' => ['datos', 'revisar', 'cargar'],
        'entidades-reciprocas' => ['datos', 'revisar', 'cargar'],
        'cuentas-reciprocas' => ['datos', 'nombres', 'guardar'],
        'validar-cuentas' => ['getReporte'],
        'validar-saldos' => ['getReporte', 'pdf', 'excel'],
        'razonabilidad' => ['getReporte', 'excel'],
        'saldos-movimientos' => ['getReporte', 'guardar', 'pdf', 'excel', 'csv', 'txt'],
        'variaciones-trimestrales' => ['getReporte', 'nota', 'guardar-nota', 'borrar-nota', 'excel', 'csv', 'txt'],
        '{variante}' => ['getReporte', 'excel', 'csv'],
    ];

    /**
     * @param  list<string>  $metodos
     */
    #[DataProvider('pantallas')]
    public function test_cada_pantalla_tiene_su_script_y_sus_rutas(string $ruta, array $metodos): void
    {
        $rutas = (string) file_get_contents(self::RAIZ.'routes/informes.php');

        $this->assertFileExists(self::SCRIPTS.($ruta === '{variante}' ? 'reciprocas' : str_replace('-', '_', $ruta)).'.js');
        $this->assertStringContainsString("Route::get('".self::BASE."/{$ruta}'", $rutas);
        foreach ($metodos as $metodo) {
            $this->assertStringContainsString("Route::post('".self::BASE."/{$ruta}/{$metodo}'", $rutas);
        }
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function pantallas(): iterable
    {
        foreach (self::PANTALLAS as $ruta => $metodos) {
            yield $ruta => [$ruta, $metodos];
        }
    }

    public function test_el_menu_abre_todas_las_pantallas(): void
    {
        $menu = (string) file_get_contents(self::SCRIPTS.'menu.js');
        preg_match_all('/opcion\("([^"]+)"/', $menu, $opciones);
        $esperadas = [...array_diff(array_keys(self::PANTALLAS), ['{variante}']), 'reciprocas', 'reciprocas-acumuladas'];

        $this->assertEqualsCanonicalizing($esperadas, $opciones[1]);
    }
}
