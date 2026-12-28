<?php

declare(strict_types=1);

namespace Modules\Planeacion\BancoProyectos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar proyectos: todos los encontrados, no solo la página. Los
 * anulados salen en gris y no suman.
 */
final readonly class BancoProyectosSpreadsheet
{
    public const string FILE_NAME = 'banco_proyectos.xlsx';

    /**
     * @param  list<array<string, mixed>>  $rows  como las da el repositorio en search()
     */
    public function __construct(
        private Issuer $issuer,
        private BancoProyectosSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $nombrado = static fn (string $codigo, string $nombre): string => implode(' - ', array_filter([$codigo, $nombre]));
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [
                $row['number'], $row['date'], $row['bpin'], $row['name'], $nombrado($row['program'], $row['program_name']),
                $nombrado($row['dependency'], $row['dependency_name']), $row['area'], $row['viability'], $row['value'], mb_strtoupper($row['status_label']),
            ],
            $row['status'] === EstadoProyecto::Anulado->value ? ListingSpreadsheet::MUTED : '',
        ), $this->rows);
        $vigentes = array_filter($this->rows, static fn (array $row): bool => $row['status'] !== EstadoProyecto::Anulado->value);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Banco de proyectos',
            $this->search->label(),
            [
                ['title' => 'Código', 'width' => 9, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Registro', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'BPIN', 'width' => 19, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Proyecto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Programa', 'width' => 38, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Dependencia', 'width' => 28, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Responsable', 'width' => 28, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Estado del proyecto', 'width' => 17, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor vigente', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL SIN ANULADOS: '.count($vigentes), 'values' => [8 => (float) array_sum(array_column($vigentes, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Proyectos',
            subject: 'Planeación',
        ))->build();
    }
}
