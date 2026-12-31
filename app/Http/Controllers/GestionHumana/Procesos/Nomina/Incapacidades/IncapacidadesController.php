<?php

namespace App\Http\Controllers\GestionHumana\Procesos\Nomina\Incapacidades;

use App\Http\Controllers\GestionHumana\Procesos\Nomina\NovedadesController;
use Modules\GestionHumana\Novedad\ClaseNovedad;

final class IncapacidadesController extends NovedadesController
{
    protected function clase(): ClaseNovedad
    {
        return ClaseNovedad::Incapacidad;
    }
}
