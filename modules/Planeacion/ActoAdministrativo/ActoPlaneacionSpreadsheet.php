<?php

declare(strict_types=1);

namespace Modules\Planeacion\ActoAdministrativo;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar actos administrativos de Planeación: todos los
 * encontrados, no solo la página. Los anulados salen en gris y no suman.
 */
final readonly class ActoPlaneacionSpreadsheet
{
    public const string FILE_NAME = 'actos_administrativos_planeacion.xlsx';

    /**
     * @param  list<array<string, mixed>>  $rows  como las da el repositorio en search()
     */
    public function __construct(
        private Issuer $issuer,
        private ActoPlaneacionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [
                $row['number'], $row['year'], implode('/', array_reverse(explode('-', $row['date']))), $row['act_type'], $row['concept'],
                $row['addition'], $row['reduction'], $row['transfer'], strtoupper($row['status_label']),
            ],
            $row['status'] === 'N' ? ListingSpreadsheet::MUTED : '',
        ), $this->rows);
        $vigentes = array_filter($this->rows, static fn (array $row): bool => $row['status'] !== 'N');

        return (new ListingSpreadsheet(
            $this->issuer,
            'Actos administrativos de Planeación',
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Vigencia', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Tipo de acto', 'width' => 18, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Descripción', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Adición', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Reducción', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Traslado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL SIN ANULADOS: '.count($vigentes), 'values' => [
                5 => (float) array_sum(array_column($vigentes, 'addition')),
                6 => (float) array_sum(array_column($vigentes, 'reduction')),
                7 => (float) array_sum(array_column($vigentes, 'transfer')),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Actos',
            subject: 'Planeación',
        ))->build();
    }
}
