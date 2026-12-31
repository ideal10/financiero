<?php

/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * No AMS caller since AMS keeps these values in its own property tax document
 * settings (DocumentSetting, imported once with treasury:import-document-settings).
 * Kept until the retirement cutover, when it is deleted with the other bridge plumbing.
 */

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;

AmsEndpoint::get('barcode-configuration', static function (AmsRequest $request): AmsAnswer {
    $configuration = ['codigo' => null, 'codini' => null];
    $linkbd = $request->mysqli();

    try {
        $row = $linkbd->query("SELECT codigo, codini FROM codigosbarras WHERE estado = 'S' AND tipo = '01' LIMIT 1")->fetch_assoc();

        $configuration['codigo'] = $row['codigo'] ?? null;
        $configuration['codini'] = $row['codini'] ?? null;
    } catch (\Throwable) {
        // The tables are not there: report nulls, matching AMS's own graceful-degradation contract.
    }

    return AmsAnswer::plain($configuration);
});
