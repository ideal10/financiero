<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionCuipo;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la ejecución CUIPO de inversión, con las columnas del
 * formulario CUIPO: cada fila lleva todos sus códigos (programático, BPIN,
 * cuenta, CPC, fuente, vigencia del gasto y situación de fondos), para poder
 * filtrarla. La columna Fila dice el nivel: sumar varios niveles a la vez
 * repite valores.
 */
final readonly class EjecucionCuipoSpreadsheet
{
    /** La columna del primer valor (Inicial), contando desde 0. */
    private const int PRIMER_VALOR = 14;

    /** El código CUIPO de la situación de fondos, como la legacy: 1 con situación, 2 sin situación. */
    private const array SITUACION = ['CSF' => '1', 'SSF' => '2'];

    /**
     * @param  array<string, string>  $nombres  ver EjecucionCuipo::descripcionFiltros()
     */
    public function __construct(
        private Issuer $issuer,
        private EjecucionCuipo $ejecucion,
        private string $generatedAt,
        private array $nombres = [],
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = array_map(static fn (FilaCuipo $fila): array => ListingSpreadsheet::row([
            FilaCuipo::NOMBRES_TIPO[$fila->tipo],
            $fila->programatico,
            $fila->bpim,
            $fila->programatico === '' && $fila->bpim === '' ? '' : $fila->nombreProyecto,
            $fila->cuenta,
            $fila->nombreCuenta,
            $fila->cpc,
            $fila->nombreCpc,
            $fila->fuente,
            $fila->nombreFuente,
            $fila->vigenciaGasto,
            $fila->unidad,
            $fila->seccion,
            self::SITUACION[$fila->medioPago] ?? $fila->medioPago,
            ...array_map(static fn (?float $valor): float|string => $valor ?? '', array_values($fila->columnas())),
        ], match (true) {
            $fila->tipo === FilaCuipo::CPC => ListingSpreadsheet::MUTED,
            $fila->tipo === FilaCuipo::MAYOR || $fila->profundidad === 0 => ListingSpreadsheet::BOLD,
            default => '',
        }), $this->ejecucion->filas);
        $texto = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::CODE): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $totales = [];
        foreach (EjecucionCuipoPdf::total($this->ejecucion->total) as $i => $valor) {
            $totales[self::PRIMER_VALOR + $i] = $valor;
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            EjecucionCuipo::TITULO,
            $this->ejecucion->rango().' · '.$this->ejecucion->descripcionFiltros($this->nombres),
            [
                $texto('Fila', 10, ListingSpreadsheet::TEXT),
                $texto('Programático MGA', 14),
                $texto('BPIN', 18),
                $texto('Proyecto', 45, ListingSpreadsheet::TEXT),
                $texto('Cuenta CCPET', 24),
                $texto('Nombre cuenta', 45, ListingSpreadsheet::TEXT),
                $texto('CPC', 10),
                $texto('Nombre CPC', 40, ListingSpreadsheet::TEXT),
                $texto('Fuente', 14),
                $texto('Nombre fuente', 40, ListingSpreadsheet::TEXT),
                $texto('Vig. gasto', 9),
                $texto('Sección', 9),
                $texto('Dependencia', 12),
                $texto('Situación de fondos', 11),
                ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT], ['Inicial', 'Adición', 'Reducción', 'Crédito', 'Contracrédito', 'Definitivo', 'Disponibilidad', 'Compromisos', 'Obligaciones', 'Pagos', 'Saldo']),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'Total inversión', 'values' => $totales],
            notes: $this->ejecucion->sinLeer === [] ? [] : ['No se pudo leer la sección presupuestal '.implode(', ', $this->ejecucion->sinLeer).': su ejecución no está incluida.'],
            logoPath: $this->logoPath,
            sheetName: 'Ejecución CUIPO inversión',
            subject: 'Presupuesto',
        ))->build();
    }
}
