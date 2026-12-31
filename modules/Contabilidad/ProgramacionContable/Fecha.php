<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ProgramacionContable;

use DateTimeImmutable;

/**
 * La fecha desde la que rige una cuenta. Hay filas guardadas sin ella.
 */
final class Fecha
{
    private const string SIN_FECHA = '0000-00-00';

    /** Vacía si no se guardó. */
    public static function fromRow(mixed $fecha): string
    {
        return (string) $fecha === self::SIN_FECHA ? '' : (string) $fecha;
    }

    public static function isValida(string $texto): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $fecha !== false && $fecha->format('Y-m-d') === $texto;
    }
}
