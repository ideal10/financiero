<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * The kind of disbursement whose bank is changed. Both are kept the same
 * way (a disbursement table with movement 201, a voucher and a change log
 * with the same columns), only in different tables.
 */
enum DisbursementBook: string
{
    /** Payments of payment orders (`tesoegresos`). */
    case Regular = 'regular';

    /** Payroll payments (`tesoegresosnomina`). */
    case Payroll = 'payroll';

    public function table(): string
    {
        return match ($this) {
            self::Regular => 'tesoegresos',
            self::Payroll => 'tesoegresosnomina',
        };
    }

    public function changeTable(): string
    {
        return match ($this) {
            self::Regular => 'tesoegresos_banco',
            self::Payroll => 'tesoegresosnomina_banco',
        };
    }

    /**
     * The function its bank changes are listed under in the audit report.
     */
    public function auditName(): string
    {
        return match ($this) {
            self::Regular => 'Cambio banco egreso',
            self::Payroll => 'Cambio banco egreso nómina',
        };
    }

    /**
     * What its `id_orden` is.
     */
    public function orderLabel(): string
    {
        return match ($this) {
            self::Regular => 'Orden de pago',
            self::Payroll => 'Nómina',
        };
    }

    /**
     * The `comprobante_det.tipo_comp` of the disbursement's voucher.
     */
    public function voucherType(): string
    {
        return match ($this) {
            self::Regular => '6',
            self::Payroll => '17',
        };
    }
}
