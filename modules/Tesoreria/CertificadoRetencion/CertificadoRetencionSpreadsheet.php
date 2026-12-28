<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todos los certificados encontrados, los anulados en gris
 * y fuera del total.
 */
final readonly class CertificadoRetencionSpreadsheet
{
    public const string FILE_NAME = 'certificados_de_retencion.xlsx';

    public const string TITLE = 'Certificados de retención';

    /**
     * @param  list<array{number: int, date: string, type_label: string, third_party: string, third_party_name: string, from: string, until: string, value: float, user: string, status: string, status_label: string}>  $rows  como las da CertificadoRetencionRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private CertificadoRetencionSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === 'S');
        $annulled = count($this->rows) - count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Fecha', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Tipo', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Tercero', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Desde', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Hasta', 'width' => 13, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Total retenido', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Expedido por', 'width' => 30, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ],
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [(string) $row['number'], $row['date'], $row['type_label'], $row['third_party'], $row['third_party_name'], $row['from'], $row['until'], $row['value'], $row['user'], $row['status_label']],
                $row['status'] === 'S' ? '' : ListingSpreadsheet::MUTED,
            ), $this->rows),
            $this->generatedAt,
            totals: [
                'label' => count($active) === 1 ? 'TOTAL 1 CERTIFICADO' : 'TOTAL '.count($active).' CERTIFICADOS',
                'values' => [7 => round(array_sum(array_column($active, 'value')), 2)],
            ],
            notes: match ($annulled) {
                0 => [],
                1 => ['1 certificado anulado, fuera del total'],
                default => ["{$annulled} certificados anulados, fuera del total"],
            },
            logoPath: $this->logoPath,
            sheetName: self::TITLE,
            subject: 'Tesorería',
        ))->build();
    }
}
