<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CodigoNotaBancaria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: los códigos que encuentra el filtro; en gris los
 * inactivos y en negrilla los que tienen algo por revisar.
 */
final readonly class CodigoNotaSpreadsheet
{
    public const string FILE_NAME = 'codigos_notas_bancarias.xlsx';

    private const array COLUMNS = [
        ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Tipo', 'width' => 26, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Estado', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Rige desde', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Concepto contable', 'width' => 44, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Cuenta contable', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta presupuestal', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fuente', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Notas', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
    ];

    /**
     * @param  list<array<string, mixed>>  $rows  como los da CodigoNotaRepository::search()
     */
    public function __construct(
        private Issuer $issuer,
        private FiltroListado $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Códigos de notas bancarias',
            $this->search->label(),
            self::COLUMNS,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [
                    $row['code'], $row['name'], $row['type_label'], $row['active'] ? 'Activo' : 'Inactivo', $row['since'], $row['concept'],
                    implode(', ', $row['accounts']), $row['budget'], $row['source'], (string) $row['uses'],
                    implode(' ', array_column($row['anomalies'], 'message')),
                ],
                match (true) {
                    ! $row['active'] => ListingSpreadsheet::MUTED,
                    $row['anomalies'] !== [] => ListingSpreadsheet::BOLD,
                    default => '',
                },
            ), $this->rows),
            $this->generatedAt,
            notes: [$count === 1 ? '1 código.' : "{$count} códigos."],
            logoPath: $this->logoPath,
            sheetName: 'Notas bancarias',
            subject: 'Tesorería',
        ))->build();
    }
}
