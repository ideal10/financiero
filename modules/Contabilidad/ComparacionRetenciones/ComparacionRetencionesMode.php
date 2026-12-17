<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

/**
 * The two ways the Comparar retenciones - contabilidad screen compares the
 * withholdings of a payment order with its accounting, which the entity picks
 * with its treasury parameters (Modules\Tesoreria\ParametrosContables::paysThroughPayables()):
 * the obligation (CxP) when it pays through payables, the disbursement
 * (egreso) when it does not.
 */
enum ComparacionRetencionesMode: string
{
    /** Comparar valor CxP contabilidad - CxP tesorería (cont-comparacxp.php). */
    case Payable = 'cxp';

    /** Comparar valor egreso contabilidad - egreso tesorería (cont-comparaegresocxp.php). */
    case Disbursement = 'egreso';

    public static function forPayablePayments(bool $paysThroughPayables): self
    {
        return $paysThroughPayables ? self::Payable : self::Disbursement;
    }

    /**
     * The voucher type (`comprobante_cab.tipo_comp`) the documents post: 11
     * for the obligations, 6 for the disbursements.
     */
    public function voucherType(): string
    {
        return match ($this) {
            self::Payable => '11',
            self::Disbursement => '6',
        };
    }

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::Payable => 'Comparar valor CxP contabilidad - CxP tesorería (retenciones)',
            self::Disbursement => 'Comparar valor egreso contabilidad - egreso tesorería (retenciones)',
        };
    }

    /**
     * The heading of the document number column.
     */
    public function documentLabel(): string
    {
        return match ($this) {
            self::Payable => 'Num. obligación',
            self::Disbursement => 'Num. egreso',
        };
    }

    /**
     * Whether the screen has the Medio de pago column (CSF or SSF).
     */
    public function hasPaymentMethod(): bool
    {
        return $this === self::Disbursement;
    }

    /**
     * The statuses the mode can produce, for its legend. The legacy pages
     * listed colours that no row of theirs could take (Anulado in both, and
     * Reversado in the disbursements).
     *
     * @return list<ComparacionRetencionesStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::Payable => [ComparacionRetencionesStatus::Reversed, ComparacionRetencionesStatus::Difference],
            self::Disbursement => [ComparacionRetencionesStatus::Difference, ComparacionRetencionesStatus::WithoutFunds],
        };
    }

    /**
     * The sentence shown when the period has no documents.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::Payable => 'No hay obligaciones en el periodo.',
            self::Disbursement => 'No hay egresos en el periodo.',
        };
    }

    /**
     * The name of the downloaded Excel.
     */
    public function fileName(): string
    {
        return match ($this) {
            self::Payable => 'comparar_retenciones_cxp.xlsx',
            self::Disbursement => 'comparar_retenciones_egreso.xlsx',
        };
    }
}
