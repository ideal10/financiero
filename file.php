<?php

/**
 * Serves a stored tenant file: file.php?z=<zone>&p=<logical path>[&d=1].
 * Links come from Disk::url(). The file is read from the current host's
 * tenant only, after checking that the session belongs to that tenant and
 * is logged in (except public assets such as the logo); the private zone is
 * never served. Any refusal is a plain 404, so the response doesn't reveal
 * whether a file exists.
 */

use App\Storage\FileServer;
use App\Storage\StorageException;
use App\Tenancy;

require __DIR__.'/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    Tenancy::guardSession();
    $isLoggedIn = FileServer::isLoggedIn($_SESSION);
    session_write_close();

    [$disk, $path] = FileServer::resolve($_GET['z'] ?? null, $_GET['p'] ?? null);

    if (FileServer::requiresLogin($disk->zone, $path) && ! $isLoggedIn) {
        throw StorageException::invalidPath($path, 'not logged in');
    }

    $headers = FileServer::headers($path, $disk->mimeType($path), $disk->size($path), ! empty($_GET['d']));
    $stream = $disk->readStream($path);
} catch (Throwable) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Archivo no encontrado.';
    exit;
}

foreach ($headers as $name => $value) {
    header("{$name}: {$value}");
}

fpassthru($stream);
fclose($stream);
