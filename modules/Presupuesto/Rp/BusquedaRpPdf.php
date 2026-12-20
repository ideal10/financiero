<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Rp;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the RP search, on landscape pages (see ListingPdf), with the
 * rows, columns and total of BusquedaRpSpreadsheet: every RP the filters
 * find, the third party's document with its name, annulled ones in grey.
 *
 * Replaces the PDF of
 * presupuesto_ccpet/controllers/RegistroPresupuestalExportController.php,
 * which printed only the page the browser posted, the third party's name
 * without its document, no total, and R as "Reservado".
 *
 *     $pdf = (new BusquedaRpPdf($issuer, $filters, $rows, Branding::logoPath(), 'jdoe', '10.0.0.1', '20/12/2026 09:00'))->build();
 *     $pdf->render()->Output(BusquedaRpPdf::FILE_NAME, 'I');
 */
final readonly class BusquedaRpPdf
{
    public const string FILE_NAME = 'registros_presupuestales.pdf';

    private const array COLUMNS = [
        ['label' => 'Vigencia', 'width' => 14.0, 'align' => 'C'],
        ['label' => 'Número', 'width' => 14.0, 'align' => 'C'],
        ['label' => 'CDP', 'width' => 12.0, 'align' => 'C'],
        ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
        ['label' => 'Documento', 'width' => 22.0, 'align' => 'C'],
        ['label' => 'Tercero', 'width' => 50.0],
        ['label' => 'Objeto'],
        ['label' => 'Valor', 'width' => 27.0, 'align' => 'R'],
        ['label' => 'Estado', 'width' => 17.0, 'align' => 'C'],
    ];

    /**
     * @param  list<RpEncontrado>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private BusquedaRpFilters $filters,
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
        $rows = array_map(fn (RpEncontrado $rp): array => [
            'cells' => [
                $rp->fiscalYear,
                (string) $rp->number,
                (string) $rp->cdp,
                $rp->date,
                $rp->thirdParty,
                trim($rp->thirdPartyName),
                $rp->purpose,
                $money($rp->value),
                BusquedaRpSpreadsheet::STATUS_NAMES[$rp->status] ?? $rp->status,
            ],
            'kind' => $rp->status === 'N' ? 'muted' : '',
        ], $this->rows);

        $filters = $this->filters;
        $count = count($this->rows);

        return new ListingPdf(
            $this->issuer,
            'Registros presupuestales',
            [
                'Fechas' => $filters->dateFrom !== null && $filters->dateTo !== null
                    ? 'Del '.date('d/m/Y', (int) strtotime($filters->dateFrom)).' al '.date('d/m/Y', (int) strtotime($filters->dateTo))
                    : 'Todas',
                'Estado' => $filters->status !== '' ? BusquedaRpSpreadsheet::STATUS_NAMES[$filters->status] : 'Todos',
                'RP' => number_format($count, 0, ',', '.'),
            ],
            self::COLUMNS,
            $rows,
            ['label' => 'TOTAL', 'values' => [
                $money(array_sum(array_map(fn (RpEncontrado $rp): float => $rp->value, $this->rows))),
                '',
            ]],
            array_values(array_filter([
                $filters->text !== '' ? ['label' => 'Texto', 'value' => $filters->text] : null,
                $filters->number !== '' ? ['label' => 'Número', 'value' => $filters->number] : null,
                $filters->thirdParty !== '' ? ['label' => 'Tercero', 'value' => $filters->thirdParty] : null,
            ])),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
