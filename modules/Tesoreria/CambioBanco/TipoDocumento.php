<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

use Modules\Tesoreria\ReciboCaja\ContribuyenteRecibo;

/**
 * Los documentos a los que se les puede cambiar el banco. El valor va en la
 * ruta (`tesoreria/cambio-banco/{tipo}/…`) y en `tesocambios_banco.tipo`.
 *
 * Para agregar otro basta un caso con su ficha y las columnas que escribe. No
 * están los traslados, las consignaciones ni las notas bancarias: tienen más de
 * una cuenta y se corrigen desde su propia pantalla.
 */
enum TipoDocumento: string
{
    case Egreso = 'egresos';
    case EgresoNomina = 'egresos-nomina';
    case EgresoNoPresupuestal = 'egresos-no-presupuestales';
    case PagoTerceros = 'pagos-terceros';
    case ReciboCaja = 'recibos-caja';
    case IngresoInterno = 'ingresos-internos';
    case RecaudoTransferencia = 'recaudos-transferencia';
    case RecaudoSgr = 'recaudos-sgr';
    case RecaudoPorClasificar = 'recaudos-por-clasificar';
    case VentaBienesServicios = 'ventas-bienes-servicios';
    case RetencionIca = 'retenciones-ica';
    case DevolucionComision = 'devoluciones-comision';
    case AbonoAcuerdo = 'abonos-acuerdo';

    /** La forma de los pagos que guardan el cheque y la transferencia en columnas distintas. */
    private const string METHOD_BY_COLUMN = "CASE WHEN r.cheque <> '' THEN 'cheque' WHEN r.transferencia <> '' THEN 'transferencia' ELSE '' END";

