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
}
