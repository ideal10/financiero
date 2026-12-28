<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Informe;

use Illuminate\Database\Connection;
use Modules\Tesoreria\DeclaracionIca\ActividadesIca;
use Modules\Tesoreria\DeclaracionRetenciones\ConceptoDeclarado;
use Modules\Tesoreria\DeclaracionRetenciones\DeclaracionCatalog;
use Modules\Tesoreria\Informe\Lector\ActividadIcaReader;
use Modules\Tesoreria\Informe\Lector\ComisionesReader;
use Modules\Tesoreria\Informe\Lector\CuentasPorPagarReader;
use Modules\Tesoreria\Informe\Lector\NotasBancariasReader;
use Modules\Tesoreria\Informe\Lector\PagosReader;
use Modules\Tesoreria\Informe\Lector\PredialReader;
use Modules\Tesoreria\Informe\Lector\PrescripcionesReader;
use Modules\Tesoreria\Informe\Lector\RecaudosReader;
use Modules\Tesoreria\Informe\Lector\RetencionesDetalladoReader;
use Modules\Tesoreria\Informe\Lector\RetencionesGeneralReader;
use Modules\Tesoreria\Informe\Lector\RetencionesInforme;
use Modules\Tesoreria\Informe\Lector\SaldosBancosReader;
use Modules\Tesoreria\Informe\Lector\SaldosNominaReader;
use Modules\Tesoreria\Informe\Lector\SaldosRpReader;
use Modules\Tesoreria\Informe\Lector\SobretasaAmbientalReader;
use mysqli;

/**
 * Los informes de tres opciones del menú de Tesorería: Informes de Tesorería,
 * Informes de Retenciones y Reporte de actividad ICA. El valor es el final de su dirección.
 */
enum InformeTesoreria: string
{
    case SaldosBancos = 'saldos-bancos';
    case NotasBancarias = 'notas-bancarias';
    case Recaudos = 'recaudos';
    case Pagos = 'pagos';
    case Comisiones = 'comisiones';
    case CuentasPorPagar = 'cuentas-por-pagar';
    case SaldosNomina = 'saldos-nomina';
    case SaldosRp = 'saldos-rp';
    case Predial = 'predial';
    case Prescripciones = 'prescripciones';
    case SobretasaAmbiental = 'sobretasa-ambiental';
    case RetencionesGeneral = 'general';
    case RetencionesDetallado = 'detallado';
    case ActividadIca = 'reporte';

    public const string ACTIVE = 'vigentes';

    public const string ANNULLED = 'anulados';

    private const array STATUSES = [self::ACTIVE => 'Vigentes', self::ANNULLED => 'Anulados y reversados'];

