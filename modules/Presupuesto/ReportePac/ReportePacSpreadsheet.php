<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte PAC: recaudos, pagos y diferencias, una sección debajo
 * de la otra como en la legacy, cada una con su total.
 */
final readonly class ReportePacSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ReportePac $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = [];
        foreach (ReportePac::SECCIONES as $seccion => $titulo) {
            $filas[] = ListingSpreadsheet::row([mb_strtoupper($titulo)], ListingSpreadsheet::GROUP);
            foreach ($this->reporte->filas as $fila) {
                $filas[] = ListingSpreadsheet::row([$fila->fuente, $fila->nombre, ...$this->reporte->valores($fila, $seccion)]);
            }
            $filas[] = ListingSpreadsheet::row(['', 'Total '.mb_strtolower($titulo), ...$this->reporte->totales($seccion)], ListingSpreadsheet::SUBTOTAL);
        }
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT];
        $descripcion = $this->reporte->descripcion();

        return (new ListingSpreadsheet(
            $this->issuer,
            ReportePac::TITULO,
            $this->reporte->filtros->rango().' · Vigencia del gasto: '.$descripcion['vigencia'].' · Fuentes: '.$descripcion['fuentes'],
            [
                ['title' => 'Fuente', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre', 'width' => 50],
                ...array_map(fn (string $mes): array => $valor($this->reporte->nombreMes($mes)), $this->reporte->meses),
                $valor('Total'),
            ],
            $filas,
            $this->generatedAt,
            logoPath: $this->logoPath,
            sheetName: 'PAC',
            subject: 'Presupuesto',
        ))->build();
    }
}
