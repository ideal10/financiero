<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionIngresos;

/**
 * The income documents the Comparar ... - contabilidad screens put next to
 * their accounting voucher: each source is a treasury table and the voucher
 * type its documents post.
 *
 * The value is what the screens post as `fuente`.
 */
enum IncomeVoucherSource: string
{
    /** Comparar ingresos internos - contabilidad (tesosinreciboscaja). */
    case InternalIncome = 'ingresos-internos';

    /** Comparar recaudo por clasificar - contabilidad (tesosinidentificar). */
    case UnclassifiedCollection = 'recaudo-por-clasificar';

    /** Comparar recaudo por transferencias - contabilidad (tesorecaudotransferencia). */
    case TransferCollection = 'recaudo-transferencias';

    /** Comparar otros recaudos - contabilidad (tesorecaudos). */
    case OtherCollection = 'otros-recaudos';

    /** Comparar retenciones ICA - contabilidad (tesoindustriaretenciones_cab). */
    case IcaWithholding = 'retenciones-ica';

    /** Comparar liquidación ingresos internos - contabilidad (tesosinrecaudos). */
    case InternalIncomeLiquidation = 'liquidacion-ingresos-internos';

    /** Comparar liquidación recaudo transferencia - contabilidad (tesorecaudotransferencialiquidar). */
    case TransferCollectionLiquidation = 'liquidacion-recaudo-transferencia';

    /**
     * The voucher type (`comprobante_cab.tipo_comp`) the documents post.
     */
    public function voucherType(): string
    {
        return match ($this) {
            self::InternalIncome => '25',
            self::UnclassifiedCollection => '27',
            self::TransferCollection => '14',
            self::OtherCollection => '2',
            self::IcaWithholding => '43',
            self::InternalIncomeLiquidation => '26',
            self::TransferCollectionLiquidation => '28',
        };
    }

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::InternalIncome => 'Comparar ingresos internos - contabilidad',
            self::UnclassifiedCollection => 'Comparar recaudo por clasificar - contabilidad',
            self::TransferCollection => 'Comparar recaudo por transferencias - contabilidad',
            self::OtherCollection => 'Comparar otros recaudos - contabilidad',
            self::IcaWithholding => 'Comparar retenciones ICA - contabilidad',
            self::InternalIncomeLiquidation => 'Comparar liquidación ingresos internos - contabilidad',
            self::TransferCollectionLiquidation => 'Comparar liquidación recaudo transferencia - contabilidad',
        };
    }

    /**
     * The last segment of the screen's route
     * (contabilidad/herramientas/estado-comprobantes/{segment}).
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::InternalIncome => 'comparar-ingresos-internos',
            self::UnclassifiedCollection => 'comparar-recaudo-por-clasificar',
            self::TransferCollection => 'comparar-recaudo-transferencias',
            self::OtherCollection => 'comparar-otros-recaudos',
            self::IcaWithholding => 'comparar-retenciones-ica',
            self::InternalIncomeLiquidation => 'comparar-liquidacion-ingresos-internos',
            self::TransferCollectionLiquidation => 'comparar-liquidacion-recaudo-transferencia',
        };
    }

    /**
     * Whether the screen has the Medio de pago column (CSF or SSF).
     */
    public function hasPaymentMethod(): bool
    {
        return $this === self::TransferCollection;
    }

    /**
     * The decimals the screen prints the income and the difference with: the
     * legacy pages of the collections by classify and by transfer rounded
     * them to whole pesos, the rest to cents. The bank value is never rounded.
     */
    public function shownDecimals(): int
    {
        return match ($this) {
            self::UnclassifiedCollection, self::TransferCollection => 0,
            self::InternalIncome, self::OtherCollection, self::IcaWithholding, self::InternalIncomeLiquidation, self::TransferCollectionLiquidation => 2,
        };
    }

    /**
     * The statuses the source can produce, for its legend. The legacy pages
     * listed colours that no row of theirs could take.
     *
     * @return list<IncomeVoucherComparisonStatus>
     */
    public function statuses(): array
    {
        return match ($this) {
            self::InternalIncome, self::UnclassifiedCollection, self::IcaWithholding => [IncomeVoucherComparisonStatus::Difference],
            self::TransferCollection => [IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::WithoutFunds],
            self::OtherCollection, self::InternalIncomeLiquidation, self::TransferCollectionLiquidation => [IncomeVoucherComparisonStatus::Difference, IncomeVoucherComparisonStatus::NoPostingRequired],
        };
    }

    /**
     * The sentence shown when the period has no documents.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::InternalIncome => 'No hay ingresos internos en el periodo.',
            self::UnclassifiedCollection => 'No hay recaudos por clasificar en el periodo.',
            self::TransferCollection => 'No hay recaudos por transferencia en el periodo.',
            self::OtherCollection => 'No hay otros recaudos en el periodo.',
            self::IcaWithholding => 'No hay retenciones de ICA en el periodo.',
            self::InternalIncomeLiquidation => 'No hay liquidaciones de ingresos internos en el periodo.',
            self::TransferCollectionLiquidation => 'No hay liquidaciones de recaudo por transferencia en el periodo.',
        };
    }
}
