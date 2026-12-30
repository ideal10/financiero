<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\GestionHumana\Procesos\Contratos\ContratosLaborales\ContratosLaboralesController;
use PHPUnit\Framework\TestCase;

/** Las pantallas de contratos no tienen vista propia: sin su script o sin una de sus rutas, saldrían en blanco. */
final class ContratosLaboralesTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    public function test_las_tres_pantallas_tienen_su_script_y_las_rutas_que_llaman(): void
    {
        foreach (['buscar', 'crear', 'ver'] as $pantalla) {
            $this->assertFileExists(self::RAIZ."assets/js/GestionHumana/Procesos/Contratos/ContratosLaborales/{$pantalla}.js");
        }
        $rutas = (string) file_get_contents(self::RAIZ.'routes/gestion_humana.php');
        foreach (['busqueda', 'excel', 'vinculacion', 'opciones', 'datos', 'guardar', 'terceros', 'cargos', 'cuentas', 'proyectos', 'fuentes', 'cambiar-cargo', 'renovar', 'retirar', 'fecha-retiro', 'deshacer', 'motivos', 'guardar-motivo', 'eliminar-motivo'] as $accion) {
            $this->assertStringContainsString("Route::post('gestion-humana/procesos/contratos/contratos-laborales/{$accion}'", $rutas);
            $this->assertTrue(method_exists(ContratosLaboralesController::class, lcfirst(str_replace('-', '', ucwords($accion, '-')))));
        }
    }
}
