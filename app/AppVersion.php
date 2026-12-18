<?php

declare(strict_types=1);

namespace App;

/**
 * The version of the deployed code, from APP_VERSION: "<commit date> <short
 * hash>" (2026-12-18 8c75d1d), which the deploy workflows pass to the image
 * build, since the image carries no .git. Support reads it at the bottom of
 * the user menu to know what an entity is running.
 */
final class AppVersion
{
    /**
     * @return string|null "Ideal 10 · versión del 18/12/2026 · 8c75d1d", or null
     *                     when APP_VERSION is missing or malformed (a local checkout)
     */
    public static function label(mixed $version = null): ?string
    {
        $version = func_num_args() === 0 ? env('APP_VERSION') : $version;
        if (! is_string($version) || preg_match('/^(\d{4})-(\d{2})-(\d{2}) ([0-9a-f]{7,40})$/', trim($version), $parts) !== 1) {
            return null;
        }

        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return "Ideal 10 · versión del {$parts[3]}/{$parts[2]}/{$parts[1]} · {$parts[4]}";
    }
}
