<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRecibosCaja;

/**
 * The cash receipts the Comparar recibo de ingreso and recaudo servicios
 * públicos - contabilidad screens put next to their accounting voucher: each
 * source is a receipt table and the voucher type its receipts post.
 *
 * The value is what the screens post as `fuente`.
 */
enum CashReceiptVoucherSource: string
{
    /** Comparar recibo de ingreso (recibo de caja) - contabilidad (tesoreciboscaja). */
    case CashReceipt = 'recibos-caja';

    /** Comparar recaudo servicios públicos - contabilidad (servreciboscaja). */
    case PublicServiceReceipt = 'servicios-publicos';

    /**
     * The voucher type (`comprobante_cab.tipo_comp`) the receipts post.
     */
    public function voucherType(): string
    {
        return match ($this) {
            self::CashReceipt => '5',
            self::PublicServiceReceipt => '30',
        };
    }

    /**
     * The voucher type the double click opens: the cash receipt's (5) for both
     * sources, as the legacy public services page did, though its vouchers are
     * type 30.
     */
    public function openedVoucherType(): string
    {
        return '5';
    }

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::CashReceipt => 'Comparar recibo de ingreso (recibo de caja) - contabilidad',
            self::PublicServiceReceipt => 'Comparar recaudo servicios públicos - contabilidad',
        };
    }

    /**
     * The last segment of the screen's route
     * (contabilidad/herramientas/estado-comprobantes/{segment}).
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::CashReceipt => 'comparar-recibos-caja',
            self::PublicServiceReceipt => 'comparar-recaudo-servicios-publicos',
        };
    }

    /**
     * Whether the screen marks the receipts annulled in treasury in red text,
     * apart from their colour.
     */
    public function hasAnnulledText(): bool
    {
        return $this === self::PublicServiceReceipt;
    }

    /**
     * The statuses the source can produce, for its legend. The legacy pages
     * listed colours that no row of theirs could take.
     *
     * @return list<CashReceiptVoucherComparisonStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::CashReceipt => [CashReceiptVoucherComparisonStatus::Difference, CashReceiptVoucherComparisonStatus::Annulled],
            self::PublicServiceReceipt => [CashReceiptVoucherComparisonStatus::Difference, CashReceiptVoucherComparisonStatus::StatusMismatch],
        };
    }

    /**
     * The sentence shown when the period has no receipts.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::CashReceipt => 'No hay recibos de caja en el periodo.',
            self::PublicServiceReceipt => 'No hay recibos de servicios públicos en el periodo.',
        };
    }
}
