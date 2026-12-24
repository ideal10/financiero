<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Mipg\AtencionCiudadano\EstadoRadicado;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel and the PDF of the inbox: every task of the view on screen, with
 * its filters. The buttons of plan-actareasbusca.php opened two pages that
 * no longer existed.
 */
final readonly class TareaListado
{
    public const string EXCEL_NAME = 'tareas.xlsx';

    public const string PDF_NAME = 'tareas.pdf';

    private const string TITLE = 'Tareas';

    /**
     * @param  array<string, string>  $filters  TareaSearch::labels()
     * @param  list<array<string, mixed>>  $rows  TareaRepository::search()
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
                ['title' => 'Número', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Clase', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Asignada', 'width' => 14, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Plazo', 'width' => 22, 'type' => ListingSpreadsheet::TEXT],
                ['title' => $this->personTitle(), 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Descripción', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Pide', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Estado', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(fn (array $row): array => ListingSpreadsheet::row($this->cells($row), $this->isAnnulled($row) ? ListingSpreadsheet::MUTED : ''), $this->rows),
            $this->generatedAt,
            notes: [count($this->rows) === 1 ? '1 tarea' : count($this->rows).' tareas'],
            logoPath: $this->logoPath,
            sheetName: 'Tareas',
            subject: 'Herramientas MIPG',
        ))->build();
    }

    public function pdf(string $printedBy = '', string $ipAddress = ''): ListingPdf
    {
        return (new ListingPdf(
            $this->issuer,
            self::TITLE,
            ['Tareas' => (string) count($this->rows)],
            [
                ['label' => 'Número', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Clase', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Asignada', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Plazo', 'width' => 32.0],
                ['label' => $this->personTitle(), 'width' => 50.0],
                ['label' => 'Descripción'],
                ['label' => 'Pide', 'width' => 26.0, 'align' => 'C'],
                ['label' => 'Estado', 'width' => 24.0, 'align' => 'C'],
            ],
            array_map(fn (array $row): array => ['cells' => $this->cells($row), 'kind' => $this->isAnnulled($row) ? 'muted' : ''], $this->rows),
            summary: [['label' => 'Filtros', 'value' => $this->filterLabel()]],
            logoPath: $this->logoPath,
            printedBy: $printedBy,
            ipAddress: $ipAddress,
            printedAt: $this->generatedAt,
        ))->render();
    }

    private function filterLabel(): string
    {
        return implode('   ·   ', array_map(fn (string $label, string $value): string => "{$label}: {$value}", array_keys($this->filters), $this->filters));
    }

    private function personTitle(): string
    {
        return str_starts_with($this->filters['Vista'] ?? '', 'Asignadas') ? 'Funcionarios' : 'Asignada por';
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function cells(array $row): array
    {
        return [
            (string) $row['number'], $row['external'] ? 'Externa' : 'Interna', (string) $row['assigned'], (string) $row['due_label'],
            (string) $row['person'].($row['holder'] === '' ? '' : ' (a nombre de '.$row['holder'].')'),
            (string) $row['title'], (string) ($row['progress'] !== '' ? $row['progress'] : $row['expects']), (string) $row['status_label'],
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
