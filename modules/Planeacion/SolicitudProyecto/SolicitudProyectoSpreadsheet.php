<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar solicitudes: todas las encontradas, no solo la página. Las
 * anuladas salen en gris y no suman.
 */
final readonly class SolicitudProyectoSpreadsheet
{
    public const string FILE_NAME = 'solicitudes_proyecto.xlsx';

    /**
     * @param  list<array<string, mixed>>  $rows  como las da el repositorio en search()
     */
    public function __construct(
        private Issuer $issuer,
        private SolicitudProyectoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $fecha = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $fecha($row['date']), $fecha($row['due_date']), $row['area'], $row['concept'], $row['certificate'] === null ? '' : $row['certificate'].' de '.$row['certificate_year'], $row['value'], strtoupper($row['status_label'])],
            $row['status'] === 'N' ? ListingSpreadsheet::MUTED : '',
        ), $this->rows);
        $vigentes = array_filter($this->rows, static fn (array $row): bool => $row['status'] !== 'N');

        return (new ListingSpreadsheet(
            $this->issuer,
            'Solicitudes de proyecto',
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Vence', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Solicita', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Objeto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Certificado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL SIN ANULADAS: '.count($vigentes), 'values' => [6 => (float) array_sum(array_column($vigentes, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Solicitudes',
            subject: 'Planeación',
        ))->build();
    }
}
