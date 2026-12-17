<?php

declare(strict_types=1);

namespace Modules\Contabilidad\MovimientosPeriodo;

use InvalidArgumentException;

/**
 * The Movimientos por Periodo screen's filters as it posts them: fecha and
 * fecha2 (Y-m-d) and tipocomprobante (a voucher type code, blank for all).
 */
final class MovimientosPeriodoRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input): MovimientosPeriodoCriteria
    {
        $text = fn (string $key): string => trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');

        foreach ([$text('fecha'), $text('fecha2')] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Falta información para poder generar el auxiliar: revise las fechas.');
            }
        }
        if ($text('tipocomprobante') !== '' && preg_match('/^\d+$/', $text('tipocomprobante')) !== 1) {
            throw new InvalidArgumentException('El tipo de comprobante no es válido.');
        }

        return new MovimientosPeriodoCriteria($text('fecha'), $text('fecha2'), $text('tipocomprobante'));
    }
}
