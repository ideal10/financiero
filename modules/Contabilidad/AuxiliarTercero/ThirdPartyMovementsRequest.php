<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTercero;

use InvalidArgumentException;

/**
 * The Auxiliar por Tercero screen's filters as it posts them: tercero, fecha
 * and fecha2 (Y-m-d) and cc. As on the legacy screen, the third party and
 * both dates are required.
 */
final class ThirdPartyMovementsRequest
{
    /**
     * @param  array<string, mixed>  $input
     * @param  string  $fiscalYear  the signed-in user's (Modules\Contabilidad\UserFiscalYear)
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, string $fiscalYear): ThirdPartyMovementsCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if ($text('tercero') === '') {
            throw new InvalidArgumentException('Falta información para poder generar el auxiliar: escoja el tercero.');
        }
        foreach ([$text('fecha'), $text('fecha2')] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Falta información para poder generar el auxiliar: revise las fechas.');
            }
        }

        return new ThirdPartyMovementsCriteria(
            $text('tercero'),
            $text('fecha'),
            $text('fecha2'),
            $fiscalYear,
            $text('cc'),
        );
    }
}
