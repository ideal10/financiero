<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DiferenciaFuentes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Diferencia entre fuentes, con las mismas filas del PDF (ver
 * ReporteDiferenciaFuentes) y los valores como números. Reemplaza
 * cpp-diferenciaFuentesExcel.php.
 */
final readonly class ReporteDiferenciaFuentesSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ReporteDiferenciaFuentes $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $nota = $this->reporte->notaSinLeer();

        return (new ListingSpreadsheet(
            $this->issuer,
            ReporteDiferenciaFuentes::TITULO,
            'Vigencia '.$this->reporte->vigencia.' · '.$this->reporte->estado(),
            [
                ['title' => 'Código', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fuente', 'width' => 70, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Ingresos', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Funcionamiento y deuda', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Inversión', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Gastos', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Diferencia', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            array_map(fn (array $fuente): array => ListingSpreadsheet::row(
                [$fuente['codigo'], $fuente['nombre'], $fuente['ingresos'], $fuente['funcionamiento'], $fuente['inversion'], $fuente['gastos'], $fuente['diferencia']],
                ReporteDiferenciaFuentes::descuadrada($fuente) ? ListingSpreadsheet::BOLD : '',
            ), $this->reporte->fuentes),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                2 => $this->reporte->ingresos,
                3 => $this->reporte->funcionamiento,
                4 => $this->reporte->inversion,
                5 => $this->reporte->gastos,
                6 => $this->reporte->diferencia,
            ]],
            notes: $nota === '' ? [] : [$nota],
            logoPath: $this->logoPath,
            sheetName: 'Fuentes',
            subject: 'Presupuesto',
        ))->build();
    }
}
