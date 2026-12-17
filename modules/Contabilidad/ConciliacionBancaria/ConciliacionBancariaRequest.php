<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use InvalidArgumentException;

/**
 * The Informe Conciliación screen's filters as it posts them: fechai and
 * fechaf (Y-m-d). As on the legacy screen, both are required.
 */
final class ConciliacionBancariaRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): ConciliacionBancariaCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        $dateFrom = $text('fechai');
        $dateTo = $text('fechaf');
        if ($dateFrom === '' || $dateTo === '') {
            throw new InvalidArgumentException('Debe ingresar fechas para el informe');
        }
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }

        return new ConciliacionBancariaCriteria($dateFrom, $dateTo);
    }
}
