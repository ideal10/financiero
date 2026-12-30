<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionDocumentoOrigen;

use Modules\Contabilidad\EstadoComprobantes\ComparacionStatus;

/**
 * The colour a row of the payroll - egresos screens takes, as the legacy
 * pages painted it. The other source document screens never coloured a row.
 */
enum ComparacionDocumentoOrigenStatus: string implements ComparacionStatus
{
    case Matching = '';

    /** Otro tipo: a movement that is neither a payroll settlement (4) nor a payroll disbursement (17) voucher (the legacy pink). */
    case OtherType = 'other_type';

    /**
     * The payroll pages marked every movement whose voucher type is not 4 or
     * 17.
     */
    public static function forPayrollType(int $voucherType): self
    {
        return $voucherType !== 4 && $voucherType !== 17 ? self::OtherType : self::Matching;
    }

    /**
     * The label of the status in the legend and the Excel, blank for the rows with none.
     */
    public function label(): string
    {
        return match ($this) {
            self::Matching => '',
            self::OtherType => 'Otro tipo',
        };
    }

    /**
     * {@inheritDoc}
     */
    public function tone(): string
    {
        return match ($this) {
            self::Matching => '',
            self::OtherType => 'info',
        };
    }
}
