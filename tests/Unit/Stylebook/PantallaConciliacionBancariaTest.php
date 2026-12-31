<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\Contabilidad\Procesos\ConciliacionBancariaController;
use PHPUnit\Framework\TestCase;

/**
 * Conciliación bancaria no tiene vista propia: sin su script saldría en
 * blanco, y ese script solo puede llamar métodos que existen.
 */
final class PantallaConciliacionBancariaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    private const string SCRIPTS = self::RAIZ.'assets/js/Contabilidad/Procesos/ConciliacionBancaria/';

    public function test_el_controlador_abre_el_script_de_la_pantalla(): void
    {
        $controlador = (string) file_get_contents(self::RAIZ.'app/Http/Controllers/Contabilidad/Procesos/ConciliacionBancariaController.php');

        $this->assertStringContainsString("'Templates/stylebook'", $controlador);
        $this->assertStringContainsString("'Contabilidad/Procesos/ConciliacionBancaria/conciliacion_bancaria.js'", $controlador);
        $this->assertFileExists(self::SCRIPTS.'conciliacion_bancaria.js');
    }

    public function test_los_scripts_solo_llaman_metodos_del_controlador(): void
    {
        $codigo = implode('', array_map(file_get_contents(...), glob(self::SCRIPTS.'*.js') ?: []));
        preg_match_all('/(?:api\.post|exportar)\("(\w+)"/', $codigo, $llamados);
        $metodos = array_values(array_unique($llamados[1]));
        sort($metodos);

        $this->assertSame([
            'cerrar', 'eliminarExtracto', 'eliminarNota', 'excel', 'getConciliacion', 'getCuentas', 'getExtractos',
            'getNotas', 'guardar', 'guardarExtracto', 'guardarNota', 'pdf', 'reabrir',
        ], $metodos);
        foreach ($metodos as $metodo) {
            $this->assertTrue(method_exists(ConciliacionBancariaController::class, $metodo), $metodo);
        }
    }
}
