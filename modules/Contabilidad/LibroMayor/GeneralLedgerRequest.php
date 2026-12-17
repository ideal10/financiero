<?php

declare(strict_types=1);

namespace Modules\Contabilidad\LibroMayor;

use InvalidArgumentException;

/**
 * The Libro mayor y balances screen's filters as it posts them, with the
 * legacy field names: nivel, anio, periodo1 (the month), cc, consolidado and
 * cierre ("1" when on).
 */
final class GeneralLedgerRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): GeneralLedgerCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        if (preg_match('/^\d+$/', $text('nivel')) !== 1 || (int) $text('nivel') < 1) {
            throw new InvalidArgumentException('Seleccione el nivel.');
        }
        if (preg_match('/^\d{1,2}$/', $text('periodo1')) !== 1 || (int) $text('periodo1') < 1 || (int) $text('periodo1') > 12) {
            throw new InvalidArgumentException('Seleccione el mes.');
        }
        if (preg_match('/^\d{4}$/', $text('anio')) !== 1) {
            throw new InvalidArgumentException('Seleccione el año.');
        }
        if ($text('cc') !== '' && preg_match('/^[A-Za-z0-9]+$/', $text('cc')) !== 1) {
            throw new InvalidArgumentException('El centro de costo no es válido.');
        }

        return new GeneralLedgerCriteria(
            (int) $text('nivel'),
            (int) $text('anio'),
            (int) $text('periodo1'),
            $text('cc'),
            $text('consolidado') === '1',
            $text('cierre') === '1',
        );
    }
}
