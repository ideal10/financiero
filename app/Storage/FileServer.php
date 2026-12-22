<?php

declare(strict_types=1);

namespace App\Storage;

use App\Storage;

/**
 * The rules file.php serves stored files by: which zone and path a request
 * may read, whether it needs a login, and the headers that keep a stored
 * file from running as a page on the app's origin.
 */
final class FileServer
{
    /**
     * Types a browser may show inline. Anything else (HTML, SVG, scripts,
     * office files) is always sent as a download.
     */
    private const array INLINE_TYPES = [
        'application/pdf',
        'image/png',
        'image/jpeg',
        'image/gif',
        'image/webp',
        'image/bmp',
        'text/plain',
        'video/mp4',
        'video/webm',
        'audio/mpeg',
    ];

    /** Assets anyone may load: the tenant logo shows on the login page. */
    private const array PUBLIC_PREFIXES = [
        'assets/img/logos/',
        'imagenes/escudo.jpg',
    ];

    /**
     * The disk and logical path a file.php request asks for.
     *
     * @return array{0: Disk, 1: string}
     *
     * @throws StorageException when the zone is unknown or never served, or
     *                          the path is invalid
     */
    public static function resolve(?string $zone, ?string $path): array
    {
        $zone = Zone::tryFrom((string) $zone);

        if ($zone === null || ! $zone->isServable()) {
            throw StorageException::invalidPath((string) $path, 'unknown or private zone');
        }

        return [Storage::current($zone), LogicalPath::normalize((string) $path, $zone)];
    }

    /**
     * Whether serving $path from $zone needs a logged-in session.
     */
    public static function requiresLogin(Zone $zone, string $path): bool
    {
        if ($zone !== Zone::Assets) {
            return true;
        }

        foreach (self::PUBLIC_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether $session belongs to a logged-in user, from either the MVC
     * login (`login`) or the legacy pages (`idusuario`).
     *
     * @param  array<string, mixed>  $session
     */
    public static function isLoggedIn(array $session): bool
    {
        return ! empty($session['login']) || ! empty($session['idusuario']);
    }

    /**
     * Whether a browser may show the type inline; otherwise it is downloaded.
     */
    public static function isInline(string $mimeType): bool
    {
        return in_array($mimeType, self::INLINE_TYPES, true);
    }

    /**
     * The response headers for a stored file.
     *
     * @return array<string, string>
     */
    public static function headers(string $path, string $mimeType, int $size, bool $download): array
    {
        $inline = ! $download && self::isInline($mimeType);
        $name = basename($path);
        $asciiName = (string) preg_replace('/[^\x20-\x7E]|["\\\\]/u', '_', $name);

        $headers = [
            'Content-Type' => $inline ? $mimeType : 'application/octet-stream',
            'Content-Length' => (string) $size,
            'Content-Disposition' => sprintf('%s; filename="%s"; filename*=UTF-8\'\'%s', $inline ? 'inline' : 'attachment', $asciiName, rawurlencode($name)),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
            'Accept-Ranges' => 'bytes',
        ];

        // Browsers' PDF viewers break inside a sandboxed document.
        if (! ($inline && $mimeType === 'application/pdf')) {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return $headers;
    }

    /**
     * The byte range a Range request header asks for, so video and audio
     * can seek: [first, last] (inclusive), null to send the whole file (no
     * header, or a form not supported such as several ranges), or false
     * when the range lies outside the file (416).
     *
     * @return array{0: int, 1: int}|false|null
     */
    public static function range(?string $header, int $size): array|false|null
    {
        if ($header === null || ! preg_match('/^bytes=(\d*)-(\d*)$/', trim($header), $matches) || $matches[1].$matches[2] === '') {
            return null;
        }

        if ($matches[1] === '') {
            $length = min((int) $matches[2], $size);

            return $length > 0 ? [$size - $length, $size - 1] : false;
        }

        $first = (int) $matches[1];
        $last = $matches[2] === '' ? $size - 1 : min((int) $matches[2], $size - 1);

        return $first < $size && $first <= $last ? [$first, $last] : false;
    }
}
