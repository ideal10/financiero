<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use PHPUnit\Framework\TestCase;

/**
 * Contabilidad > Reportes > Auxiliares: the cards are links written in the
 * script, so a report that changes its address would leave one that opens nothing.
 */
final class AuxiliaresMenuTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../..';

    public function test_the_menu_opens_every_report_and_each_one_has_a_route(): void
    {
        preg_match_all('~reporte\("([a-z-]+)"~', $this->read('assets/js/Contabilidad/Reportes/Auxiliares/menu.js'), $cards);

        $this->assertEqualsCanonicalizing([
            'auxiliar-cuenta', 'auxiliar-cuentas', 'auxiliar-cuenta-tercero', 'auxiliar-tercero',
            'auxiliar-tercero-cuenta', 'movimientos-periodo', 'balance-prueba-terceros',
        ], $cards[1]);
        $routes = $this->read('routes/contabilidad.php');
        foreach ($cards[1] as $page) {
            $this->assertStringContainsString("'contabilidad/reportes/{$page}'", $routes);
        }
    }

    /** One left on the old page would lose its script or bring back css/style.css. */
    public function test_every_report_is_a_stylebook_screen_under_the_option_of_the_menu(): void
    {
        $controllers = [
            'AuxiliarCuenta', 'AuxiliarCuentas', 'AuxiliarCuentaTercero', 'AuxiliarTercero',
            'AuxiliarTerceroCuenta', 'MovimientosPeriodo', 'BalancePruebaTerceros',
        ];
        foreach ($controllers as $name) {
            $controller = $this->read("app/Http/Controllers/Contabilidad/Reportes/{$name}Controller.php");

            $this->assertStringContainsString("'Templates/stylebook'", $controller, $name);
            $this->assertStringContainsString("middleware('menu:contabilidad/reportes/auxiliares/menu')", $controller, $name);
            $this->assertSame(1, preg_match("~'js' => '([^']+)'~", $controller, $script), $name);
            $this->assertFileExists(self::ROOT.'/assets/js/'.$script[1]);
        }
    }

    /** The rest of the row is free to select and copy. */
    public function test_only_the_voucher_number_opens_the_voucher_in_the_ledgers_by_account(): void
    {
        foreach (['auxiliar_cuenta', 'auxiliar_tercero_cuenta'] as $name) {
            $script = $this->read("assets/js/Contabilidad/Reportes/Auxiliares/{$name}.js");

            $this->assertStringContainsString('#cell-voucher_number="{ row, value }"><enlace-comprobante :numero="value" @abrir="abrir(row)" />', $script, $name);
            $this->assertStringNotContainsString(' openable', $script, $name);
        }
    }

    private function read(string $path): string
    {
        return (string) file_get_contents(self::ROOT.'/'.$path);
    }
}
