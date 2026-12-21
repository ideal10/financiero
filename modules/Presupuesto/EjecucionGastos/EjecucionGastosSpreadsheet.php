<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la ejecución presupuestal de gastos, con las columnas de
 * ccp-ejecucionpresupuestal-vue-excel.php (las de la pantalla más saldos por
 * comprometer, compromisos en ejecución y cuentas por pagar) y los valores
 * como números. La legacy ponía los totales arriba; aquí van al final, como
 * subtotales, con el total de gastos en la última fila.
 */
final readonly class EjecucionGastosSpreadsheet
{
    /**
     * @param  array<string, string>  $nombres  ver ReporteEjecucion::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private ReporteEjecucion $ejecucion,
        private string $generatedAt,
        private array $nombres = [],
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $valores = static fn (ValoresEjecucion $valores): array => [
            $valores->inicial, $valores->adicion, $valores->reduccion, $valores->credito, $valores->contracredito, $valores->definitivo(),
            $valores->cdp, $valores->rp, $valores->saldoPorComprometer(), $valores->cxp, $valores->compromisosEnEjecucion(),
            $valores->egreso, $valores->cuentasPorPagar(), $valores->saldo(),
        ];
        $filas = array_map(fn (FilaEjecucion $fila): array => ListingSpreadsheet::row(
            [$fila->unidad, $fila->seccion, $fila->vigenciaGasto, $fila->codigo, $fila->nombre, $fila->tipo, $fila->fuente, $fila->nombreFuente, $fila->medioPago, ...$valores($fila->valores)],
            $fila->esRubro() ? '' : ListingSpreadsheet::BOLD,
        ), $this->ejecucion->filas());
        $totales = $this->ejecucion->totales();
        foreach (array_slice($totales, 1) as $total) {
            $filas[] = ListingSpreadsheet::row(['', '', '', '', $total['nombre'], '', '', '', '', ...$valores($total['valores'])], ListingSpreadsheet::SUBTOTAL);
        }
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];
        $notas = $this->ejecucion->basesSinLeer() === [] ? [] : ['No se pudo leer la sección presupuestal '.implode(', ', $this->ejecucion->basesSinLeer()).': su ejecución no está incluida.'];
        $totalValores = [];
        foreach ($valores($totales[0]['valores']) as $i => $total) {
            $totalValores[9 + $i] = $total;
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->ejecucion->titulo(),
            $this->ejecucion->rango().' · '.$this->ejecucion->descripcionFiltros($this->nombres),
            [
                $texto('Sección', 8, ListingSpreadsheet::CODE),
                $texto('Dependencia', 11, ListingSpreadsheet::CODE),
                $texto('Vig. gasto', 9, ListingSpreadsheet::CODE),
                $texto('Rubro', 30, ListingSpreadsheet::CODE),
                $texto('Nombre', 60),
                $texto('Tipo', 6, ListingSpreadsheet::CODE),
                $texto('Fuente', 14, ListingSpreadsheet::CODE),
                $texto('Nombre fuente', 40),
                $texto('Medio de pago', 9, ListingSpreadsheet::CODE),
                $valor('Presupuesto inicial'),
                $valor('Adiciones'),
                $valor('Reducciones'),
                $valor('Créditos'),
                $valor('Contracréditos'),
                $valor('Definitivo'),
                $valor('Disponibilidades'),
                $valor('Compromisos'),
                $valor('Saldos por comprometer'),
                $valor('Obligaciones'),
                $valor('Compromisos en ejecución'),
                $valor('Pagos'),
                $valor('Cuentas por pagar'),
                $valor('Saldos por disponer'),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => $totales[0]['nombre'], 'values' => $totalValores],
            notes: $notas,
            logoPath: $this->logoPath,
            sheetName: 'Ejecución de gastos',
            subject: 'Presupuesto',
        ))->build();
    }
}
