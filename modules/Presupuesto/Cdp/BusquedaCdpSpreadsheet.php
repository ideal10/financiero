<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Cdp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the CDP search, in the interface palette (see
 * ListingSpreadsheet): every CDP the filters find (not only the page on
 * screen), with its value, its balance (as the screen computes it) and its
 * state, annulled ones in grey, and the totals of value and balance.
 *
 * Replaces the Excel of
 * presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php,
 * which wrote the page the browser posted, amounts as text, and named the
 * states wrongly (R "Reservado", C "Desconocido").
 *
 *     $spreadsheet = (new BusquedaCdpSpreadsheet($issuer, $filters, $rows, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class BusquedaCdpSpreadsheet
{
    public const string FILE_NAME = 'certificados_disponibilidad.xlsx';

    public const array STATUS_NAMES = ['S' => 'Activo', 'C' => 'Completo', 'R' => 'Reversado', 'N' => 'Anulado'];

    private const array COLUMNS = [
        ['title' => 'Vigencia', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Número', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Solicita', 'width' => 28],
        ['title' => 'Objeto', 'width' => 60],
        ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  list<CdpEncontrado>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private BusquedaCdpFilters $filters,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (CdpEncontrado $cdp): array => ListingSpreadsheet::row([
            $cdp->fiscalYear,
            $cdp->number,
            $cdp->date,
            $cdp->requestedBy,
            $cdp->purpose,
            $cdp->value,
            $cdp->balance,
            self::STATUS_NAMES[$cdp->status] ?? $cdp->status,
        ], $cdp->status === 'N' ? ListingSpreadsheet::MUTED : ''), $this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Certificados de disponibilidad presupuestal',
            $this->subtitle(),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                5 => array_sum(array_map(fn (CdpEncontrado $cdp): float => $cdp->value, $this->rows)),
                6 => array_sum(array_map(fn (CdpEncontrado $cdp): float => $cdp->balance, $this->rows)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'CDP',
            subject: 'Presupuesto',
        ))->build();
    }

    /**
     * The filters used and how many CDPs they found.
     */
    private function subtitle(): string
    {
        $filters = $this->filters;
        $count = count($this->rows);

        return implode(' · ', array_filter([
            $filters->dateFrom !== null && $filters->dateTo !== null
                ? 'Del '.date('d/m/Y', (int) strtotime($filters->dateFrom)).' al '.date('d/m/Y', (int) strtotime($filters->dateTo))
                : 'Todas las fechas',
            $filters->text !== '' ? 'Texto: '.$filters->text : '',
            $filters->number !== '' ? 'Número: '.$filters->number : '',
            $filters->status !== '' ? 'Estado: '.self::STATUS_NAMES[$filters->status] : '',
            $count === 1 ? '1 CDP' : number_format($count, 0, ',', '.').' CDP',
        ]));
    }
}
