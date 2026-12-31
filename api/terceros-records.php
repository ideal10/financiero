<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\Tercero\TerceroBridge;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * The third parties of `identification_numbers[]` (up to
 * TerceroBridge::MAX_PAGE) as AMS mirrors them (TerceroRecord), with their
 * fingerprints: {"items": [...]}. Documents not found are left out.
 *
 * Unlike api/terceros.php, a failed read is an error, not an empty answer:
 * AMS must not read it as "no such third party".
 */
AmsEndpoint::get('terceros-records', static function (AmsRequest $request): AmsAnswer {
    $documents = $request->input['identification_numbers'] ?? [];

    if (! is_array($documents)) {
        throw new InvalidPayloadException('identification_numbers debe ser una lista.');
    }

    $records = (new TerceroBridge(Database::connection()))->records(array_map(static fn (mixed $document): string => is_scalar($document) ? (string) $document : '', array_values($documents)));

    return AmsAnswer::plain(['items' => array_map(static fn (TerceroRecord $record): array => $record->toArray(), $records)]);
});
