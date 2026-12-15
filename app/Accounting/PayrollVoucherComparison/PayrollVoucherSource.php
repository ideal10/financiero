<?php

declare(strict_types=1);

namespace App\Accounting\PayrollVoucherComparison;

/**
 * The payroll documents the Comparar liquidación de nómina and egreso de
 * nómina - contabilidad screens put next to their accounting voucher: each
 * source is a payroll or treasury table and the voucher type its documents
 * post. None of them applies the 2025/2026 cut in code (only in the titles):
 * each legacy page is a source of its own.
 *
 * The value is what the screens post as `fuente`.
 */
enum PayrollVoucherSource: string
{
    /** Comparar liquidación de nómina - contabilidad hasta 2025 (humnomina_aprobado by payroll). */
    case PayrollSettlement = 'liquidacion-nomina';

    /** Comparar liquidación de nómina - contabilidad 2026 (humnomina_aprobado by approval). */
    case PayrollSettlement2026 = 'liquidacion-nomina-2026';

    /** Comparar egreso de nómina - contabilidad 2026 (tesoegresosnomina). */
    case PayrollDisbursement2026 = 'egreso-nomina-2026';

    /**
     * The voucher type (`comprobante_cab.tipo_comp`) the documents post.
     */
    public function voucherType(): string
    {
        return match ($this) {
            self::PayrollSettlement, self::PayrollSettlement2026 => '4',
            self::PayrollDisbursement2026 => '17',
        };
    }

    /**
     * The title of the screen and of the Excel, as the menu names the option.
     */
    public function title(): string
    {
        return match ($this) {
            self::PayrollSettlement => 'Comparar liquidación de nómina - contabilidad hasta 2025',
            self::PayrollSettlement2026 => 'Comparar liquidación de nómina - contabilidad 2026',
            self::PayrollDisbursement2026 => 'Comparar egreso de nómina - contabilidad 2026',
        };
    }

    /**
     * The last segment of the screen's route
     * (contabilidad/herramientas/estado-comprobantes/{segment}).
     */
    public function routeSegment(): string
    {
        return match ($this) {
            self::PayrollSettlement => 'comparar-liquidacion-nomina-hasta-2025',
            self::PayrollSettlement2026 => 'comparar-liquidacion-nomina-2026',
            self::PayrollDisbursement2026 => 'comparar-egreso-nomina-2026',
        };
    }

    /**
     * The heading of the group of columns the document belongs to.
     */
    public function groupLabel(): string
    {
        return match ($this) {
            self::PayrollSettlement, self::PayrollSettlement2026 => 'Nómina',
            self::PayrollDisbursement2026 => 'Tesorería',
        };
    }

    /**
     * The heading of the first column: the number of the document and, in
     * brackets, the one it comes from or goes with.
     */
    public function idLabel(): string
    {
        return match ($this) {
            self::PayrollSettlement => 'Id liquidación (aprobación)',
            self::PayrollSettlement2026 => 'Id aprobación (liquidación)',
            self::PayrollDisbursement2026 => 'Id egreso (orden)',
        };
    }

    /**
     * The heading of the document's value column (the legacy pages said
     * "Valor Ingreso" in all three).
     */
    public function amountLabel(): string
    {
        return match ($this) {
            self::PayrollSettlement, self::PayrollSettlement2026 => 'Valor liquidación',
            self::PayrollDisbursement2026 => 'Valor egreso',
        };
    }

    /**
     * Whether the screen has the Estado filter (Todos, Con diferencias).
     */
    public function hasStateFilter(): bool
    {
        return $this !== self::PayrollSettlement;
    }

    /**
     * Whether the concept carries the third party's name after the voucher's
     * (" - name"), as the 2026 pages print it.
     */
    public function showsThirdParty(): bool
    {
        return $this !== self::PayrollSettlement;
    }

    /**
     * The statuses the source can produce, for its legend. The legacy pages
     * listed an Anulado colour that no row of theirs could take.
     *
     * @return list<PayrollVoucherComparisonStatus>
     */
    public function statuses(): array
    {
        return [PayrollVoucherComparisonStatus::Difference, PayrollVoucherComparisonStatus::NoPostingRequired];
    }

    /**
     * The sentence shown when the period has no documents.
     */
    public function emptyMessage(): string
    {
        return match ($this) {
            self::PayrollSettlement, self::PayrollSettlement2026 => 'No hay liquidaciones de nómina en el periodo.',
            self::PayrollDisbursement2026 => 'No hay egresos de nómina en el periodo.',
        };
    }
}
