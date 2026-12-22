<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use DateTimeImmutable;

/**
 * The deadline to answer a filing, from its type's days (`dias`) and how
 * they count (`tdias`): H business days, C calendar days, N no deadline, as
 * sumadiashabiles() of funcioneshf.js computed it in the browser.
 *
 * Kept on purpose, with a test: business days only skip Saturdays and
 * Sundays, not holidays.
 */
final readonly class PlazoRespuesta
{
    /** How `planacradicacion.fechalimite` stores a filing without deadline. */
    public const string NO_LIMIT = '0000-00-00';

    /**
     * @param  string  $from  Y-m-d, the day the count starts (it does not count)
     * @return string Y-m-d, or NO_LIMIT
     */
    public static function limit(string $from, int $days, string $dayType): string
    {
        if ($dayType === 'N') {
            return self::NO_LIMIT;
        }

        $date = new DateTimeImmutable($from);
        for ($counted = 0; $counted < $days;) {
            $date = $date->modify('+1 day');
            if ($dayType !== 'H' || (int) $date->format('N') < 6) {
                $counted++;
            }
        }

        return $date->format('Y-m-d');
    }

    /**
     * "15 días hábiles", "15 días calendario" or "Sin límite".
     */
    public static function label(int $days, string $dayType): string
    {
        return match ($dayType) {
            'N' => 'Sin límite',
            'H' => $days === 1 ? '1 día hábil' : "{$days} días hábiles",
            default => $days === 1 ? '1 día calendario' : "{$days} días calendario",
        };
    }
}
