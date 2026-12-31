<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de un reporte del seguimiento. */
final readonly class ReporteSeguimientoSpreadsheet
{
    public function __construct(private Issuer $entidad, private ReporteSeguimiento $reporte, private string $generadoEn, private string $logo = '')
    {
    }

    public function build(): Spreadsheet
    {
        $columnas = $this->reporte->columnas;
        $posiciones = array_flip(array_column($columnas, 'key'));
        $totales = [];
        foreach ($this->reporte->totales() as $key => $total) {
            $totales[$posiciones[$key]] = $total;
        }

        return (new ListingSpreadsheet(
            $this->entidad,
            $this->reporte->tipo->nombre(),
            $this->reporte->filtros,
            array_map(static fn (array $columna): array => ['title' => $columna['titulo'], 'width' => $columna['ancho'], 'type' => $columna['tipo']], $columnas),
            array_map(static fn (array $fila): array => ListingSpreadsheet::row(array_map(static fn (array $columna): string|int|float|null => $fila[$columna['key']], $columnas)), $this->reporte->filas),
            $this->generadoEn,
            totals: $totales === [] ? null : ['label' => 'TOTAL', 'values' => $totales],
            logoPath: $this->logo,
            sheetName: ucfirst($this->reporte->tipo->value),
            subject: 'Contratación',
        ))->build();
    }
}
