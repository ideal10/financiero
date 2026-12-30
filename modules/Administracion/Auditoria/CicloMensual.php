<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Cuántas operaciones de una función suele hacer un usuario por una época del
 * mes. Sirve para todas las funciones por igual: no hay procesos ni fechas
 * escritos aquí, el ciclo sale de los meses anteriores.
 *
 * En cada mes anterior se toma el día más alto alrededor de la misma fecha, y lo
 * habitual es lo que alcanzó en al menos la mitad de los meses y nunca en menos de
 * dos. Un pico aislado, como el de una carga de contratos, no llega a ser un
 * ciclo; y si un mes hace mucho más que en los otros, solo lo acostumbrado se
 * da por explicado.
 */
final readonly class CicloMensual
{
    /** Los días de diferencia que puede tener un proceso de un mes a otro: los descuentos de nómina van del 20 al 27. */
    public const int MARGIN = 5;

    private const int MIN_MONTHS = 2;

    private const int SECONDS_PER_DAY = 86400;

    /**
     * @param  array<int, int>  $totals  las operaciones de los días anteriores, por self::number() del día y en orden
     */
    public static function usual(array $totals, string $day): int
    {
        $first = array_key_first($totals);
        if ($first === null) {
            return 0;
        }
        $date = new DateTimeImmutable($day.' UTC');
        $peaks = [];
        for ($month = $date->modify('first day of last month'); ; $month = $month->modify('first day of last month')) {
            // El 31 de un mes de 30 días es el 30.
            $center = self::number($month->modify('+'.(min((int) $date->format('j'), (int) $month->format('t')) - 1).' days')->format('Y-m-d'));
            if ($center + self::MARGIN < $first) {
                break;
            }
            $peak = 0;
            for ($near = $center - self::MARGIN; $near <= $center + self::MARGIN; $near++) {
                $peak = max($peak, $totals[$near] ?? 0);
            }
            $peaks[] = $peak;
        }
        if (count($peaks) < self::MIN_MONTHS) {
            return 0;
        }
        rsort($peaks);

        return $peaks[max(self::MIN_MONTHS, (int) ceil(count($peaks) / 2)) - 1];
    }

    /** Si las dos fechas caen por la misma época del mes; el 30 y el 2 también. */
    public static function sameTime(string $one, string $other): bool
    {
        $distance = abs((int) substr($one, 8) - (int) substr($other, 8));

        return min($distance, 30 - $distance) <= self::MARGIN;
    }

    /** Los días de Y-m-d, contados para poder restarlos. */
    public static function number(string $day): int
    {
        return intdiv((new DateTimeImmutable($day.' UTC'))->getTimestamp(), self::SECONDS_PER_DAY);
    }
}
