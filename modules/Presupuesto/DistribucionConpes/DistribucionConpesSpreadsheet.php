<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar (nuevo: la legacy no tenía): número, fecha, detalle,
 * valor y estado de cada documento que encuentran los filtros, sobre el
 * diseño compartido de listados. Los anulados van en gris y no suman en el
 * total.
 *
 *     $spreadsheet = (new DistribucionConpesSpreadsheet($issuer, $search, $rows, '21/12/2026 10:30'))->build();
 */
final readonly class DistribucionConpesSpreadsheet
{
    public const string FILE_NAME = 'distribucion_conpes.xlsx';

    public const string TITLE = 'Distribución CONPES';

    /**
     * @param  list<array{number: int, date: string, concept: string, value: float, status: string, status_label: string}>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private DistribucionConpesSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Documento', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Detalle', 'width' => 70, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['date'], $row['concept'], $row['value'], mb_strtoupper($row['status_label'])],
            $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, fn (array $row): bool => $row['status'] === 'S');
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 DOCUMENTO (ACTIVOS)' : "TOTAL {$count} DOCUMENTOS (ACTIVOS)", 'values' => [3 => array_sum(array_column($active, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Distribución CONPES',
            subject: 'Presupuesto',
        ))->build();
    }

    /**
     * Por qué se buscaron las filas; una sola fecha no filtra, así que no se muestra.
     */
    public function filterLabel(): string
    {
        $parts = array_filter([
            $this->search->number !== '' ? 'Documento: '.$this->search->number : '',
            $this->search->text !== '' ? 'Detalle: '.$this->search->text : '',
            $this->search->filtersByDate() ? 'Del '.self::displayDate($this->search->from).' al '.self::displayDate($this->search->to) : '',
            $this->search->status !== '' ? 'Estado: '.DistribucionConpesDetail::STATUSES[$this->search->status] : '',
        ]);

        return $parts === [] ? 'Sin filtros' : implode('   ·   ', $parts);
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
