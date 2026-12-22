<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel and the PDF of Buscar, with the columns of
 * plan-acradicacionexcel.php and plan-pdfradicaciones.php and every filing
 * the filters find. Both print what the screen lists; the legacy PDF read
 * the filings again with rules of its own and left out the senders without
 * document.
 */
final readonly class RadicacionListado
{
    public const string TITLE = 'Atención al Ciudadano - Documentos radicados';

    public const string EXCEL_NAME = 'atencion_ciudadano.xlsx';

    public const string PDF_NAME = 'atencion_ciudadano.pdf';

    /**
     * @param  array<string, string>  $filters  RadicacionSearch::labels()
     * @param  list<array{number: int, date: string, limit_label: string, answered_label: string, sender: string, description: string, status_label: string, light: string, concluded_label: string}>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private array $filters,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function spreadsheet(): Spreadsheet
    {
        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filterLabel(),
            [
                ['title' => 'Radicación', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha radicado', 'width' => 14, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Fecha vencimiento', 'width' => 16, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Fecha respuesta', 'width' => 16, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Tercero', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Descripción', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Estado', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Concluida', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(fn (array $row): array => ListingSpreadsheet::row($this->cells($row), $this->isAnnulled($row) ? ListingSpreadsheet::MUTED : ''), $this->rows),
            $this->generatedAt,
            notes: [$this->countLabel()],
            logoPath: $this->logoPath,
            sheetName: 'Radicaciones',
            subject: 'Herramientas MIPG',
        ))->build();
    }

    public function pdf(string $printedBy = '', string $ipAddress = ''): ListingPdf
    {
        return (new ListingPdf(
            $this->issuer,
            self::TITLE,
            ['Radicados' => (string) count($this->rows)],
            [
                ['label' => 'Radicación', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Fecha radicado', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Vencimiento', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Respuesta', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Tercero', 'width' => 55.0],
                ['label' => 'Descripción'],
                ['label' => 'Estado', 'width' => 21.0, 'align' => 'C'],
                ['label' => 'Concluida', 'width' => 21.0, 'align' => 'C'],
            ],
            array_map(fn (array $row): array => ['cells' => $this->cells($row), 'kind' => $this->isAnnulled($row) ? 'muted' : ''], $this->rows),
            summary: [['label' => 'Filtros', 'value' => $this->filterLabel()]],
            logoPath: $this->logoPath,
            printedBy: $printedBy,
            ipAddress: $ipAddress,
            printedAt: $this->generatedAt,
        ))->render();
    }

    public function filterLabel(): string
    {
        return $this->filters === [] ? 'Sin filtros' : implode('   ·   ', array_map(fn (string $label, string $value): string => "{$label}: {$value}", array_keys($this->filters), $this->filters));
    }

    private function countLabel(): string
    {
        return count($this->rows) === 1 ? '1 documento radicado' : count($this->rows).' documentos radicados';
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function cells(array $row): array
    {
        return [
            (string) $row['number'], EstadoRadicado::displayDate((string) $row['date']), (string) $row['limit_label'], (string) $row['answered_label'],
            (string) $row['sender'], (string) $row['description'], (string) $row['status_label'], (string) $row['concluded_label'],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isAnnulled(array $row): bool
    {
        return $row['light'] === EstadoRadicado::OFF;
    }
}
