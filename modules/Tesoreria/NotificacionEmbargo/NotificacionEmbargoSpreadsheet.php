<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotificacionEmbargo;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: todos los embargos de la búsqueda, no solo la página. Los
 * levantados salen en gris y no suman.
 */
final class NotificacionEmbargoSpreadsheet
{
    public const string FILE_NAME = 'notificaciones_de_embargo.xlsx';

    /**
     * @param  list<array<string, mixed>>  $embargos  las filas de NotificacionEmbargoRepository::search()
     */
    public static function build(Issuer $issuer, NotificacionEmbargoSearch $search, array $embargos, string $generatedAt, string $logoPath = ''): Spreadsheet
    {
        $columns = [
            ['title' => 'Número', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Notificado', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Cédula / Nit', 'width' => 15, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tercero', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Lo ordena', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Oficio', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Proceso', 'width' => 26, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Causa del estado', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
        ];
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [$row['number'], $row['date'], $row['third_party'], $row['third_party_name'], $row['entity'], $row['office'], $row['process'], $row['limit'], $row['concept'], $row['status_label'], $row['status_reason']],
            $row['status'] === Embargo::ACTIVE ? '' : ListingSpreadsheet::MUTED,
        ), $embargos);
        $active = array_filter($embargos, static fn (array $row): bool => $row['status'] === Embargo::ACTIVE);

        return (new ListingSpreadsheet(
            $issuer,
            'Notificaciones de embargo',
            $search->label(),
            $columns,
            $rows,
            $generatedAt,
            totals: ['label' => 'TOTAL ACTIVOS: '.count($active), 'values' => [7 => round(array_sum(array_column($active, 'limit')), 2)]],
            logoPath: $logoPath,
            sheetName: 'Embargos',
            subject: 'Tesorería',
        ))->build();
    }
}
