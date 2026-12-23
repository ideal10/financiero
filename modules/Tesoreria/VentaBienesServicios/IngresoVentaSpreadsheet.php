<?php

declare(strict_types=1);

namespace Modules\Tesoreria\VentaBienesServicios;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Parametrizacion\Situacion;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Buscar: los ingresos que encuentra el filtro, con las columnas
 * de la lista; en gris los inactivos y en negrilla los que tienen algo sin
 * parametrizar. El botón legacy exportaba los ingresos de otros tributos.
 */
final readonly class IngresoVentaSpreadsheet
{
    public const string FILE_NAME = 'ingresos_venta_bienes_servicios.xlsx';

    private const array COLUMNS = [
        ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Nombre', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Tipo de ingreso', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Concepto contable', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Cuenta presupuestal', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fuentes', 'width' => 30, 'type' => ListingSpreadsheet::TEXT],
        ['title' => 'Situación', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Observación', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
    ];

    /**
     * @param  list<IngresoVenta>  $rows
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
            'Ingresos venta de bienes y servicios',
            $this->search->label(),
            self::COLUMNS,
            array_map(static fn (IngresoVenta $row): array => ListingSpreadsheet::row(
                [
                    $row->code, $row->name, $row->incomeType, $row->concept, $row->account, implode(', ', $row->sources),
                    Situacion::de($row->isActive, $row->anomalias)->label(),
                    implode(' ', array_map(static fn (Anomalia $anomalia): string => $anomalia->mensaje, $row->anomalias)),
                ],
                match (true) {
                    ! $row->isActive => ListingSpreadsheet::MUTED,
                    $row->anomalias !== [] => ListingSpreadsheet::BOLD,
                    default => '',
                },
            ), $this->rows),
            $this->generatedAt,
            notes: [$count === 1 ? '1 ingreso.' : "{$count} ingresos."],
            logoPath: $this->logoPath,
            sheetName: 'Bienes y servicios',
            subject: 'Tesorería',
        ))->build();
    }
}
