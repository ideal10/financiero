<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de Inicial de inversión (ver ReporteInversionInicial), en hojas
 * horizontales: la unidad ejecutora y la dependencia como bandas con su
 * total, los niveles del plan en negrilla, los rubros y el total general.
 */
final readonly class ReporteInversionInicialPdf
{
    public function __construct(
        private Issuer $issuer,
        private ReporteInversionInicial $reporte,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => number_format($value, 2);
        $kinds = [
            ReporteInversionInicial::UNIDAD => 'group',
            ReporteInversionInicial::DEPENDENCIA => 'subtotal',
            ReporteInversionInicial::NIVEL => 'bold',
            ReporteInversionInicial::RUBRO => '',
        ];

        return new ListingPdf(
            $this->issuer,
            ReporteInversionInicial::TITULO,
            [
                'Plan de desarrollo' => $this->reporte->pdt,
                'Vigencia' => $this->reporte->vigencia,
                'Secciones' => $this->reporte->seccion,
                'Vigencias del gasto' => implode(', ', $this->reporte->vigenciasGasto),
                'Tipos' => ReporteInversionInicial::TIPOS,
            ],
            [
                ['label' => 'Rubro', 'width' => 95.0],
                ['label' => 'Nombre'],
                ['label' => 'Valor', 'width' => 38.0, 'align' => 'R'],
            ],
            array_map(fn (array $fila): array => [
                'cells' => [$fila['rubro'], $fila['nombre'], $money($fila['valor'])],
                'kind' => $kinds[$fila['tipo']],
            ], $this->reporte->filas()),
            ['label' => 'TOTAL', 'values' => [$money($this->reporte->total())]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
