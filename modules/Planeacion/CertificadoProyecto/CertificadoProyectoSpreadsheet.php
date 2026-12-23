<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar certificados: todos los encontrados, no solo la página. Los
 * anulados salen en gris y no suman.
 */
final readonly class CertificadoProyectoSpreadsheet
{
    public const string FILE_NAME = 'certificados_proyecto.xlsx';

    /**
     * @param  list<array<string, mixed>>  $rows  como las da el repositorio en search()
     */
    public function __construct(
        private Issuer $issuer,
        private CertificadoProyectoSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $fecha = static fn (string $fecha): string => implode('/', array_reverse(explode('-', $fecha)));
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['year'], $fecha($row['date']), $row['request'], $row['area'], $row['concept'], $row['value'], strtoupper($row['status_label'])],
            $row['status'] === 'N' ? ListingSpreadsheet::MUTED : '',
        ), $this->rows);
        $vigentes = array_filter($this->rows, static fn (array $row): bool => $row['status'] !== 'N');

        return (new ListingSpreadsheet(
            $this->issuer,
            'Certificados de proyecto',
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Vigencia', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Solicitud', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Solicita', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Objeto', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL SIN ANULADOS: '.count($vigentes), 'values' => [6 => (float) array_sum(array_column($vigentes, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Certificados',
            subject: 'Planeación',
        ))->build();
    }
}
