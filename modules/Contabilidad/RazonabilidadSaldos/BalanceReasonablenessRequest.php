<?php

declare(strict_types=1);

namespace Modules\Contabilidad\RazonabilidadSaldos;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The Razonabilidad Saldos Finales screen's filters as it posts them: fecha
 * and fecha2 (Y-m-d) and cc (a cost center code, blank for all). A blank date
 * takes the legacy default: January 1 of this year for fecha and today for
 * fecha2.
 */
final class BalanceReasonablenessRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, ?DateTimeImmutable $today = null): BalanceReasonablenessCriteria
    {
        $today ??= new DateTimeImmutable('today');
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        $dateFrom = $text('fecha') !== '' ? $text('fecha') : $today->format('Y').'-01-01';
        $dateTo = $text('fecha2') !== '' ? $text('fecha2') : $today->format('Y-m-d');
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }
        if ($text('cc') !== '' && preg_match('/^[A-Za-z0-9]{1,2}$/', $text('cc')) !== 1) {
            throw new InvalidArgumentException('El centro de costo no es válido.');
        }

        return new BalanceReasonablenessCriteria($dateFrom, $dateTo, $text('cc'));
    }
}
