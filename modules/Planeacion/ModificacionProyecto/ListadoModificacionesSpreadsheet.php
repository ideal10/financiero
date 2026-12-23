<?php

declare(strict_types=1);

namespace Modules\Planeacion\ModificacionProyecto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar modificaciones al proyecto: todas las encontradas, no solo
 * la página.
 */
final readonly class ListadoModificacionesSpreadsheet
{
    public const string FILE_NAME = 'modificaciones_proyecto.xlsx';

    /**
     * @param  list<array<string, mixed>>  $rows  como las da el repositorio en search()
     */
    public function __construct(
        private Issuer $issuer,
        private ModificacionProyectoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        return (new ListingSpreadsheet(
            $this->issuer,
            'Modificaciones al proyecto',
            $this->search->label(),
            [
                ['title' => 'Acto', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Vigencia', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Modificación', 'width' => 14, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Descripción', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Rubros', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Autorizado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Registrado', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(static fn (array $row): array => ListingSpreadsheet::row([
                $row['number'], $row['year'], implode('/', array_reverse(explode('-', $row['date']))), $row['kind'], $row['concept'],
                $row['lines'], $row['value'], $row['registered'], strtoupper($row['status_label']),
            ]), $this->rows),
            $this->generatedAt,
            totals: ['label' => 'TOTAL: '.count($this->rows), 'values' => [
                6 => (float) array_sum(array_column($this->rows, 'value')),
                7 => (float) array_sum(array_column($this->rows, 'registered')),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Modificaciones',
            subject: 'Planeación',
        ))->build();
    }
}
