<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionRetenciones;

/**
 * El documento de Tesorería donde se retuvo, se recaudó, se descontó o se pagó.
 */
enum DocumentoOrigen
{
    case Obligacion;
    case Egreso;
    case EgresoNoPresupuestal;
    case ReciboCaja;
    case RecaudoInterno;
    case RecaudoTransferencia;
    case Nomina;
    case PagoTerceros;
    case RecaudoSgr;
    case RecaudoPorClasificar;
    case NotaBancaria;

    public function label(): string
    {
        return match ($this) {
            self::Obligacion => 'Obligación',
            self::Egreso => 'Egreso',
            self::EgresoNoPresupuestal => 'Egreso no presupuestal',
            self::ReciboCaja => 'Recibo de caja',
            self::RecaudoInterno => 'Recaudo de ingresos internos',
            self::RecaudoTransferencia => 'Recaudo por transferencia',
            self::Nomina => 'Nómina',
            self::PagoTerceros => 'Pago de recaudo a terceros',
            self::RecaudoSgr => 'Recaudo por transferencia SGR',
            self::RecaudoPorClasificar => 'Recaudo por clasificar',
            self::NotaBancaria => 'Nota bancaria',
        };
    }

    /**
     * La dirección de su Ver, desde la raíz de la aplicación; '' si no tiene.
     */
    public function path(int $number): string
    {
        $screen = match ($this) {
            self::Obligacion => 'pagos/obligaciones',
            self::Egreso => 'pagos/egresos',
            self::EgresoNoPresupuestal => 'pagos/egreso-no-presupuestal',
            self::ReciboCaja => 'recaudos/recibos-caja',
            self::RecaudoInterno => 'recaudos/ingresos-internos',
            self::RecaudoTransferencia => 'recaudos/transferencia',
            self::PagoTerceros => 'pagos/terceros',
            self::RecaudoSgr => 'recaudos/transferencia-sgr',
            self::RecaudoPorClasificar => 'recaudos/por-clasificar',
            self::NotaBancaria => 'pagos/notas-bancarias',
            self::Nomina => '',
        };

        return $screen === '' ? '' : "/tesoreria/{$screen}/ver/{$number}";
    }
}
