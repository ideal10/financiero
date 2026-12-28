<?php

declare(strict_types=1);

namespace Modules\Tesoreria\MedioPago;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: los medios que encuentra el filtro; en gris los
 * inactivos y en negrilla los que tienen algo por revisar.
 */
final readonly class MedioPagoSpreadsheet
{
    public const string FILE_NAME = 'medios_de_pago.xlsx';

    private const array COLUMNS = [
        ['title' => 'Uso', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Código', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Cuenta contable', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre de la cuenta', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Documento', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Tercero', 'width' => 44, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Estado', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Documentos', 'width' => 13, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
    ];

    /**
     * @param  list<array<string, mixed>>  $rows  como los da MedioPagoRepository::search()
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
            'Medios de pago',
            $this->search->label(['Uso' => UsoMedio::tryFrom($this->search->propios['use'] ?? '')?->label() ?? '']),
            self::COLUMNS,
            array_map(static fn (array $row): array => ListingSpreadsheet::row(
                [
                    $row['use_label'], (string) $row['number'], $row['name'], $row['account'], $row['account_name'], $row['third_party'], $row['third_party_name'],
                    $row['active'] ? 'Activo' : 'Inactivo', (string) $row['uses'], implode(' ', array_column($row['anomalies'], 'message')),
                ],
                match (true) {
                    ! $row['active'] => ListingSpreadsheet::MUTED,
                    $row['anomalies'] !== [] => ListingSpreadsheet::BOLD,
                    default => '',
                },
            ), $this->rows),
            $this->generatedAt,
            notes: [$count === 1 ? '1 medio de pago.' : "{$count} medios de pago."],
            logoPath: $this->logoPath,
            sheetName: 'Medios de pago',
            subject: 'Tesorería',
        ))->build();
    }
}
