<?php

declare(strict_types=1);

namespace Modules\Tesoreria\DeclaracionIca;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todas las declaraciones de la búsqueda, no solo la
 * página. Las anuladas salen en gris y no suman.
 */
final class DeclaracionIcaSpreadsheet
{
    public const string FILE_NAME = 'declaraciones_ica.xlsx';

    /**
     * @param  list<array<string, mixed>>  $declarations  las filas de DeclaracionIcaRepository::search()
     */
    public static function build(Issuer $issuer, DeclaracionIcaSearch $search, array $declarations, string $generatedAt, string $logoPath = ''): Spreadsheet
    {
        $columns = [
            ['title' => 'Declaración', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Año gravable', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Cédula / Nit', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contribuyente', 'width' => 45, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Actividades (CIIU)', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Recibos de caja', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Estado', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Recibido', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
        ];
        $isValid = static fn (array $row): bool => $row['status'] !== EstadoDeclaracion::Anulada->value;
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['date'], $row['tax_year'], $row['third_party'], $row['third_party_name'], $row['activities'], $row['receipts'], $row['status_label'], $row['value'], $row['received']],
            $isValid($row) ? '' : ListingSpreadsheet::MUTED,
        ), $declarations);
        $valid = array_filter($declarations, $isValid);

        return (new ListingSpreadsheet(
            $issuer,
            'Declaraciones de industria y comercio',
            $search->label(),
            $columns,
            $rows,
            $generatedAt,
            totals: ['label' => 'TOTAL SIN ANULADAS: '.count($valid), 'values' => [8 => round(array_sum(array_column($valid, 'value')), 2), 9 => round(array_sum(array_column($valid, 'received')), 2)]],
            logoPath: $logoPath,
            sheetName: 'Declaraciones',
            subject: 'Tesorería',
        ))->build();
    }
}
