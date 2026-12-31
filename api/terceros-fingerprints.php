<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\Tercero\TerceroBridge;

/**
 * Every third party's fingerprint (TerceroRecord), one page at a time in
 * document order, for AMS's scheduled comparison of its `parties`:
 * {"items": [{"identification_number", "fingerprint"}], "next_after": "..."|null}.
 * `after` is the previous page's `next_after`; `limit` defaults to 500, at most
 * TerceroBridge::MAX_PAGE.
 */
AmsEndpoint::get('terceros-fingerprints', static function (AmsRequest $request): AmsAnswer {
    $after = $request->input['after'] ?? null;
    $limit = $request->input['limit'] ?? '500';

    if (($after !== null && ! is_string($after)) || ! is_string($limit) || preg_match('/^\d+$/', $limit) !== 1) {
        throw new InvalidPayloadException('after debe ser un documento y limit un entero positivo.');
    }

    return AmsAnswer::plain((new TerceroBridge(Database::connection()))->fingerprints($after, (int) $limit));
});
