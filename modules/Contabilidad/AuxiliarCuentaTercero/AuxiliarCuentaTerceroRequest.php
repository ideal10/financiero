<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuentaTercero;

use InvalidArgumentException;

/**
 * The Auxiliar por Cuenta / Tercero screen's filters as it posts them:
 * cuenta and cuenta2, fecha and fecha2 (Y-m-d), tercero, cc and
 * consolidado. Only the dates are required, as on the legacy screen.
 */
final class AuxiliarCuentaTerceroRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): AuxiliarCuentaTerceroCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        foreach (['cuenta', 'cuenta2'] as $key) {
            if (preg_match('/^\d*$/', $text($key)) !== 1) {
                throw new InvalidArgumentException('Las cuentas solo llevan números.');
            }
        }
        foreach ([$text('fecha'), $text('fecha2')] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Falta información para poder generar el auxiliar: revise las fechas.');
            }
        }

        return new AuxiliarCuentaTerceroCriteria(
            $text('cuenta'),
            $text('cuenta2'),
            $text('fecha'),
            $text('fecha2'),
            $text('tercero'),
            $text('cc'),
            $text('consolidado') === '1',
        );
    }

    /**
     * Reads the legacy link contract `?cod=&fec=&fec1=` (the dates as
     * Y-m-d, or dd/mm/yyyy) into the screen's own query: the account goes
     * to both ends of the range, as the legacy screen did.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function fromLegacyLink(array $query): array
    {
        $text = fn (string $key): string => trim(is_scalar($query[$key] ?? null) ? (string) $query[$key] : '');
        $date = fn (string $value): string => preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $value, $m) === 1 ? "{$m[3]}-{$m[2]}-{$m[1]}" : $value;

        if ($text('cod') === '') {
            return [];
        }

        return array_filter([
            'cuenta' => $text('cod'),
            'cuenta2' => $text('cod'),
            'fecha' => $date($text('fec')),
            'fecha2' => $date($text('fec1')),
        ], fn (string $value): bool => $value !== '');
    }
}
