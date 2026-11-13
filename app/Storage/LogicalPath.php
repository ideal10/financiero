<?php

declare(strict_types=1);

namespace App\Storage;

/**
 * Turns the paths legacy code builds ("informacion/x.pdf", "./archivos/x",
 * "../../informacion/x" from a subfolder, "/assets/img/" from uploadFile())
 * into one canonical logical path inside a zone, and rejects anything that
 * could escape it. Flysystem's own normalizer rejects traversal again below
 * this, as a second layer.
 */
final class LogicalPath
{
    /**
     * Extensions a web server or PHP could execute or obey. Checked on every
     * dot-separated part of an upload's name, so "x.php.jpg" is caught too
     * (Apache's AddHandler runs it as PHP).
     */
    private const array EXECUTABLE_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phps', 'phar', 'inc',
        'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp', 'shtml', 'htaccess', 'htpasswd', 'ini',
    ];

    private const int MAX_FILE_NAME_BYTES = 180;

    /**
     * The canonical form of $path inside $zone.
     *
     * Leading "/", "./" and "../" runs are dropped: they only express where
     * the legacy page sat relative to the app root, and the result is checked
     * against the zone's prefixes anyway. "." segments and repeated slashes
     * collapse. Any other ".." is rejected, as are control bytes,
     * backslashes, stream wrappers / drive letters, and paths outside the
     * zone's prefixes.
     *
     * @throws StorageException
     */
    public static function normalize(string $path, Zone $zone): string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $path)) {
            throw StorageException::invalidPath($path, 'control characters');
        }

        if (str_contains($path, '\\')) {
            throw StorageException::invalidPath($path, 'backslash');
        }

        if (preg_match('/^[A-Za-z][A-Za-z0-9+.\-]*:/', $path)) {
            throw StorageException::invalidPath($path, 'stream wrapper or drive letter');
        }

        $segments = [];
        $leading = true;

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($leading) {
                    continue;
                }

                throw StorageException::invalidPath($path, 'parent directory reference');
            }

            $leading = false;
            $segments[] = $segment;
        }

        $normalized = implode('/', $segments);

        if ($normalized === '') {
            throw StorageException::invalidPath($path, 'empty');
        }

        if (! $zone->allows($normalized)) {
            throw StorageException::invalidPath($path, "outside the {$zone->value} zone");
        }

        return $normalized;
    }

    /**
     * $clientName (an upload's name, as the browser sent it) reduced to a
     * safe single file name: no directories, no hidden files, only letters,
     * digits, spaces and ._-() kept, at most 180 bytes with its extension.
     *
     * @throws StorageException when the name is empty after cleaning or has
     *                          an executable extension
     */
    public static function safeFileName(string $clientName): string
    {
        if (! mb_check_encoding($clientName, 'UTF-8')) {
            $clientName = mb_convert_encoding($clientName, 'UTF-8', 'ISO-8859-1');
        }

        $name = basename(str_replace('\\', '/', $clientName));
        $name = (string) preg_replace('/[^\p{L}\p{N} ._\-()]+/u', '_', $name);
        $name = (string) preg_replace('/_{2,}/', '_', $name);
        $name = ltrim(trim($name), '.');

        if ($name === '') {
            throw StorageException::invalidPath($clientName, 'empty file name');
        }

        self::assertNotExecutable($name);

        if (strlen($name) > self::MAX_FILE_NAME_BYTES) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $suffix = $extension === '' ? '' : '.'.$extension;
            $name = mb_strcut($name, 0, self::MAX_FILE_NAME_BYTES - strlen($suffix), 'UTF-8').$suffix;
        }

        return $name;
    }

    /**
     * @throws StorageException when any dot-separated part of $name's file
     *                          name is an executable extension
     */
    public static function assertNotExecutable(string $name): void
    {
        $parts = explode('.', strtolower(basename($name)));
        array_shift($parts);

        if (array_intersect($parts, self::EXECUTABLE_EXTENSIONS) !== []) {
            throw StorageException::invalidPath($name, 'executable file type');
        }
    }
}
