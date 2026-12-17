<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentas;

use InvalidArgumentException;

/**
 * The Auxiliar de varias cuentas screen's filters as it posts them: cuenta and
 * cuenta2, fecha and fecha2 (Y-m-d), cc, consolidado, resumido and
 * sin_reversion. The boxes default to off, as the legacy screen opened. The
 * initial account may be blank (every account up to the final one, as the
 * legacy BETWEEN '' did); the final one may not, since without it the legacy
 * screen found nothing.
 */
final class AccountRangeLedgerRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): AccountRangeLedgerCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if ($text('cuenta') !== '' && preg_match('/^\d+$/', $text('cuenta')) !== 1) {
            throw new InvalidArgumentException('La cuenta inicial no es válida.');
        }
        if (preg_match('/^\d+$/', $text('cuenta2')) !== 1) {
            throw new InvalidArgumentException('Digite la cuenta final.');
        }
        foreach ([$text('fecha'), $text('fecha2')] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }

        return new AccountRangeLedgerCriteria(
            $text('cuenta'),
            $text('cuenta2'),
            $text('fecha'),
            $text('fecha2'),
            $text('cc'),
            $text('consolidado') === '1',
            $text('resumido') === '1',
            $text('sin_reversion') === '1',
        );
    }
}
