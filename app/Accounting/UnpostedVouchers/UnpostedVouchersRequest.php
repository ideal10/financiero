<?php

declare(strict_types=1);

namespace App\Accounting\UnpostedVouchers;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The Comprobantes sin contabilización screen's filters as it posts them:
 * fecha and fecha2 (Y-m-d), tipocomprobante (a voucher type code, blank for
 * all) and compcero ('S' for "Comprobantes en cero"). A blank date takes the
 * legacy default: January 1 of this year for fecha and today for fecha2.
 */
final class UnpostedVouchersRequest
{
    /**
     * @param  array<string, mixed>  $input
     * @param  bool  $excludesReceipt916  whether the tenant's network includes u657666394_alcaldiarosa (see UnpostedVouchersCriteria)
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, bool $excludesReceipt916 = false, ?DateTimeImmutable $today = null): UnpostedVouchersCriteria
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
        if ($text('tipocomprobante') !== '' && preg_match('/^\d+$/', $text('tipocomprobante')) !== 1) {
            throw new InvalidArgumentException('El tipo de comprobante no es válido.');
        }

        return new UnpostedVouchersCriteria($dateFrom, $dateTo, $text('tipocomprobante'), $text('compcero') === 'S', $excludesReceipt916);
    }
}
