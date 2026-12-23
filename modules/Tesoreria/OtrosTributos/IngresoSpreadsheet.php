<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OtrosTributos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Parametrizacion\Situacion;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: los ingresos que deja el filtro, con las columnas de
 * la lista; en negrilla los que tienen algo por corregir y en gris los
 * inactivos.
 */
final readonly class IngresoSpreadsheet
{
    public const string FILE_NAME = 'ingresos_otros_tributos.xlsx';

    public const string TITLE = 'Ingresos otros tributos';

    /**
     * @param  list<Ingreso>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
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
        $columns = [
            ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Tipo', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tipo de ingreso', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Propio o de terceros', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Destino', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Afecta presupuesto', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Conceptos contables', 'width' => 45, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Cuentas presupuestales', 'width' => 28, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Situación', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
        ];
        $rows = array_map(static fn (Ingreso $row): array => ListingSpreadsheet::row(
            [
                $row->code, $row->name, $row->typeLabel(), $row->incomeType, $row->owner, $row->destination, $row->affectsBudget,
                implode(', ', $row->concepts), implode(', ', $row->accounts),
                Situacion::de($row->isActive, $row->anomalias)->label(),
                implode(' ', array_map(static fn (Anomalia $anomalia): string => $anomalia->mensaje, $row->anomalias)),
            ],
            match (true) {
                ! $row->isActive => ListingSpreadsheet::MUTED,
                $row->anomalias !== [] => ListingSpreadsheet::BOLD,
                default => '',
            },
        ), $this->rows);
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->search->label(),
            $columns,
            $rows,
            $this->generatedAt,
            notes: [$count === 1 ? '1 ingreso.' : "{$count} ingresos."],
            logoPath: $this->logoPath,
            sheetName: 'Otros tributos',
            subject: 'Tesorería',
        ))->build();
    }
}
