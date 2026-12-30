<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;

/** Los días de un tiempo de servicio, con meses de 30 y años de 360. Febrero completo también cuenta 30. */
final class DiasTrabajados
{
    public const int ANIO = 360;

    /** Del ingreso, o del comienzo del año que se paga si es anterior, al corte; los dos incluidos. */
    public static function entre(DateTimeImmutable $ingreso, DateTimeImmutable $comienzo, DateTimeImmutable $corte): int
    {
        $desde = max($ingreso->setTime(0, 0), $comienzo);

        return Mes::de($corte)->desde(Mes::de($desde)) * 30 + ($corte->format('j') === $corte->format('t') ? 30 : (int) $corte->format('j')) - min(30, (int) $desde->format('j')) + 1;
    }
}
