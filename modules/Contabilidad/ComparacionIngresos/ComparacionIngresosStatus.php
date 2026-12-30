<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionIngresos;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the Comparar ... - contabilidad income reports takes,
 * as the legacy screens painted it. Which statuses a row can take depends on
 * the source (see ComparacionIngresosSource::statuses()).
 */
enum ComparacionIngresosStatus: string implements ComparacionStatus
{
    /** The income and the voucher agree (or, for the transfers with funds, differ by less than 100). */
    case Matching = '';

    /** Diferencias: the income and the voucher differ (the legacy yellow or red). */
    case Difference = 'difference';

    /** SSF: a collection by transfer without funds, whatever the amounts (the legacy green). */
    case WithoutFunds = 'without_funds';

    /** Sin causación contable: the other collection's voucher says it needs none (the legacy teal). */
    case NoPostingRequired = 'no_posting_required';

    /** What the voucher concept of a collection that needs no posting starts with. */
    public const string NO_POSTING_CONCEPT = 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE';

    /**
     * The legacy rule of each source:
     *
     * - internal income and ICA withholdings: a difference of cents or more;
     * - collections to classify: a difference of 100 or more, either way, not rounded;
     * - collections by transfer: SSF always; with funds (CSF), a difference of 100 or more;
     * - other collections and the liquidations of internal income and of collections by transfer: a difference of cents or more, which is "sin
     *   causación contable" when the voucher concept says so.
     *
     * @param  string|null  $paymentMethod  CSF or SSF, for the collections by transfer
     * @param  string  $concept  the voucher concept, for the other collections
     */
    public static function resolve(ComparacionIngresosSource $source, float $difference, ?string $paymentMethod = null, string $concept = ''): self
    {
        return match ($source) {
            ComparacionIngresosSource::InternalIncome, ComparacionIngresosSource::IcaWithholding => round($difference, 2) != 0 ? self::Difference : self::Matching,
            ComparacionIngresosSource::UnclassifiedCollection => $difference <= -100 || $difference >= 100 ? self::Difference : self::Matching,
            ComparacionIngresosSource::TransferCollection => $paymentMethod === 'CSF'
                ? ($difference <= -100 || $difference >= 100 ? self::Difference : self::Matching)
                : self::WithoutFunds,
            ComparacionIngresosSource::OtherCollection, ComparacionIngresosSource::InternalIncomeLiquidation, ComparacionIngresosSource::TransferCollectionLiquidation => round($difference, 2) != 0
                ? (str_starts_with($concept, self::NO_POSTING_CONCEPT) ? self::NoPostingRequired : self::Difference)
                : self::Matching,
        };
    }

    /**
     * The label of the status in the legend and the Excel, blank for the rows that match.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::Difference => 'Diferencias',
            self::WithoutFunds => 'SSF',
            self::NoPostingRequired => 'Sin causación contable',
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
            self::WithoutFunds, self::NoPostingRequired => 'success',
        };
    }
}
