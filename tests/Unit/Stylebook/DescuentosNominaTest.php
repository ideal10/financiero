<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\GestionHumana\Procesos\Nomina\Descuentos\DescuentosController;
use PHPUnit\Framework\TestCase;

/** Las pantallas de descuentos de nómina no tienen vista propia: sin su script o sin una de sus rutas, saldrían en blanco. */
final class DescuentosNominaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    public function test_las_tres_pantallas_tienen_su_script_y_las_rutas_que_llaman(): void
    {
        foreach (['buscar', 'crear', 'ver'] as $pantalla) {
            $this->assertFileExists(self::RAIZ."assets/js/GestionHumana/Procesos/Nomina/Descuentos/{$pantalla}.js");
        }
        $rutas = (string) file_get_contents(self::RAIZ.'routes/gestion_humana.php');
        foreach (['busqueda', 'excel', 'opciones', 'datos', 'cupo', 'guardar', 'estado', 'cargar'] as $accion) {
            $this->assertStringContainsString("Route::post('gestion-humana/procesos/nomina/descuentos/{$accion}'", $rutas);
            $this->assertTrue(method_exists(DescuentosController::class, $accion));
        }
    }
}
