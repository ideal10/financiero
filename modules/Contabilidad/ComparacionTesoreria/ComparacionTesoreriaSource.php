<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionTesoreria;

/**
 * The treasury documents the Comparar ... - contabilidad screens put next to
 * their accounting voucher: each source is a treasury table and the voucher
 * type its documents post.
 *
 * The value is what the screens post as `fuente`.
 */
enum ComparacionTesoreriaSource: string
{
    /** Comparar traslados bancarios - contabilidad (tesotraslados). */
    case BankTransfer = 'traslados';

    /** Comparar pagos recaudos terceros - contabilidad (tesopagoterceros). */
    case ThirdPartyPayment = 'recaudo-terceros';

    /** Comparar pagos otros egresos - contabilidad (tesopagotercerosvigant). */
    case OtherDisbursement = 'otros-egresos';

    /**
     * The voucher type (`comprobante_cab.tipo_comp`) the documents post.
     */
    public function voucherType(): string
    {
        return match ($this) {
            self::BankTransfer => '10',
            self::ThirdPartyPayment => '12',
            self::OtherDisbursement => '15',
        };
    }

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::BankTransfer => 'Comparar traslados bancarios - contabilidad',
            self::ThirdPartyPayment => 'Comparar pagos recaudos terceros - contabilidad',
            self::OtherDisbursement => 'Comparar pagos otros egresos - contabilidad',
        };
    }

    /**
     * The last segment of the screen's route
     * (contabilidad/herramientas/estado-comprobantes/{segment}).
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::BankTransfer => 'comparar-traslados-bancarios',
            self::ThirdPartyPayment => 'comparar-recaudo-terceros',
            self::OtherDisbursement => 'comparar-otros-egresos',
        };
    }

    /**
     * The sentence shown when the period has no documents.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::BankTransfer => 'No hay traslados bancarios en el periodo.',
            self::ThirdPartyPayment => 'No hay pagos de recaudos de terceros en el periodo.',
            self::OtherDisbursement => 'No hay pagos de otros egresos en el periodo.',
        };
    }
}
