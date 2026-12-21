<?php

declare(strict_types=1);

namespace Modules\Presupuesto\PresupuestoInicial;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Inicial de inversión, con las mismas filas del PDF (ver
 * ReporteInversionInicial) y los valores como números.
 */
final readonly class ReporteInversionInicialSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ReporteInversionInicial $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $kinds = [
            ReporteInversionInicial::UNIDAD => ListingSpreadsheet::GROUP,
            ReporteInversionInicial::DEPENDENCIA => ListingSpreadsheet::SUBTOTAL,
            ReporteInversionInicial::NIVEL => ListingSpreadsheet::BOLD,
            ReporteInversionInicial::RUBRO => '',
        ];
        $subtitulo = implode(' · ', array_filter([
            $this->reporte->pdt,
            'Vigencia '.$this->reporte->vigencia,
            'Secciones: '.$this->reporte->seccion,
            $this->reporte->vigenciasGasto === [] ? '' : 'Vigencias del gasto: '.implode(', ', $this->reporte->vigenciasGasto),
            ReporteInversionInicial::TIPOS,
        ]));

        return (new ListingSpreadsheet(
            $this->issuer,
            ReporteInversionInicial::TITULO,
            $subtitulo,
            [
                ['title' => 'Rubro', 'width' => 55, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre', 'width' => 90, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Valor', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            array_map(
                fn (array $fila): array => ListingSpreadsheet::row([$fila['rubro'], $fila['nombre'], $fila['valor']], $kinds[$fila['tipo']]),
                $this->reporte->filas(),
            ),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [2 => $this->reporte->total()]],
            logoPath: $this->logoPath,
            sheetName: 'Inversión',
            subject: 'Presupuesto',
        ))->build();
    }
}
