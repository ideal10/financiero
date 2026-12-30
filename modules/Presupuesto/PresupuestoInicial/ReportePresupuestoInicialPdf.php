<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de Inicial de ingresos o de gastos (ver ReportePresupuestoInicial), en hojas
 * horizontales: la unidad ejecutora y la dependencia como bandas con su
 * total, las cuentas de agrupación en negrilla y el total general al final.
 */
final readonly class ReportePresupuestoInicialPdf
{
    public function __construct(
        private Issuer $issuer,
        private ReportePresupuestoInicial $reporte,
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
            ReportePresupuestoInicial::UNIDAD => 'group',
            ReportePresupuestoInicial::DEPENDENCIA => 'subtotal',
            ReportePresupuestoInicial::AGRUPACION => 'bold',
            ReportePresupuestoInicial::RUBRO => '',
        ];

        return new ListingPdf(
            $this->issuer,
            $this->reporte->titulo(),
            [
                'Vigencia' => $this->reporte->vigencia,
                'Vigencias del gasto' => $this->reporte->vigenciasGastoMostradas(),
                'Tipos' => $this->reporte->tipos(),
            ],
            [
                ['label' => 'Rubro', 'width' => 80.0],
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
