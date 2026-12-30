<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Inicial de ingresos o de gastos, con las mismas filas del PDF (ver
 * ReportePresupuestoInicial) y los valores como números.
 */
final readonly class ReportePresupuestoInicialSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ReportePresupuestoInicial $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $kinds = [
            ReportePresupuestoInicial::UNIDAD => ListingSpreadsheet::GROUP,
            ReportePresupuestoInicial::DEPENDENCIA => ListingSpreadsheet::SUBTOTAL,
            ReportePresupuestoInicial::AGRUPACION => ListingSpreadsheet::BOLD,
            ReportePresupuestoInicial::RUBRO => '',
        ];

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->reporte->titulo(),
            'Vigencia '.$this->reporte->vigencia.' · Vigencias del gasto '.$this->reporte->vigenciasGastoMostradas().' · '.$this->reporte->tipos(),
            [
                ['title' => 'Rubro', 'width' => 45, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre', 'width' => 80, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            array_map(
                fn (array $fila): array => ListingSpreadsheet::row([$fila['rubro'], $fila['nombre'], $fila['valor']], $kinds[$fila['tipo']]),
                $this->reporte->filas(),
            ),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [2 => $this->reporte->total()]],
            logoPath: $this->logoPath,
            sheetName: ucfirst($this->reporte->catalogo->nombre()),
            subject: 'Presupuesto',
        ))->build();
    }
}
