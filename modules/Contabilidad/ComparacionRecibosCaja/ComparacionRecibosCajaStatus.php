<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRecibosCaja;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the Comparar recibo de ingreso and recaudo servicios
 * públicos - contabilidad reports takes, as the legacy screens painted it.
 * Which statuses a row can take depends on the source (see
 * ComparacionRecibosCajaSource::statuses()).
 */
enum ComparacionRecibosCajaStatus: string implements ComparacionStatus
{
    /** The receipt and the voucher agree. */
    case Matching = '';

    /** Diferencias: the amounts differ in whole pesos (the legacy yellow). */
    case Difference = 'difference';

    /** Anulado: the receipt or its voucher is annulled, whatever the amounts (the legacy red). */
    case Annulled = 'annulled';

    /** Estado distinto: the receipt's status is not the voucher's S or N (the legacy purple). */
    case StatusMismatch = 'status_mismatch';

    /**
     * The legacy rule of each source, in its order:
     *
     * - cash receipts: annulled when the voucher is not active (S/N is N) or
     *   the receipt's status is N; otherwise a difference when the amounts
     *   differ;
     * - public services: a mismatch when the receipt's status is not the
     *   voucher's S or N (so a receipt of any status other than S or N is
     *   one); otherwise a difference when the amounts differ.
     *
     * @param  string  $treasuryStatus  the receipt's own status (S, N...)
     * @param  bool  $isVoucherActive  the voucher exists and its status is 1
     * @param  float  $difference  the receipt value minus the voucher debit (plus its credit, in the cash receipts), in whole pesos
     */
    public static function resolve(ComparacionRecibosCajaSource $source, string $treasuryStatus, bool $isVoucherActive, float $difference): self
    {
        if ($source === ComparacionRecibosCajaSource::CashReceipt) {
            if (! $isVoucherActive || $treasuryStatus === 'N') {
                return self::Annulled;
            }

            return $difference != 0 ? self::Difference : self::Matching;
        }

        if ($treasuryStatus !== ($isVoucherActive ? 'S' : 'N')) {
            return self::StatusMismatch;
        }

        return $difference != 0 ? self::Difference : self::Matching;
    }

    /**
     * The label of the status in the legend and the Excel, blank for the rows that match.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::Annulled => 'Anulado',
            self::StatusMismatch => 'Estado distinto',
        };
    }

    /**
     * {@inheritDoc}
     */
    public function tone(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'warning',
            self::Annulled => 'danger',
            self::StatusMismatch => 'info',
        };
    }
}
