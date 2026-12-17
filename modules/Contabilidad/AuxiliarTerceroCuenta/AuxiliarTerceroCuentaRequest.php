<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarTerceroCuenta;

use InvalidArgumentException;

/**
 * The Auxiliar por Tercero x Cuenta screen's filters as it posts them:
 * tercero, cuenta and cuenta2, fecha and fecha2 (Y-m-d) and cc. Only the
 * dates are required: the legacy screen also generated the report after the
 * third party was looked up, with whatever accounts were there.
 */
final class AuxiliarTerceroCuentaRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): AuxiliarTerceroCuentaCriteria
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

        return new AuxiliarTerceroCuentaCriteria(
            $text('cuenta'),
            $text('cuenta2'),
            $text('fecha'),
            $text('fecha2'),
            $text('tercero'),
            $text('cc'),
        );
    }

    /**
     * Reads the legacy link contract `?cuenta=&tercero=&fini=&ffin=` (the
     * dates as Y-m-d, or dd/mm/yyyy) into the screen's own query. As on the
     * legacy screen, it needs both the account and the third party, and the
     * account goes to both ends of the range.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function fromLegacyLink(array $query): array
    {
        $text = fn (string $key): string => trim(is_scalar($query[$key] ?? null) ? (string) $query[$key] : '');
        $date = fn (string $value): string => preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $value, $m) === 1 ? "{$m[3]}-{$m[2]}-{$m[1]}" : $value;

        if ($text('cuenta') === '' || $text('tercero') === '') {
            return [];
        }

        return array_filter([
            'tercero' => $text('tercero'),
            'cuenta' => $text('cuenta'),
            'cuenta2' => $text('cuenta'),
            'fecha' => $date($text('fini')),
            'fecha2' => $date($text('ffin')),
        ], fn (string $value): bool => $value !== '');
    }
}
