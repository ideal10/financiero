<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Superavit;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar superávit: todos los encontrados, no solo la página, con
 * el total de los activos. Los anulados salen en gris y no suman.
 *
 *     (new SuperavitSpreadsheet($issuer, $search, $repository->search($search)['rows'], '23/12/2026 10:30'))->build();
 */
final readonly class SuperavitSpreadsheet
{
    public const string FILE_NAME = 'superavit.xlsx';

    /**
     * @param  list<array<string, mixed>>  $rows  como las da SuperavitRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private SuperavitSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(static fn (array $row): array => ListingSpreadsheet::row(
            [
                $row['number'],
                implode('/', array_reverse(explode('-', $row['date']))),
                $row['agreement_label'],
                $row['agreement_name'],
                $row['concept'],
                $row['value'],
                mb_strtoupper($row['status_label']),
            ],
            $row['status'] === SuperavitDetail::ACTIVE ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, static fn (array $row): bool => $row['status'] === SuperavitDetail::ACTIVE);
        $count = count($active);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Superávit fiscal',
            $this->search->label(),
            [
                ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Acto', 'width' => 22, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre del acto', 'width' => 46, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Concepto', 'width' => 56, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => $count === 1 ? 'TOTAL 1 SUPERÁVIT ACTIVO' : "TOTAL {$count} SUPERÁVIT ACTIVOS", 'values' => [5 => (float) array_sum(array_column($active, 'value'))]],
            logoPath: $this->logoPath,
            sheetName: 'Superavit',
            subject: 'Tesorería',
        ))->build();
    }
}
