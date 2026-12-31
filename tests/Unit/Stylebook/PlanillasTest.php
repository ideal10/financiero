<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\GestionHumana\Procesos\Nomina\Planillas\PlanillasController;
use PHPUnit\Framework\TestCase;

/** Sin uno de sus scripts o sin una de sus rutas, la pantalla saldría en blanco. */
final class PlanillasTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    public function test_las_tres_pantallas_tienen_su_script_y_las_rutas_que_llaman(): void
    {
        foreach (['buscar', 'crear', 'ver'] as $pantalla) {
            $this->assertFileExists(self::RAIZ."assets/js/GestionHumana/Procesos/Nomina/Planillas/{$pantalla}.js");
        }
        $rutas = (string) file_get_contents(self::RAIZ.'routes/gestion_humana.php');
        foreach (['busqueda', 'excel', 'opciones', 'datos', 'calcular', 'guardar', 'anular', 'comparar', 'pdf', 'detalle'] as $accion) {
            $this->assertStringContainsString("Route::post('gestion-humana/procesos/nomina/planilla/{$accion}'", $rutas);
            $this->assertTrue(method_exists(PlanillasController::class, $accion));
        }
    }
}
