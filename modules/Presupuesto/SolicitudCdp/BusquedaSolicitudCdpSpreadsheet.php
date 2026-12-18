<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the CDP request search, in the interface palette (see
 * ListingSpreadsheet): every request the filters find (not only the page on
 * screen), with its dates, area, purpose, value, CDP and state, annulled
 * ones in grey, and the total value.
 *
 * Replaces plan-solicitudCdpExcel.php, which wrote the page the browser
 * posted, the dates as text, no value, and "Activo" for a pending request.
 */
final readonly class BusquedaSolicitudCdpSpreadsheet
{
    public const string FILE_NAME = 'solicitudes_cdp.xlsx';

    public const array STATUS_NAMES = ['S' => 'Pendiente', 'A' => 'Aprobado', 'N' => 'Anulado'];

    private const array COLUMNS = [
        ['title' => 'Vigencia', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Número', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fecha solicitud', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Vencimiento', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Área solicitante', 'width' => 28],
        ['title' => 'Objeto', 'width' => 55],
        ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'CDP', 'width' => 8, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  list<SolicitudCdpEncontrada>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private BusquedaSolicitudCdpFilters $filters,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (SolicitudCdpEncontrada $request): array => ListingSpreadsheet::row([
            $request->fiscalYear,
            $request->number,
            $request->requestDate,
            $request->expiryDate,
            $request->areaName,
            $request->purpose,
            $request->value,
            $request->cdp ?? '',
            self::STATUS_NAMES[$request->status] ?? $request->status,
        ], $request->status === 'N' ? ListingSpreadsheet::MUTED : ''), $this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Solicitudes de CDP',
            $this->subtitle(),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [6 => array_sum(array_map(fn (SolicitudCdpEncontrada $request): float => $request->value, $this->rows))]],
            logoPath: $this->logoPath,
            sheetName: 'Solicitudes',
            subject: 'Presupuesto',
        ))->build();
    }

    private function subtitle(): string
    {
        $filters = $this->filters;
        $count = count($this->rows);
        $dmy = static fn (string $date): string => date('d/m/Y', (int) strtotime($date));
        $dates = match (true) {
            $filters->dateFrom !== null && $filters->dateTo !== null => 'Del '.$dmy($filters->dateFrom).' al '.$dmy($filters->dateTo),
            $filters->dateFrom !== null => 'Desde el '.$dmy($filters->dateFrom),
            $filters->dateTo !== null => 'Hasta el '.$dmy($filters->dateTo),
            default => 'Todas las fechas',
        };

        return implode(' · ', array_filter([
            'Vigencia '.$filters->fiscalYear,
            $dates,
            $filters->text !== '' ? 'Objeto: '.$filters->text : '',
            $filters->number !== '' ? 'Número: '.$filters->number : '',
            $filters->status !== '' ? 'Estado: '.self::STATUS_NAMES[$filters->status] : '',
            $count === 1 ? '1 solicitud' : number_format($count, 0, ',', '.').' solicitudes',
        ]));
    }
}
