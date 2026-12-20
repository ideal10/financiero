<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the CDP search, on landscape pages (see ListingPdf), with the
 * rows, columns and totals of BusquedaCdpSpreadsheet: every CDP the filters
 * find, its balance as the screen shows it, annulled ones in grey.
 *
 * Replaces the PDF of
 * presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php,
 * which printed only the page the browser posted, the header's stored
 * `ccpetcdp.saldo` instead of the computed balance, no totals, and named the
 * states wrongly (R "Reservado", C "Desconocido").
 *
 *     $pdf = (new BusquedaCdpPdf($issuer, $filters, $rows, Branding::logoPath(), 'jdoe', '10.0.0.1', '20/12/2026 09:00'))->build();
 *     $pdf->render()->Output(BusquedaCdpPdf::FILE_NAME, 'I');
 */
final readonly class BusquedaCdpPdf
{
    public const string FILE_NAME = 'certificados_disponibilidad.pdf';

    private const array COLUMNS = [
        ['label' => 'Vigencia', 'width' => 14.0, 'align' => 'C'],
        ['label' => 'Número', 'width' => 14.0, 'align' => 'C'],
        ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
        ['label' => 'Solicita', 'width' => 45.0],
        ['label' => 'Objeto'],
        ['label' => 'Valor', 'width' => 27.0, 'align' => 'R'],
        ['label' => 'Saldo', 'width' => 27.0, 'align' => 'R'],
        ['label' => 'Estado', 'width' => 17.0, 'align' => 'C'],
    ];

    /**
     * @param  list<CdpEncontrado>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private BusquedaCdpFilters $filters,
        private array $rows,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => number_format($value, 2);
        $rows = array_map(fn (CdpEncontrado $cdp): array => [
            'cells' => [
                $cdp->fiscalYear,
                (string) $cdp->number,
                $cdp->date,
                $cdp->requestedBy,
                $cdp->purpose,
                $money($cdp->value),
                $money($cdp->balance),
                BusquedaCdpSpreadsheet::STATUS_NAMES[$cdp->status] ?? $cdp->status,
            ],
            'kind' => $cdp->status === 'N' ? 'muted' : '',
        ], $this->rows);

        $filters = $this->filters;
        $count = count($this->rows);

        return new ListingPdf(
            $this->issuer,
            'Certificados de disponibilidad presupuestal',
            [
                'Fechas' => $filters->dateFrom !== null && $filters->dateTo !== null
                    ? 'Del '.date('d/m/Y', (int) strtotime($filters->dateFrom)).' al '.date('d/m/Y', (int) strtotime($filters->dateTo))
                    : 'Todas',
                'Estado' => $filters->status !== '' ? BusquedaCdpSpreadsheet::STATUS_NAMES[$filters->status] : 'Todos',
                'CDP' => number_format($count, 0, ',', '.'),
            ],
            self::COLUMNS,
            $rows,
            ['label' => 'TOTAL', 'values' => [
                $money(array_sum(array_map(fn (CdpEncontrado $cdp): float => $cdp->value, $this->rows))),
                $money(array_sum(array_map(fn (CdpEncontrado $cdp): float => $cdp->balance, $this->rows))),
                '',
            ]],
            array_values(array_filter([
                $filters->text !== '' ? ['label' => 'Texto', 'value' => $filters->text] : null,
                $filters->number !== '' ? ['label' => 'Número', 'value' => $filters->number] : null,
            ])),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
