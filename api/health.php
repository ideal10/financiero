<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use Modules\Tesoreria\PuenteAms\Salud;

/**
 * Whether AMS can reach this entity with its token, and what it can send (see
 * Salud). A database failure is still an answer, with `database` false.
 */
AmsEndpoint::get('health', static function (AmsRequest $request): AmsAnswer {
    try {
        $connection = $request->mysqli();
    } catch (AmsFailure) {
        $connection = null;
    }

    return Salud::answer($connection);
});