    private const string REFERENCE_BY_COLUMN = "IF(r.cheque <> '', r.cheque, r.transferencia)";

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    public function ficha(): FichaDocumento
    {
        return match ($this) {
            self::Egreso => new FichaDocumento(
                'Egreso',
                'el egreso',
                'Egresos',
                'Pagos de obligaciones',
                true,
                6,
                'tesoegresos',
                'id_egreso',
                'r.valorpago',
                'r.concepto',
                'r.tercero',
                'r.banco',
                'r.cuentabanco',
                auditFunction: 'Cambio banco egreso',
                movement: ['tipo_mov', '201'],
                withoutFunds: "r.pago = ''",
                method: 'r.pago',
                reference: 'r.cheque',
                related: ['Obligación', 'r.id_orden'],
                url: 'tesoreria/pagos/egresos/ver/',
            ),
            self::EgresoNomina => new FichaDocumento(
                'Egreso de nómina',
                'el egreso de nómina',
                'Egresos de nómina',
                'Pagos de nómina, planilla y descuentos',
                true,
                17,
                'tesoegresosnomina',
                'id_egreso',
                'r.valorpago',
                'r.concepto',
                'r.tercero',
                'r.banco',
                'r.cuentabanco',
                auditFunction: 'Cambio banco egreso nómina',
                movement: ['tipo_mov', '201'],
                withoutFunds: "r.medio_pago = 'SSF'",
                method: 'r.pago',
                reference: 'r.cheque',
                related: ['Nómina', 'r.id_orden'],
            ),
            self::EgresoNoPresupuestal => new FichaDocumento(
                'Egreso no presupuestal',
                'el egreso no presupuestal',
                'Egresos no presupuestales',
                'Pagos que no afectan el presupuesto de gastos',
                true,
                15,
                'tesopagotercerosvigant',
                'id_pago',
                'r.valor',
                'r.concepto',
                'r.tercero',
                'r.banco',
                '',
                auditFunction: 'Cambio banco egreso no presupuestal',
                withoutFunds: "r.modopago = 'SSF'",
                method: self::METHOD_BY_COLUMN,
                reference: self::REFERENCE_BY_COLUMN,
                url: 'tesoreria/pagos/egreso-no-presupuestal/ver/',
            ),
            self::PagoTerceros => new FichaDocumento(
                'Pago de recaudo a terceros',
                'el pago a terceros',
                'Pagos de recaudo a terceros',
                'Retenciones y recaudos que se giran a su dueño',
                true,
                12,
                'tesopagoterceros',
                'id_pago',
                'r.valor',
                'r.concepto',
                'r.tercero',
                'r.banco',
                '',
                auditFunction: 'Cambio banco pago a terceros',
                method: self::METHOD_BY_COLUMN,
                reference: self::REFERENCE_BY_COLUMN,
                url: 'tesoreria/pagos/terceros/ver/',
            ),
            self::ReciboCaja => new FichaDocumento(
                'Recibo de caja',
                'el recibo de caja',
                'Recibos de caja',
                'Predial, industria y comercio y otros recaudos',
                false,
                5,
                'tesoreciboscaja',
                'id_recibos',
                'r.valor',
                'r.descripcion',
                ContribuyenteRecibo::SQL,
                self::cashOr('r.recaudado'),
                '',
                auditFunction: 'Cambio banco recibo de caja',
                method: "IF(r.recaudado = 'caja', 'caja', '')",
                related: ['Liquidación', 'r.id_recaudo'],
                url: 'tesoreria/recaudos/recibos-caja/ver/',
            ),
            self::IngresoInterno => new FichaDocumento(
                'Recaudo de ingresos internos',
                'el recaudo de ingresos internos',
                'Recaudos de ingresos internos',
                'Ingresos internos ya recaudados',
                false,
                25,
                'tesosinreciboscaja',
                'id_recibos',
                'r.valor',
                self::internalSettlement('concepto'),
                self::internalSettlement('tercero'),
                self::cashOr('r.recaudado'),
                '',
                auditFunction: 'Cambio banco ingreso interno',
                movement: ['tipo_mov', '101'],
                method: "IF(r.recaudado = 'caja', 'caja', '')",
                related: ['Liquidación', 'r.id_recaudo'],
                url: 'tesoreria/recaudos/ingresos-internos/ver/',
            ),
            self::RecaudoTransferencia => new FichaDocumento(
                'Recaudo por transferencia',
                'el recaudo por transferencia',
                'Recaudos por transferencia',
                'Transferencias que recibe la entidad',
                false,
                14,
                'tesorecaudotransferencia',
                'id_recaudo',
                'r.valortotal',
                'r.concepto',
                'r.tercero',
                '',
                'r.ncuentaban',
                auditFunction: 'Cambio banco recaudo transferencia',
                movement: ['tipo_mov', '101'],
                withoutFunds: "COALESCE(r.mediopago, '') NOT IN ('1', '')",
                related: ['Liquidación', 'r.idcomp'],
                url: 'tesoreria/recaudos/transferencia/ver/',
            ),
            self::RecaudoSgr => new FichaDocumento(
                'Recaudo por transferencia SGR',
                'el recaudo SGR',
                'Recaudos por transferencia SGR',
                'Transferencias del Sistema General de Regalías',
                false,
                46,
                'tesorecaudotransferenciasgr',
                'id_recaudo',
                'r.valortotal',
                'r.concepto',
                'r.tercero',
                '',
                'r.ncuentaban',
                auditFunction: 'Cambio banco recaudo SGR',
                movement: ['tipo_mov', '101'],
                url: 'tesoreria/recaudos/transferencia-sgr/ver/',
                needsVoucher: false,
            ),
            self::RecaudoPorClasificar => new FichaDocumento(
                'Recaudo por clasificar',
                'el recaudo por clasificar',
                'Recaudos por clasificar',
                'Consignaciones que aún no se identifican',
                false,
                27,
                'tesosinidentificar',
                'id_recaudo',
                'r.valortotal',
                'r.concepto',
                'r.tercero',
                '',
                'r.ncuentaban',
                auditFunction: 'Cambio banco recaudo por clasificar',
                movement: ['tipo_mov', '201'],
                url: 'tesoreria/recaudos/por-clasificar/ver/',
            ),
            self::VentaBienesServicios => new FichaDocumento(
                'Recaudo de bienes y servicios',
                'el recaudo de bienes y servicios',
                'Recaudos de bienes y servicios',
                'Ventas de la entidad ya recaudadas',
                false,
                42,
                'teso_ingreso_bienes_servicios',
                'id_recibos',
                'r.neto_pagar',
                'r.concepto',
                'r.tercero',
                "IF(r.cuentabanco <> '', r.cuentabanco, r.cuentacaja)",
                '',
                auditFunction: 'Cambio banco recaudo de bienes y servicios',
                movement: ['tipo_mov', '201'],
                method: "IF(r.cuentabanco = '', 'caja', '')",
                related: ['Liquidación', 'r.id_recaudo'],
                url: 'tesoreria/recaudos/bienes-servicios/ver/',
            ),
            self::RetencionIca => new FichaDocumento(
                'Retención de industria y comercio',
                'la retención de ICA',
                'Retenciones de industria y comercio',
                'Lo que declaran los agentes de retención',
                false,
                43,
                'tesoindustriaretenciones_cab',
                'id',
                'r.valor',
                'r.concepto',
                'r.tercero',
                '',
                'r.banco',
                auditFunction: 'Cambio banco retención ICA',
                url: 'tesoreria/ica/ver/',
            ),
            self::DevolucionComision => new FichaDocumento(
                'Devolución de comisión',
                'la devolución de comisión',
                'Devoluciones de comisión',
                'Viáticos que se devuelven a la entidad',
                false,
                49,
                'teso_devolucion_comision',
                'id',
                'r.valor_devolucion',
                'r.detalle',
                "(SELECT o.tercero FROM tesoordenpago AS o WHERE o.id_orden = r.cod_obligacion AND o.tipo_mov = '201' LIMIT 1)",
                'r.cuenta_contable',
                'r.cuenta_bancaria',
                auditFunction: 'Cambio banco devolución de comisión',
                related: ['Obligación', 'r.cod_obligacion'],
                url: 'tesoreria/pagos/devolucion-comision/ver/',
            ),
            self::AbonoAcuerdo => new FichaDocumento(
                'Abono a acuerdo de pago',
                'el abono',
                'Abonos a acuerdos de pago',
                'Cuotas de los acuerdos de predial',
                false,
                34,
                'tesoabono',
                'id_abono',
                'r.valortotal',
                'r.concepto',
                'r.tercero',
                self::cashOr('r.recaudado'),
                '',
                auditFunction: 'Cambio banco abono a acuerdo',
                movement: ['tipomovimiento', '201'],
                method: "IF(r.recaudado = 'caja', 'caja', '')",
                related: ['Acuerdo', 'r.idacuerdo'],
            ),
        };
    }