    public function ficha(): FichaInforme
    {
        return match ($this) {
            self::SaldosBancos => new FichaInforme(
                'Bancos',
                'Saldos de bancos',
                'Saldos de cuentas bancarias',
                'Cuánto tiene en libros cada cuenta bancaria a una fecha',
                'El saldo es el de contabilidad al final de ese día, el mismo del Balance de prueba.',
                'Cuenta, banco o cuenta contable',
                isAtDate: true,
                statuses: ['activas' => 'Activas', 'inactivas' => 'Inactivas', 'todas' => 'Todas'],
                only: 'Solo las que tienen saldo',
            ),
            self::NotasBancarias => new FichaInforme(
                'Bancos',
                'Notas bancarias',
                'Notas bancarias',
                'Los gastos y los rendimientos que cobró o pagó el banco, línea por línea',
                'Las fechas son las de la nota.',
                'Número, concepto o documento del banco',
                statuses: self::STATUSES,
                types: ['I' => 'Ingresos', 'G' => 'Gastos'],
                hasAccount: true,
            ),
            self::Recaudos => new FichaInforme(
                'Recaudos',
                'Recaudos',
                'Recaudos de Tesorería',
                'Todo lo que entró: por documento, por cuenta bancaria y por concepto de ingreso',
                'Las fechas son las del recaudo.',
                'Número, contribuyente o concepto',
                types: RecaudosReader::TYPES,
                statuses: self::STATUSES,
                hasAccount: true,
                hasThirdParty: true,
                conceptLabel: 'Concepto de ingreso',
            ),
            self::Pagos => new FichaInforme(
                'Pagos',
                'Pagos',
                'Pagos de Tesorería',
                'Todo lo que se pagó: egresos, nómina, terceros y no presupuestales',
                'Las fechas son las del pago.',
                'Número, beneficiario o concepto',
                types: PagosReader::TYPES,
                statuses: self::STATUSES,
                only: 'Solo con retenciones o descuentos',
                hasAccount: true,
                hasThirdParty: true,
            ),
            self::Comisiones => new FichaInforme(
                'Pagos',
                'Comisiones y viáticos',
                'Comisiones por legalizar',
                'Lo girado en comisiones, lo legalizado, lo devuelto y lo que falta',
                'Las fechas son las de la obligación. Lo legalizado y lo devuelto llegan hasta la fecha final.',
                'Obligación, beneficiario o concepto',
                isYearly: true,
                only: 'Solo pendientes por legalizar',
                hasThirdParty: true,
            ),
            self::CuentasPorPagar => new FichaInforme(
                'Saldos por ejecutar y pagar',
                'Cuentas por pagar',
                'Obligaciones y cuentas por pagar',
                'Las obligaciones, lo pagado y lo que se debe de cada una',
                'Las fechas son las de la obligación. Lo pagado llega hasta la fecha final.',
                'Obligación, beneficiario o concepto',
                isYearly: true,
                statuses: CuentasPorPagarReader::SITUATIONS,
                hasThirdParty: true,
            ),
            self::SaldosNomina => new FichaInforme(
                'Saldos por ejecutar y pagar',
                'Nómina por pagar',
                'Nómina aprobada por pagar',
                'Los rubros de la nómina aprobada que no se han pagado del todo',
                'Las fechas son las de la nómina. Lo pagado llega hasta la fecha final.',
                'Nómina, rubro, fuente o beneficiario',
                isYearly: true,
                only: 'Solo con saldo',
                isOnlyDefault: true,
            ),
            self::SaldosRp => new FichaInforme(
                'Saldos por ejecutar y pagar',
                'Saldos de RP',
                'Saldos de registros presupuestales',
                'Los registros presupuestales y lo que falta por obligar',
                'Las fechas son las de expedición del RP. El saldo es el de hoy.',
                'RP, contrato o concepto',
                isYearly: true,
                only: 'Solo con saldo',
                isOnlyDefault: true,
                hasThirdParty: true,
            ),
            self::Predial => new FichaInforme(
                'Predial',
                'Predial recaudado',
                'Impuesto predial recaudado',
                'Lo pagado de predial, por predio y por vigencia',
                'Las fechas son las del recibo de caja.',
                'Recibo, cédula catastral o contribuyente',
            ),
            self::Prescripciones => new FichaInforme(
                'Predial',
                'Prescripciones',
                'Prescripciones de predial',
                'Las vigencias prescritas y el impuesto que se dejó de cobrar',
                'Las fechas son las de la prescripción.',
                'Resolución, cédula catastral o dirección',
                isYearly: true,
            ),
            self::SobretasaAmbiental => new FichaInforme(
                'Predial',
                'Sobretasa ambiental',
                'Sobretasa ambiental: presupuesto y contabilidad',
                'Lo que registró cada recibo en presupuesto y en contabilidad, y la diferencia',
                'Las fechas son las del recibo de caja.',
                'Recibo o contribuyente',
                only: 'Solo con diferencias',
                isOnlyDefault: true,
            ),
            self::RetencionesGeneral => new FichaInforme(
                'Retenciones',
                'General',
                'Informe general de retenciones',
                'Cuánto se retuvo por cada retención, destino y mes',
                'Las fechas son las del documento que causó la retención. Doble clic en una retención abre su detalle.',
                'Documento, beneficiario o concepto',
                isYearly: true,
                types: RetencionesInforme::DESTINATIONS,
                statuses: RetencionesInforme::STATUSES,
                only: 'Solo las que tienen valor',
                isOnlyDefault: true,
                hasThirdParty: true,
                conceptLabel: 'Retención',
                typeLabel: 'Destino',
            ),
            self::RetencionesDetallado => new FichaInforme(
                'Retenciones',
                'Detallado',
                'Informe detallado de retenciones',
                'A quién se le retuvo, en cuál documento y sobre qué base',
                'Las fechas son las del documento que causó la retención. Doble clic en una fila abre el documento.',
                'Documento, beneficiario o concepto',
                isYearly: true,
                types: RetencionesInforme::DESTINATIONS,
                statuses: RetencionesInforme::STATUSES,
                hasThirdParty: true,
                conceptLabel: 'Retención',
                typeLabel: 'Destino',
            ),
            self::ActividadIca => new FichaInforme(
                'Industria y comercio',
                'Reporte de actividad ICA',
                'Recaudo de ICA por actividad',
                'Lo recaudado de industria y comercio, con la actividad y lo que declaró cada contribuyente',
                'Las fechas son las del recibo de caja. Doble clic en una fila abre la declaración.',
                'Recibo, declaración o contribuyente',
                isYearly: true,
                hasThirdParty: true,
                conceptLabel: 'Actividad',
            ),
        };
    }

