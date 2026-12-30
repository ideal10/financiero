<?php

declare(strict_types=1);

namespace Modules\Administracion;

/**
 * Cómo se guardan los textos de usuarios y perfiles.
 */
final class Texto
{
    /** Sin espacios de más. La flecha separa el antes del después en Auditoría. */
    public static function clean(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return trim((string) preg_replace('/\s+/u', ' ', str_replace('→', '-', $text)));
    }

    /** Como se han guardado siempre: solo la primera letra en mayúscula. */
    public static function sentence(mixed $value): string
    {
        return mb_ucfirst(mb_strtolower(self::clean($value)));
    }

    /** El guardado, si solo se diferencian en las mayúsculas. */
    public static function keepCase(string $text, string $saved): string
    {
        return mb_strtolower($text) === mb_strtolower(self::clean($saved)) ? $saved : $text;
    }
}
