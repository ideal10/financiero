<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DiferenciaFuentes;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de Diferencia entre fuentes (ver ReporteDiferenciaFuentes), en
 * hojas horizontales: una fila por fuente, las descuadradas en negrilla, y
 * el total. Reemplaza ccp-diferenciaFuentesPdf.php.
 */
final readonly class ReporteDiferenciaFuentesPdf
{
    public function __construct(
        private Issuer $issuer,
        private ReporteDiferenciaFuentes $reporte,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => number_format($value, 2);
        $campos = ['Vigencia' => $this->reporte->vigencia, 'Fuentes' => $this->reporte->estado()];
        if ($this->reporte->sinLeer !== []) {
            $campos['Bases sin leer'] = implode(', ', $this->reporte->sinLeer);
        }

        return new ListingPdf(
            $this->issuer,
            ReporteDiferenciaFuentes::TITULO,
            $campos,
            [
                ['label' => 'Código', 'width' => 30.0],
                ['label' => 'Fuente'],
                ['label' => 'Ingresos', 'width' => 32.0, 'align' => 'R'],
                ['label' => 'Funcionamiento y deuda', 'width' => 32.0, 'align' => 'R'],
                ['label' => 'Inversión', 'width' => 32.0, 'align' => 'R'],
                ['label' => 'Gastos', 'width' => 32.0, 'align' => 'R'],
                ['label' => 'Diferencia', 'width' => 32.0, 'align' => 'R'],
            ],
            array_map(fn (array $fuente): array => [
                'cells' => [
                    $fuente['codigo'],
                    $fuente['nombre'],
                    $money($fuente['ingresos']),
                    $money($fuente['funcionamiento']),
                    $money($fuente['inversion']),
                    $money($fuente['gastos']),
                    $money($fuente['diferencia']),
                ],
                'kind' => ReporteDiferenciaFuentes::descuadrada($fuente) ? 'bold' : '',
            ], $this->reporte->fuentes),
            [
                'label' => 'TOTAL',
                'values' => [
                    $money($this->reporte->ingresos),
                    $money($this->reporte->funcionamiento),
                    $money($this->reporte->inversion),
                    $money($this->reporte->gastos),
                    $money($this->reporte->diferencia),
                ],
            ],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
