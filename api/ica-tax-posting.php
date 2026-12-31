<?php

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIca;

/**
 * Books what AMS's industry and commerce tax (ICA) does, now that AMS owns
 * the declarations: a declaration's accrual, a correction's adjustment, a
 * void and a paid slip's receipt (see ContabilizacionIca). Only this `main`
 * line has it.
 *
 * Idempotent on `posting_key`: a booking answers `booked` with `tipo_comp` and
 * `numerotipo`; a void answers `reversed`, or `nothing_to_reverse` for a
 * posting never booked. It cannot be booked (see AmsEndpoint for the codes)
 * with a missing field, a concept without accounts, amounts that do not add up
 * or a closed period: for `user_document`, or for every user when AMS names
 * nobody.
 */
AmsEndpoint::post('ica-tax-posting', static function (AmsRequest $request): AmsAnswer {
    $input = $request->input;
    $con = $request->mysqli();

    $guard = isset($input[UsuarioAms::FIELD]) && trim((string) $input[UsuarioAms::FIELD]) !== ''
        ? UsuarioAms::guard($con, $input)
        : WriteGuard::forAnyUser(new PeriodoCerrado($con));

    $posted = (new ContabilizacionIca($con))->post($input, $guard);

    return ($input['operation'] ?? null) === 'void' ? AmsAnswer::reversed($posted) : AmsAnswer::booked($posted);
});
