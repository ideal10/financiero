<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoPorClasificar;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Reporte de recaudos por clasificar, on the shared listing
 * layout: the entity (with its logo), the title and the filters on top, one
 * row per collection in the columns of the screen's table with its status
 * text, and the total of the values at the bottom. Every collection of the
 * report is listed.
 *
 *     $spreadsheet = (new IdentificacionReportSpreadsheet($issuer, $filters, $report->rows($filters), '12/12/2026 10:30'))->build();
 */
final readonly class IdentificacionReportSpreadsheet
{
    public const string FILE_NAME = 'reporte_recaudos_por_clasificar.xlsx';

    public const string TITLE = 'Reporte de recaudos por clasificar';

    private const string SHEET_NAME = 'Recaudos por clasificar';

    /**
     * @param  list<IdentificacionReportRow>  $rows  as IdentificacionReport::rows() returns them
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private IdentificacionReportFilters $filters,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Comprobante', 'width' => 14, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Concepto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tercero', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuenta bancaria', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Valor', 'width' => 16, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
        ];

        $rows = array_map(fn (IdentificacionReportRow $row): array => ListingSpreadsheet::row([
            $row->number,
            $row->concept,
            $row->thirdPartyLabel(),
            $row->bankAccount,
            $row->date,
            $row->value,
            $row->statusText(),
        ]), $this->rows);

        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 RECAUDO' : "TOTAL {$count} RECAUDOS", 'values' => [5 => IdentificacionReport::total($this->rows)]],
            logoPath: $this->logoPath,
            sheetName: self::SHEET_NAME,
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * What the rows were filtered by: the dates and the status, as given.
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            match (true) {
                $this->filters->dateFrom !== '' && $this->filters->dateTo !== '' => 'Del '.self::displayDate($this->filters->dateFrom).' al '.self::displayDate($this->filters->dateTo),
                $this->filters->dateFrom !== '' => 'Desde '.self::displayDate($this->filters->dateFrom),
                $this->filters->dateTo !== '' => 'Hasta '.self::displayDate($this->filters->dateTo),
                default => '',
            },
            match ($this->filters->status) {
                '' => '',
                IdentificacionReportFilters::IDENTIFIED => 'Estado: Identificado',
                IdentificacionReportFilters::PENDING => 'Estado: Por identificar',
                default => 'Estado: '.$this->filters->status,
            },
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