    public function reader(FuentesInforme $sources): LectorInforme
    {
        return match ($this) {
            self::SaldosBancos => new SaldosBancosReader($sources),
            self::NotasBancarias => new NotasBancariasReader($sources),
            self::Recaudos => new RecaudosReader($sources),
            self::Pagos => new PagosReader($sources),
            self::Comisiones => new ComisionesReader($sources),
            self::CuentasPorPagar => new CuentasPorPagarReader($sources),
            self::SaldosNomina => new SaldosNominaReader($sources),
            self::SaldosRp => new SaldosRpReader($sources),
            self::Predial => new PredialReader($sources),
            self::Prescripciones => new PrescripcionesReader($sources),
            self::SobretasaAmbiental => new SobretasaAmbientalReader($sources),
            self::RetencionesGeneral => new RetencionesGeneralReader($sources),
            self::RetencionesDetallado => new RetencionesDetalladoReader($sources),
            self::ActividadIca => new ActividadIcaReader($sources),
        };
    }

    /**
     * Lo que se puede escoger en el filtro de conceptos.
     *
     * @return array<string, string>  clave => nombre
     */
    public function concepts(Connection $db, mysqli $connection): array
    {
        return match (true) {
            $this === self::Recaudos => RecaudosReader::concepts($db),
            $this === self::ActividadIca => (new ActividadesIca($db))->used(),
            in_array($this, self::retenciones(), true) => array_column(array_map(
                static fn (ConceptoDeclarado $concept): array => [$concept->key(), $concept->label()],
                array_filter((new DeclaracionCatalog($connection))->concepts(), static fn (ConceptoDeclarado $concept): bool => $concept->kind === ConceptoDeclarado::WITHHOLDING),
            ), 1, 0),
            default => [],
        };
    }

    /**
     * @return list<self>  los de la opción Informes de Retenciones
     */
    public static function retenciones(): array
    {
        return [self::RetencionesGeneral, self::RetencionesDetallado];
    }

    /**
     * @return list<self>  los de la opción Informes de Tesorería
     */
    public static function tesoreria(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $report): bool => ! in_array($report, [...self::retenciones(), ...self::ica()], true)));
    }

    /**
     * @return list<self>  el de la opción Reporte de actividad ICA
     */
    public static function ica(): array
    {
        return [self::ActividadIca];
    }

    /**
     * @param  list<self>  $reports
     * @return array<string, list<self>>  por grupo, en el orden en que se muestran
     */
    public static function byGroup(array $reports): array
    {
        $groups = [];
        foreach ($reports as $report) {
            $groups[$report->ficha()->group][] = $report;
        }

        return $groups;
    }
}
