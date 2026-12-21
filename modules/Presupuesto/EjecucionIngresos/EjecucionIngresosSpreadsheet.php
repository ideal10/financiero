<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionIngresos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la ejecución presupuestal de ingresos, con las columnas de
 * ccp-excelPresuIngresos.php (más la sección presupuestal de la red y el
 * tipo de fila) y los valores como números. El desglose por CPC lleva solo
 * el recaudo; el total de ingresos va en la última fila.
 */
final readonly class EjecucionIngresosSpreadsheet
{
    /**
     * @param  array<string, string>  $nombres  ver EjecucionIngresos::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private EjecucionIngresos $ejecucion,
        private string $generatedAt,
        private array $nombres = [],
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $valores = static fn (ValoresIngresos $valores): array => [
            $valores->inicial, $valores->adicion, $valores->reduccion, $valores->definitivo(), $valores->recaudo, $valores->saldo(), $valores->porcentaje() / 100,
        ];
        $filas = array_map(function (FilaIngresos $fila) use ($valores): array {
            $dependencia = $fila->seccion === '' ? '' : trim($fila->seccion.' - '.$fila->nombreSeccion, ' -');
            $textos = [$fila->unidad, $fila->vigenciaGasto, $dependencia, $fila->codigo, $fila->nombre, $fila->tipo, $fila->clasificador, $fila->nombreClasificador, $fila->fuente, $fila->nombreFuente, $fila->medioPago, $fila->cpc, $fila->nombreCpc];
            $numeros = $fila->esCpc() ? ['', '', '', '', $fila->valores->recaudo, '', ''] : $valores($fila->valores);

            return ListingSpreadsheet::row([...$textos, ...$numeros], match ($fila->tipo) {
                FilaIngresos::MAYOR => ListingSpreadsheet::BOLD,
                FilaIngresos::CPC => ListingSpreadsheet::MUTED,
                default => '',
            });
        }, $this->ejecucion->filas);
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];
        $notas = $this->ejecucion->sinLeer === [] ? [] : ['No se pudo leer la sección presupuestal '.implode(', ', $this->ejecucion->sinLeer).': su ejecución no está incluida.'];
        $totalValores = [];
        foreach ($valores($this->ejecucion->total) as $i => $total) {
            $totalValores[13 + $i] = $total;
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            EjecucionIngresos::TITULO,
            $this->ejecucion->rango().' · '.$this->ejecucion->descripcionFiltros($this->nombres),
            [
                $texto('Sección', 8, ListingSpreadsheet::CODE),
                $texto('Vig. gasto', 9, ListingSpreadsheet::CODE),
                $texto('Dependencia', 24),
                $texto('CCPET', 24, ListingSpreadsheet::CODE),
                $texto('Nombre', 50),
                $texto('Tipo', 6, ListingSpreadsheet::CODE),
                $texto('Clasificador', 12, ListingSpreadsheet::CODE),
                $texto('Nombre clasificador', 30),
                $texto('Fuente', 14, ListingSpreadsheet::CODE),
                $texto('Nombre fuente', 40),
                $texto('Medio de pago', 9, ListingSpreadsheet::CODE),
                $texto('CPC', 10, ListingSpreadsheet::CODE),
                $texto('Nombre CPC', 30),
                $valor('Presupuesto inicial'),
                $valor('Adición'),
                $valor('Reducción'),
                $valor('Definitivo'),
                $valor('Total recaudos'),
                $valor('Saldo por recaudar'),
                ['title' => 'En ejecución', 'width' => 12, 'type' => ListingSpreadsheet::PERCENT],
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'Total ingresos', 'values' => $totalValores],
            notes: $notas,
            logoPath: $this->logoPath,
            sheetName: 'Ejecución de ingresos',
            subject: 'Presupuesto',
        ))->build();
    }
}
