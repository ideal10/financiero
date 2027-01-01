<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\VigenciaDesbloqueadaRepository;

/**
 * The years that are not locked here (Administración > Recursos > Bloqueo
 * año), newest first: the ones AMS may upload a payroll sheet for.
 *
 * A failed read is an error, not an empty list: AMS must not read it as "every
 * year is locked".
 */
AmsEndpoint::get('open-years', static function (AmsRequest $request): AmsAnswer {
    $years = (new VigenciaDesbloqueadaRepository(Database::connection()))->unlocked();

    return AmsAnswer::done('listed', 'Vigencias abiertas.', ['years' => array_map(intval(...), $years)]);
});
