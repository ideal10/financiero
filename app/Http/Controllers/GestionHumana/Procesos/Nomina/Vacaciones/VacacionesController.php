<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Vacaciones;

use App\Http\Controllers\GestionHumana\Procesos\Nomina\NovedadesController;
use Modules\GestionHumana\Novedad\ClaseNovedad;

final class VacacionesController extends NovedadesController
{
    protected function clase(): ClaseNovedad
    {
        return ClaseNovedad::Vacacion;
    }
}
