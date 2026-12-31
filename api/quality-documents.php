<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsRequest;
use App\Storage;
use Modules\Mipg\DocumentosCalidad\DocumentoCalidadRepository;

/**
 * The quality documents, for AMS to copy them (DocumentoCalidadRepository):
 * {"entity_code": "50223", "types": [...], "policies": [...], "documents": [...]}.
 * The content of each file is read from quality-document-file.php.
 *
 * A failed read is an error, not an empty answer: AMS must not read it as
 * "there are no documents".
 */
AmsEndpoint::get('quality-documents', static function (AmsRequest $request): AmsAnswer {
    $documents = new DocumentoCalidadRepository(Database::connection(), Storage::uploads());

    return AmsAnswer::plain([
        'entity_code' => $documents->entityCode(),
        'types' => $documents->types(),
        'policies' => $documents->policies(),
        'documents' => $documents->documents(),
    ]);
});
