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

AmsEndpoint::get('treasury-parameters', static function (AmsRequest $request): AmsAnswer {
    $parameters = [
        'art_predial' => null,
        'art_notificacion' => null,
        'treasurer_name' => null,
        'clearance_certificate_signer_name' => null,
        'clearance_certificate_signer_title' => null,
        'ica_minimum_wage_floor' => null,
    ];
    $linkbd = $request->mysqli();

    try {
        $configBasica = $linkbd->query("SELECT art_predial, art_notificacion FROM configbasica WHERE estado = 'S' LIMIT 1")->fetch_assoc();
        $tesoParametros = $linkbd->query("SELECT nombreteso, tmindustria FROM tesoparametros WHERE estado = 'S' LIMIT 1")->fetch_assoc();
        $firmaPazYSalvo = $linkbd->query("SELECT funcionario, titulo FROM firmaspdf_det WHERE idfirmas = 8 AND estado = 'S' ORDER BY orden LIMIT 1")->fetch_assoc();

        $parameters['art_predial'] = $configBasica['art_predial'] ?? null;
        $parameters['art_notificacion'] = $configBasica['art_notificacion'] ?? null;
        $parameters['treasurer_name'] = $tesoParametros['nombreteso'] ?? null;
        $parameters['clearance_certificate_signer_name'] = $firmaPazYSalvo['funcionario'] ?? null;
        $parameters['clearance_certificate_signer_title'] = $firmaPazYSalvo['titulo'] ?? null;
        $parameters['ica_minimum_wage_floor'] = isset($tesoParametros['tmindustria']) ? (float) $tesoParametros['tmindustria'] : null;
    } catch (\Throwable) {
        // The tables are not there: report nulls, matching AMS's own graceful-degradation contract.
    }

    return AmsAnswer::plain($parameters);
});
