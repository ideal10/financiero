<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The filters of the Estado comprobantes report screens as they post them:
 * fecha and fecha2 (Y-m-d) and tipocomprobante (a voucher type code, blank
 * for all). A blank date takes the legacy default: January 1 of this year for
 * fecha and today for fecha2.
 */
final class ComprobanteReportRequest
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException with a message for the user when a filter is wrong
     */
    public static function criteria(array $input, ?DateTimeImmutable $today = null): ComprobanteReportCriteria
    {
        [$dateFrom, $dateTo] = self::dateRange($input, $today);

        return new ComprobanteReportCriteria($dateFrom, $dateTo, self::voucherType($input));
    }

    /**
     * fecha and fecha2, with the legacy defaults when blank.
     *
     * @param  array<string, mixed>  $input
     * @return array{0: string, 1: string}
     *
     * @throws InvalidArgumentException when a date is not a real Y-m-d date
     */
    public static function dateRange(array $input, ?DateTimeImmutable $today = null): array
    {
        $today ??= new DateTimeImmutable('today');
        $dateFrom = self::text($input, 'fecha') !== '' ? self::text($input, 'fecha') : $today->format('Y').'-01-01';
        $dateTo = self::text($input, 'fecha2') !== '' ? self::text($input, 'fecha2') : $today->format('Y-m-d');
        foreach ([$dateFrom, $dateTo] as $date) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('Las fechas no son válidas.');
            }
        }

        return [$dateFrom, $dateTo];
    }

    /**
     * tipocomprobante, blank for every type.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException when it is not a voucher type code
     */
    public static function voucherType(array $input): string
    {
        $voucherType = self::text($input, 'tipocomprobante');
        if ($voucherType !== '' && preg_match('/^\d+$/', $voucherType) !== 1) {
            throw new InvalidArgumentException('El tipo de comprobante no es válido.');
        }

        return $voucherType;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return trim(is_scalar($input[$key] ?? null) ? (string) $input[$key] : '');
    }
}
