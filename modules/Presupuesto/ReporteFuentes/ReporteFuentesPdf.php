<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReporteFuentes;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del reporte por fuente de recursos. Son trece columnas de valores en
 * una hoja: van sin decimales, como en la legacy, y la vigencia del gasto,
 * con su código.
 */
final readonly class ReporteFuentesPdf
{
    public function __construct(
        private Issuer $issuer,
        private ReporteFuentes $reporte,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $valor): string => number_format($valor + 0.0, 0);
        $vigencias = $this->reporte->filtros->vigenciasGasto;
        $descripcion = $this->reporte->descripcion();

        return new ListingPdf(
            $this->issuer,
            ReporteFuentes::TITULO,
            [
                'Fechas' => $this->reporte->filtros->rango(),
                // Varias van sin nombre: no caben en el recuadro.
                'Vig. gasto' => count($vigencias) > 1 ? implode(', ', $vigencias) : $descripcion['vigencia'],
                'Fuentes' => $descripcion['fuentes'],
            ],
            [
                ['label' => 'Fuente', 'width' => 15.0],
                ['label' => 'Nombre'],
                ['label' => 'Vig.', 'width' => 7.0, 'align' => 'C'],
                ...array_map(fn (string $titulo): array => ['label' => str_replace('contracrédito', 'contracréd.', $titulo), 'width' => 16.0, 'align' => 'R'], array_values(ReporteFuentes::COLUMNAS)),
            ],
            array_map(fn (FilaFuente $fila): array => [$fila->fuente, $fila->nombre, $fila->vigenciaGasto, ...array_values(array_map($money, $fila->valores()))], $this->reporte->filas),
            ['label' => 'Total', 'values' => array_values(array_map($money, $this->reporte->totales()))],
            $this->reporte->sinLeer === [] ? [] : [['label' => 'Bases sin leer', 'value' => implode(', ', $this->reporte->sinLeer)]],
            $this->logoPath,
            $this->printedBy,
            $this->ipAddress,
            $this->printedAt,
            5.5,
        );
    }
}
