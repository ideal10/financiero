<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

/**
 * A message this side sends to AMS through the outbox (SalidasRepository),
 * named as the bridge contract names it.
 */
enum TipoSalida: string
{
    case PaymentReceipt = 'payment_receipt';

    case PaymentReceiptReversal = 'payment_receipt_reversal';

    /** Of an authorized invoice this side asked for (Acuerdos\FacturaVigenciasSaldadas). */
    case InvoiceAnnulment = 'invoice_annulment';

    /** After AMS_API_PATH. */
    public function path(): string
    {
        return match ($this) {
            self::PaymentReceipt => '/property-tax/payment-receipts',
            self::PaymentReceiptReversal => '/property-tax/payment-receipt-reversals',
            self::InvoiceAnnulment => '/property-tax/invoice-annulments',
        };
    }

    /**
     * The ones that mean AMS has it.
     *
     * @return list<string>
     */
    public function outcomes(): array
    {
        return match ($this) {
            self::PaymentReceipt => ['recorded'],
            self::PaymentReceiptReversal => ['reversed', 'nothing_to_reverse'],
            self::InvoiceAnnulment => ['recorded', 'nothing_to_reverse'],
        };
    }
}
