<?php

declare(strict_types=1);

namespace Modules\Tesoreria;

/**
 * Los documentos de Tesorería que toman sus firmantes de "Firmas pdf"
 * (Administración > Recursos). El valor es la llave con que las migraciones
 * …000115_add_llave_adm_firma y …000117 los registraron (`adm_firma.llave`): el id cambia de
 * una entidad a otra y el nombre se puede editar en esa pantalla.
 */
enum DocumentoFirmado: string
{
    case TrasladoBancario = 'tesoreria.traslado-bancario';
    case ReciboCaja = 'tesoreria.recibo-caja';
    case Consignacion = 'tesoreria.consignacion';
    case DevolucionComision = 'tesoreria.devolucion-comision';
    /** La liquidación y su factura de venta. */
    case LiquidacionOtrosTributos = 'tesoreria.liquidacion-otros-tributos';
    case LiquidacionIngresosInternos = 'tesoreria.liquidacion-ingresos-internos';
    case LiquidacionTransferencia = 'tesoreria.liquidacion-transferencia';
    case LiquidacionBienesServicios = 'tesoreria.liquidacion-bienes-servicios';
    case RecaudoIngresosInternos = 'tesoreria.recaudo-ingresos-internos';
    case RecaudoTransferencia = 'tesoreria.recaudo-transferencia';
    case RecaudoTransferenciaSgr = 'tesoreria.recaudo-transferencia-sgr';
    case RecaudoPorClasificar = 'tesoreria.recaudo-por-clasificar';
    case IngresoIdentificado = 'tesoreria.ingreso-identificado';
    case IngresoBienesServicios = 'tesoreria.ingreso-bienes-servicios';
    case Superavit = 'tesoreria.superavit';
    case Reserva = 'tesoreria.reserva';
    case EgresoNoPresupuestal = 'tesoreria.egreso-no-presupuestal';
}
