<?php

ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../comun.inc';

use App\Http\JsonResponse;
use App\Storage;
use Modules\Mipg\DocumentosCalidad\DocumentoCalidadRepository;

header('Content-Type: application/json;charset=utf8');

ams_require_inbound_token();

/**
 * The content of a file of the quality documents, for AMS to copy it. `name`
 * is the `file` quality-documents.php gives; only its last part is read, so
 * it never leaves that folder. 404 when there is no such file.
 */
$name = is_string($_GET['name'] ?? null) ? basename($_GET['name']) : '';

try {
    $files = Storage::uploads();
    $path = DocumentoCalidadRepository::FOLDER . $name;

    if ($name === '' || ! $files->exists($path)) {
        JsonResponse::send(404, ['error' => 'There is no such file.']);
    }

    $size = $files->size($path);
    $stream = $files->readStream($path);
} catch (Throwable) {
    JsonResponse::send(500, ['error' => 'The file could not be read.']);
}

header('Content-Type: application/octet-stream');
header('Content-Length: ' . $size);
fpassthru($stream);
