<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales\ContratosLaboralesController;
use PHPUnit\Framework\TestCase;

/** Buscar contratos no tiene vista propia: sin su script o sin una de sus rutas, saldría en blanco. */
final class ContratosLaboralesTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    public function test_buscar_tiene_su_script_y_las_rutas_que_llama(): void
    {
        $this->assertFileExists(self::RAIZ.'assets/js/GestionHumana/Procesos/Contratos/ContratosLaborales/buscar.js');
        $rutas = (string) file_get_contents(self::RAIZ.'routes/gestion_humana.php');
        foreach (['busqueda', 'excel', 'vinculacion'] as $accion) {
            $this->assertStringContainsString("Route::post('gestion-humana/procesos/contratos/contratos-laborales/{$accion}'", $rutas);
            $this->assertTrue(method_exists(ContratosLaboralesController::class, $accion));
        }
    }
}
