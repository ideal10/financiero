<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosCpc;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la ejecución de gastos por CPC, con las columnas de
 * ccp-excelPresuGastos.php (más la sección presupuestal de la red y el tipo
 * de fila) y los valores como números. El desglose por CPC lleva solo la
 * ejecución; el total de los rubros va en la última fila.
 */
final readonly class EjecucionGastosCpcSpreadsheet
{
    /** La columna del primer valor (Presupuesto inicial), contando desde 0. */
    private const int PRIMER_VALOR = 11;

    /**
     * @param  array<string, string>  $nombres  ver EjecucionGastosCpc::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private EjecucionGastosCpc $ejecucion,
        private string $generatedAt,
        private array $nombres = [],
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $valores = static fn (ValoresEjecucion $valores): array => [
            $valores->inicial, $valores->adicion, $valores->reduccion, $valores->credito, $valores->contracredito, $valores->definitivo(),
            $valores->cdp, $valores->rp, $valores->cxp, $valores->egreso, $valores->saldo(),
        ];
        $filas = array_map(function (FilaGastosCpc $fila) use ($valores): array {
            $dependencia = $fila->seccion === '' ? '' : trim($fila->seccion.' - '.$fila->nombreSeccion, ' -');
            $textos = [$fila->unidad, $fila->vigenciaGasto, $dependencia, $fila->codigo, $fila->nombre, $fila->tipo, $fila->fuente, $fila->nombreFuente, $fila->medioPago, $fila->cpc, $fila->nombreCpc];
            $numeros = $fila->esCpc()
                ? ['', '', '', '', '', '', $fila->valores->cdp, $fila->valores->rp, $fila->valores->cxp, $fila->valores->egreso, '']
                : $valores($fila->valores);

            return ListingSpreadsheet::row([...$textos, ...$numeros], match ($fila->tipo) {
                FilaGastosCpc::MAYOR => ListingSpreadsheet::BOLD,
                FilaGastosCpc::CPC => ListingSpreadsheet::MUTED,
                default => '',
            });
        }, $this->ejecucion->filas);
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT];
        $notas = $this->ejecucion->sinLeer === [] ? [] : ['No se pudo leer la sección presupuestal '.implode(', ', $this->ejecucion->sinLeer).': su ejecución no está incluida.'];
        $totalValores = [];
        foreach ($valores($this->ejecucion->total) as $i => $total) {
            $totalValores[self::PRIMER_VALOR + $i] = $total;
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            EjecucionGastosCpc::TITULO,
            $this->ejecucion->rango().' · '.$this->ejecucion->descripcionFiltros($this->nombres),
            [
                $texto('Sección', 8, ListingSpreadsheet::CODE),
                $texto('Vig. gasto', 9, ListingSpreadsheet::CODE),
                $texto('Dependencia', 24),
                $texto('Código cuenta', 24, ListingSpreadsheet::CODE),
                $texto('Nombre cuenta', 50),
                $texto('Tipo', 6, ListingSpreadsheet::CODE),
                $texto('Código fuente', 14, ListingSpreadsheet::CODE),
                $texto('Nombre fuente', 40),
                $texto('Medio de pago', 9, ListingSpreadsheet::CODE),
                $texto('CPC', 10, ListingSpreadsheet::CODE),
                $texto('Nombre CPC', 40),
                $valor('Presupuesto inicial'),
                $valor('Adiciones'),
                $valor('Reducciones'),
                $valor('Crédito'),
                $valor('Contracrédito'),
                $valor('Definitivo'),
                $valor('Disponibilidad'),
                $valor('Compromisos'),
                $valor('Obligación'),
                $valor('Egresos'),
                $valor('Saldo'),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'Total gastos', 'values' => $totalValores],
            notes: $notas,
            logoPath: $this->logoPath,
            sheetName: 'Ejecución de gastos CPC',
            subject: 'Presupuesto',
        ))->build();
    }
}
