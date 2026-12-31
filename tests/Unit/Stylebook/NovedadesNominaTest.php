<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Http\Controllers\GestionHumana\Procesos\Nomina\Incapacidades\IncapacidadesController;
use App\Http\Controllers\GestionHumana\Procesos\Nomina\Vacaciones\VacacionesController;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/** Vacaciones e Incapacidades usan los mismos scripts: sin uno de ellos o sin una de sus rutas, saldrían en blanco. */
final class NovedadesNominaTest extends TestCase
{
    private const string RAIZ = __DIR__.'/../../../';

    /** @param  class-string  $controlador */
    #[TestWith(['vacaciones', VacacionesController::class])]
    #[TestWith(['incapacidades', IncapacidadesController::class])]
    public function test_las_tres_pantallas_tienen_su_script_y_las_rutas_que_llaman(string $novedad, string $controlador): void
    {
        foreach (['buscar', 'crear', 'ver'] as $pantalla) {
            $this->assertFileExists(self::RAIZ."assets/js/GestionHumana/Procesos/Nomina/Novedades/{$pantalla}.js");
        }
        $rutas = (string) file_get_contents(self::RAIZ.'routes/gestion_humana.php');
        foreach (['busqueda', 'excel', 'opciones', 'datos', 'calcular', 'guardar', 'estado'] as $accion) {
            $this->assertStringContainsString("Route::post('gestion-humana/procesos/nomina/{$novedad}/{$accion}'", $rutas);
            $this->assertTrue(method_exists($controlador, $accion));
        }
    }
}
