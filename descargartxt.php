<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

/**
 * Legacy download link for the generated report files in archivos/
 * (descargartxt.php?id=<name>&dire=archivos). It used to read any path it
 * was given, without a login; it now only names a file in the tenant's
 * archivos/ and sends the browser to file.php, which checks the tenant and
 * session before serving it.
 */

use App\Storage;
use App\Storage\StorageException;

require __DIR__.'/vendor/autoload.php';

try {
    $url = Storage::uploads()->url('archivos/'.basename((string) ($_GET['id'] ?? '')), download: true);
} catch (StorageException) {
    http_response_code(404);
    exit;
}

header('Location: '.$url, true, 302);
