<?php

declare(strict_types=1);

namespace App;

/**
 * HTML output helpers for the pages that render server-side.
 */
final class Html
{
    /**
     * Escapes a value for HTML text or a quoted attribute.
     */
    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Version for the ?v= query of a script or stylesheet URL: the file's
     * modification time, so the browser caches the file until it changes.
     * A missing file gets "0" instead of a warning.
     */
    public static function assetVersion(string $file): string
    {
        clearstatcache(true, $file);
        $modifiedAt = is_file($file) ? filemtime($file) : false;

        return $modifiedAt === false ? '0' : (string) $modifiedAt;
    }
}
