<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoTerceros;

/**
 * El documento en que se retuvo o se recaudó lo que se paga
 * (`tesopagoterceros_det.origen`; su número va en `consecutivo`).
 */
enum OrigenPago: string
{
    case Nomina = 'nomina';
    case EgresoNoPresupuestal = 'egreso-no-ppto';
    /** La retención se causa en la orden (`tesoparametros.conta_pago` = 1). */
    case OrdenPago = 'orden-pago';
    /** La retención se causa al girar. */
    case Egreso = 'egreso';
    case Liquidacion = 'liquidacion';
    case IngresoInterno = 'ingreso-interno';
    case Transferencia = 'transferencia';

    public function label(): string
    {
        return match ($this) {
            self::Nomina => 'Nómina',
            self::EgresoNoPresupuestal => 'Egreso no presupuestal',
            self::OrdenPago => 'Orden de pago',
            self::Egreso => 'Egreso',
            self::Liquidacion => 'Liquidación de otros tributos',
            self::IngresoInterno => 'Liquidación de ingresos internos',
            self::Transferencia => 'Liquidación por transferencia',
        };
    }
}
