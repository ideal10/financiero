<?php

declare(strict_types=1);

namespace Modules\Administracion;

use DateTimeImmutable;

/**
 * Las fechas que envían los formularios.
 */
final class Fecha
{
    /** Si es un día que existe, escrito Y-m-d. */
    public static function isValid(string $date): bool
    {
        return DateTimeImmutable::createFromFormat('!Y-m-d', $date) !== false
            && DateTimeImmutable::createFromFormat('!Y-m-d', $date)->format('Y-m-d') === $date;
    }
}
