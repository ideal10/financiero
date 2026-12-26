<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

/**
 * El concepto de un recibo de caja (`tesoreciboscaja.descripcion`).
 *
 * Hasta la migración …000121 la columna guardaba 100 caracteres y uno más largo
 * quedaba cortado; el completo está en el comprobante o en la liquidación.
 */
final class ConceptoRecibo
{
    /** Lo que cabe en el recibo y en su comprobante. */
    public const int LENGTH = 500;

    private const int LEGACY_LENGTH = 100;

    /**
     * El concepto completo del recibo: el guardado o, si está cortado o vacío,
     * el de otro sitio.
     *
     * @param  string  $voucher  el de su comprobante, '' si no tiene
     * @param  string  $settlement  el de su liquidación
     */
    public static function of(string $saved, string $voucher, string $settlement): string
    {
        if ($saved === '') {
            return $settlement;
        }
        if (mb_strlen($saved) === self::LEGACY_LENGTH) {
            foreach ([$voucher, $settlement] as $full) {
                if (str_starts_with($full, $saved)) {
                    return $full;
                }
            }
        }

        return $saved;
    }

    /**
     * @throws InvalidReciboCaja si no cabe
     */
    public static function assertFits(string $concept): void
    {
        if (mb_strlen($concept) > self::LENGTH) {
            throw new InvalidReciboCaja('El concepto no puede tener más de '.self::LENGTH.' caracteres.');
        }
    }
}
