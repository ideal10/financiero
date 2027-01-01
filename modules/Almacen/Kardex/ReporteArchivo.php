<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de los reportes y el PDF del kardex.
 */
final readonly class ReporteArchivo
{
    /**
     * @param  array{filas: list<array<string, mixed>>, totales: array<string, float>}  $datos  los de ReporteRepository::read()
     * @param  string  $filtros  en palabras
     * @param  string  $fecha  d/m/Y H:i
     */
    public function __construct(private Issuer $issuer, private Reporte $reporte, private array $datos, private string $filtros, private string $fecha, private string $logoPath)
    {
    }

    public function excel(): Spreadsheet
    {
        $columnas = $this->reporte->columnas();
        $claves = array_keys($columnas);
        $totales = [];
        foreach ($this->datos['totales'] as $clave => $valor) {
            $totales[(int) array_search($clave, $claves, true)] = $valor;
        }
        ksort($totales);

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->reporte->titulo(),
            $this->filtros,
            array_values($columnas),
            array_map(static fn (array $fila): array => ListingSpreadsheet::row(array_map(static fn (string $clave): string|int|float|null => $fila[$clave] ?? null, $claves), ($fila['estado_nombre'] ?? '') === 'Anulado' ? ListingSpreadsheet::MUTED : ''), $this->datos['filas']),
            $this->fecha,
            $totales === [] ? null : ['label' => 'TOTAL', 'values' => $totales],
            logoPath: $this->logoPath,
            sheetName: $this->reporte->titulo(),
        ))->build();
    }

    /**
     * El kardex, para imprimir.
     *
     * @param  array<string, string>  $encabezado  hasta tres datos, para el panel de arriba
     */
    public function pdf(array $encabezado, string $usuario, string $ip): ListingPdf
    {
        $columnas = [];
        $claves = array_keys($this->reporte->columnas());
        foreach ($this->reporte->columnas() as $clave => $columna) {
            $ancho = match ($clave) {
                'fecha' => 15.0,
                'documento' => 30.0,
                'detalle' => null,
                default => str_ends_with($clave, '_cantidad') ? 15.0 : 21.0,
            };
            $columnas[] = ['label' => $columna['title'], 'align' => in_array($clave, ['documento', 'detalle'], true) ? 'L' : ($clave === 'fecha' ? 'C' : 'R')] + ($ancho === null ? [] : ['width' => $ancho]);
        }
        $texto = static fn (array $fila): array => array_map(static fn (string $clave): string => match (true) {
            ! isset($fila[$clave]) || $fila[$clave] === '' => '',
            $clave === 'fecha' => Registro::dia((string) $fila[$clave]),
            is_float($fila[$clave]) || is_int($fila[$clave]) => str_ends_with($clave, '_cantidad') ? Cifras::leida(Cifras::cantidad($fila[$clave])) : number_format((float) $fila[$clave], 2),
            default => (string) $fila[$clave],
        }, $claves);

        return (new ListingPdf(
            $this->issuer,
            $this->reporte->titulo(),
            $encabezado,
            $columnas,
            array_map($texto, $this->datos['filas']),
            ['label' => 'TOTAL', 'values' => array_slice($texto($this->datos['totales']), 3)],
            [['label' => 'Filtros', 'value' => $this->filtros]],
            $this->logoPath,
            $usuario,
            $ip,
            $this->fecha,
            6.5,
        ))->render();
    }
}
