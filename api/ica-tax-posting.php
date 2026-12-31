<?php

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../Modelos/Tesoreria/Industria/ContabilidadIcaShared.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\IndustriaComercio\ContabilizacionIca;

/**
 * Books what AMS's industry and commerce tax (ICA) does, now that AMS owns
 * the declarations: a declaration's accrual, a correction's adjustment, a
 * void and a paid slip's receipt (see ContabilizacionIca). Only this `main`
 * line has it.
 *
 * Idempotent on the document and cycle `posting_key` names (see
 * RegistroContable): a booking answers `booked` with `tipo_comp` and
 * `numerotipo`; a void answers `reversed` with those of the reversal voucher,
 * or `nothing_to_reverse` for a posting never booked, which can no longer be.
 * It cannot be booked (see AmsEndpoint for the codes) with a missing field, a
 * concept without accounts, amounts that do not add up or a closed period: for
 * `user_document`, or for every user when AMS names nobody.
 */
AmsEndpoint::post('ica-tax-posting', static fn (AmsRequest $request): AmsAnswer => (new ContabilizacionIca($request->mysqli(), $request))->post(), takesDryRun: true);
