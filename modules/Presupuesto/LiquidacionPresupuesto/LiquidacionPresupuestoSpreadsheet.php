<?php

declare(strict_types=1);

namespace Modules\Presupuesto\LiquidacionPresupuesto;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la liquidación del presupuesto inicial, con las mismas filas
 * del PDF (ver LiquidacionPresupuesto) y los valores como números.
 * Reemplaza cpp-informeCapturaIngresosExcel.php y
 * ccp-informeCapturaGastosExcel.php.
 */
final readonly class LiquidacionPresupuestoSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private LiquidacionPresupuesto $liquidacion,
        private string $estado,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $kinds = [
            LiquidacionPresupuesto::BASE => ListingSpreadsheet::GROUP,
            LiquidacionPresupuesto::DEPENDENCIA => ListingSpreadsheet::SUBTOTAL,
            LiquidacionPresupuesto::GRUPO => ListingSpreadsheet::BOLD,
            LiquidacionPresupuesto::AGRUPACION => ListingSpreadsheet::BOLD,
            LiquidacionPresupuesto::RUBRO => '',
        ];
        $totales = $this->liquidacion->totales();
        $notas = $this->liquidacion->sinLeer === [] ? [] : ['No se pudo leer la base de '.implode(', ', $this->liquidacion->sinLeer).': sus gastos no están incluidos.'];

        return (new ListingSpreadsheet(
            $this->issuer,
            LiquidacionPresupuesto::TITULO,
            'Vigencia '.$this->liquidacion->vigencia.' · '.$this->estado.' · '.($totales['diferencia'] == 0.0 ? 'Cuadra' : 'Diferencia '.number_format($totales['diferencia'], 2)),
            [
                ['title' => 'Rubro', 'width' => 50, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Nombre', 'width' => 80, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Ingresos', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Gastos', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            array_map(
                fn (array $fila): array => ListingSpreadsheet::row(
                    $fila['tipo'] === LiquidacionPresupuesto::BASE ? [trim($fila['rubro'].' - '.$fila['nombre'], ' -')] : [$fila['rubro'], $fila['nombre'], $fila['ingresos'], $fila['gastos']],
                    $kinds[$fila['tipo']],
                    [1 => $fila['profundidad']],
                ),
                $this->liquidacion->filas(),
            ),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [2 => $totales['ingresos'], 3 => $totales['gastos']]],
            notes: $notas,
            logoPath: $this->logoPath,
            sheetName: 'Liquidación',
            subject: 'Presupuesto',
        ))->build();
    }
}
