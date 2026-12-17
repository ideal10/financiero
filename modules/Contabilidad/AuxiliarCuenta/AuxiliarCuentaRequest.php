<?php

declare(strict_types=1);

namespace Modules\Contabilidad\AuxiliarCuenta;

use InvalidArgumentException;

/**
 * The Auxiliar por Cuenta screen's filters as it posts them: cuenta, fecha
 * and fecha2 (Y-m-d), cc, consolidado, cierre, resumido and sin_reversion.
 * Resumido and Sin reversión default to on, as the legacy screen opened.
 */
final class AuxiliarCuentaRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): AuxiliarCuentaCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
        $flag = fn (string $key, bool $default): bool => $text($key) === '' ? $default : $text($key) === '1';

        $account = $text('cuenta');
        if (preg_match('/^\d+$/', $account) !== 1) {
            throw new InvalidArgumentException('Digite una cuenta.');
        }
        foreach ([$text('fecha'), $text('fecha2')] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }

        return new AuxiliarCuentaCriteria(
            $account,
            $text('fecha'),
            $text('fecha2'),
            $text('cc'),
            $flag('consolidado', false),
            $flag('cierre', false),
            $flag('resumido', true),
            $flag('sin_reversion', true),
        );
    }

    /**
     * Reads the legacy link contract `?cod=&fec=dd/mm/yyyy&fec1=dd/mm/yyyy`
     * (with any of the screen's other filters) into the screen's own query.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, string>
     */
    public static function fromLegacyLink(array $query): array
    {
        $text = fn (string $key): string => trim(is_scalar($query[$key] ?? null) ? (string) $query[$key] : '');
        $date = fn (string $value): string => preg_match('#(\d{2})/(\d{2})/(\d{4})#', $value, $m) === 1 ? "{$m[3]}-{$m[2]}-{$m[1]}" : $value;

        $filters = [
            'cuenta' => $text('cod') !== '' ? $text('cod') : $text('cuenta'),
            'fecha' => $date($text('fec') !== '' ? $text('fec') : $text('fecha')),
            'fecha2' => $date($text('fec1') !== '' ? $text('fec1') : $text('fecha2')),
        ];
        foreach (['cc', 'consolidado', 'cierre', 'resumido', 'sin_reversion'] as $key) {
            $filters[$key] = $text($key);
        }

        return array_filter($filters, fn (string $value): bool => $value !== '');
    }
}
