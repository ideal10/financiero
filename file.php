<?php

/**
 * Serves a stored tenant file: file.php?z=<zone>&p=<logical path>[&d=1].
 * Links come from Disk::url(). The file is read from the current host's
 * tenant only, after checking that the session belongs to that tenant and
 * is logged in (except public assets such as the logo); the private zone is
 * never served. Any refusal is a plain 404, so the response doesn't reveal
 * whether a file exists.
 */

use App\Identity\OpenSession;
use App\Storage\FileServer;
use App\Storage\StorageException;
use App\Tenancy;

require __DIR__.'/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    Tenancy::guardSession();
    OpenSession::endIfRevoked();
    $isLoggedIn = FileServer::isLoggedIn($_SESSION);
    session_write_close();

    [$disk, $path] = FileServer::resolve($_GET['z'] ?? null, $_GET['p'] ?? null);

    if (FileServer::requiresLogin($disk->zone, $path) && ! $isLoggedIn) {
        throw StorageException::invalidPath($path, 'not logged in');
    }

    $size = $disk->size($path);
    $headers = FileServer::headers($path, $disk->mimeType($path), $size, ! empty($_GET['d']));
    $range = FileServer::range($_SERVER['HTTP_RANGE'] ?? null, $size);
    $stream = $disk->readStream($path);
} catch (Throwable) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Archivo no encontrado.';
    exit;
}

if ($range === false) {
    http_response_code(416);
    header("Content-Range: bytes */{$size}");
    exit;
}

if ($range !== null) {
    [$first, $last] = $range;
    http_response_code(206);
    $headers['Content-Range'] = "bytes {$first}-{$last}/{$size}";
    $headers['Content-Length'] = (string) ($last - $first + 1);
}

foreach ($headers as $name => $value) {
    header("{$name}: {$value}");
}

$output = fopen('php://output', 'wb');
if ($range === null) {
    stream_copy_to_stream($stream, $output);
} else {
    // Remote streams may not seek: read past the skipped bytes instead.
    if (! stream_get_meta_data($stream)['seekable'] || fseek($stream, $first) !== 0) {
        $skip = $first;
        while ($skip > 0 && ! feof($stream)) {
            $skip -= strlen((string) fread($stream, min($skip, 1 << 16)));
        }
    }
    stream_copy_to_stream($stream, $output, $last - $first + 1);
}
fclose($stream);
