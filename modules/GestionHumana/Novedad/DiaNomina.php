<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use DateTimeImmutable;

/**
 * Los meses de la nómina son de 30 días: el 31 no se cuenta, y el último de febrero completa
 * los que faltan. Así, quien trabajó 13 días de un mes de 31 recibe 13, y no 12.
 */
final readonly class DiaNomina
{
    private const int MES = 30;

    /** Cuántos días de sueldo vale un día del calendario. */
    public static function vale(DateTimeImmutable $fecha): int
    {
        $dia = (int) $fecha->format('j');

        return match (true) {
            $dia > self::MES => 0,
            $dia === (int) $fecha->format('t') => self::MES - $dia + 1,
            default => 1,
        };
    }
}