    /**
     * Lo que cambia en la fila del documento. Lo que se había recibido en caja
     * queda recibido en el banco.
     *
     * @return array<string, string> columna => valor
     */
    public function columns(SolicitudCambio $request, CuentaDestino $account): array
    {
        $isCheque = $request->method === SolicitudCambio::CHEQUE;

        return match ($this) {
            self::Egreso, self::EgresoNomina => ['banco' => $account->account, 'cuentabanco' => $account->number, 'pago' => $request->method, 'cheque' => $request->reference],
            self::EgresoNoPresupuestal, self::PagoTerceros => ['banco' => $account->account, 'cheque' => $isCheque ? $request->reference : '', 'transferencia' => $isCheque ? '' : $request->reference],
            self::ReciboCaja, self::IngresoInterno, self::AbonoAcuerdo => ['cuentabanco' => $account->account, 'cuentacaja' => '', 'recaudado' => 'banco'],
            self::VentaBienesServicios => ['cuentabanco' => $account->account, 'cuentacaja' => ''],
            self::RecaudoTransferencia, self::RecaudoSgr, self::RecaudoPorClasificar => ['ncuentaban' => $account->number, 'banco' => $account->holder],
            self::RetencionIca => ['banco' => $account->number],
            self::DevolucionComision => ['cuenta_bancaria' => $account->number, 'cuenta_contable' => $account->account],
        };
    }

    private static function cashOr(string $collectedBy): string
    {
        return "IF({$collectedBy} = 'caja', r.cuentacaja, r.cuentabanco)";
    }

    private static function internalSettlement(string $column): string
    {
        return "(SELECT c.{$column} FROM tesosinrecaudos AS c WHERE c.id_recaudo = r.id_recaudo AND c.tipo_mov = r.tipo_mov LIMIT 1)";
    }
}
