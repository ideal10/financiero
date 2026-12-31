<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\PuenteAms\SalidasRepository;
use Modules\Tesoreria\PuenteAms\SalidasSender;

/**
 * Sends AMS what this side still owes it (the cash receipts of property tax
 * and their annulments). AMS calls it every minute, since nothing runs by
 * itself here. Each message is sent once whoever calls: SalidasRepository.
 */
AmsEndpoint::post('ams-outbox-flush', static function (AmsRequest $request): AmsAnswer {
    $con = $request->mysqli();
    $messages = new SalidasRepository($con);
    $messages->createTable();
    $result = (new SalidasSender($con))->flush();
    ['pending' => $pending, 'oldest_at' => $oldestAt] = $messages->backlog();

    return AmsAnswer::done('flushed', 'Avisos enviados.', [...$result, 'pending' => $pending, 'oldest_at' => $oldestAt]);
});
