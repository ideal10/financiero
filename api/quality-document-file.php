<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Http\AmsAnswer;
use App\Http\AmsEndpoint;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use App\Storage;
use Modules\Mipg\DocumentosCalidad\DocumentoCalidadRepository;

/**
 * The content of a file of the quality documents, for AMS to copy it. `name`
 * is the `file` quality-documents.php gives; only its last part is read, so
 * it never leaves that folder. data.document_missing when there is no such file.
 */
AmsEndpoint::get('quality-document-file', static function (AmsRequest $request): AmsAnswer {
    $name = is_string($request->input['name'] ?? null) ? basename($request->input['name']) : '';
    $files = Storage::uploads();
    $path = DocumentoCalidadRepository::FOLDER . $name;

    if ($name === '' || ! $files->exists($path)) {
        throw new AmsFailure(AmsAnswer::DOCUMENT_MISSING, 'No existe ese archivo.');
    }

    return AmsAnswer::file($files->readStream($path), $files->size($path));
});
