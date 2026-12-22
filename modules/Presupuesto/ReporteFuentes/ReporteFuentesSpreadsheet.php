<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReporteFuentes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte por fuente de recursos, con las columnas de la
 * pantalla y el total.
 */
final readonly class ReporteFuentesSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ReporteFuentes $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = array_map(
            fn (FilaFuente $fila): array => ListingSpreadsheet::row([$fila->vigencia(), $fila->fuente, $fila->nombre, ...array_values($fila->valores())]),
            $this->reporte->filas,
        );
        $filas[] = ListingSpreadsheet::row(['', '', 'Total', ...array_values($this->reporte->totales())], ListingSpreadsheet::SUBTOTAL);
        $descripcion = $this->reporte->descripcion();

        return (new ListingSpreadsheet(
            $this->issuer,
            ReporteFuentes::TITULO,
            $this->reporte->filtros->rango().' · Vigencia del gasto: '.$descripcion['vigencia'].' · Fuentes: '.$descripcion['fuentes']
                .($this->reporte->sinLeer === [] ? '' : ' · Bases sin leer: '.implode(', ', $this->reporte->sinLeer)),
            [
                ['title' => 'Vigencia del gasto', 'width' => 24],
                ['title' => 'Fuente', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre fuente', 'width' => 50],
                ...array_map(fn (string $titulo): array => ['title' => $titulo, 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT], array_values(ReporteFuentes::COLUMNAS)),
            ],
            $filas,
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: 'Fuentes',
            subject: 'Presupuesto',
        ))->build();
    }
}
