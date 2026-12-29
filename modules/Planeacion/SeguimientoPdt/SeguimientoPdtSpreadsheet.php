<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del seguimiento. Por meta: una fila por proyecto de cada meta, sin
 * subtotales, para filtrar y sumar; empieza con las columnas del reporte
 * anterior. Resumen: el de la pantalla, por el grupo elegido. Los dos llevan el
 * avance físico y el financiero.
 */
final readonly class SeguimientoPdtSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private SeguimientoPdt $seguimiento,
        private ?GrupoSeguimiento $grupo,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        [$columnas, $filas, $totales] = $this->grupo === null ? $this->metas() : $this->resumen($this->grupo);

        return (new ListingSpreadsheet(
            $this->issuer,
            SeguimientoPdt::TITULO,
            $this->seguimiento->plan['nombre'].'   ·   '.$this->seguimiento->descripcion(),
            $columnas,
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => $totales],
            notes: $this->seguimiento->avisos(),
            logoPath: $this->logoPath,
            sheetName: 'Seguimiento '.$this->seguimiento->periodo(),
            subject: 'Planeación',
        ))->build();
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, array<int, float>}
     */
    private function metas(): array
    {
        $texto = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho];
        $codigo = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::CODE];
        $valor = self::valor(...);
        $porcentaje = self::porcentaje(...);
        $vigencias = $this->seguimiento->plan['vigencias'];
        $periodo = $this->seguimiento->periodo();
        $columnas = [
            $codigo('Código sector', 9), $texto('Sector', 24), $codigo('Código programa', 10), $texto('Programa', 32), $codigo('Código producto', 11), $texto('Producto', 32),
            $codigo('Código indicador', 12), $texto('Indicador', 32), $codigo('BPIN', 18), $texto('Proyecto', 46), $codigo('Código meta', 11), $texto('Meta', 44),
            $codigo('Tendencia', 14), $codigo('Unidad', 14), $valor('Meta cuatrienio', 12),
            ...array_map(static fn (string $vigencia): array => $valor("Programado {$vigencia}", 12), $vigencias),
            ...array_map(static fn (string $vigencia): array => $valor("Certificado {$vigencia}", 12), $vigencias),
            $porcentaje("Avance {$periodo}"), $porcentaje('Avance cuatrienio'), $codigo('Rango', 16), $texto('Línea estratégica', 26), $texto('Dependencia responsable', 26), $valor('Certificado por el proyecto', 13),
            $valor('Banco de proyectos'), $valor('Presupuesto'), $valor('Valor certificado'), $valor('CDP'), $valor('Comprometido'), $valor('Obligado'), $valor('Pagado'), $valor('Por comprometer'),
            $porcentaje('% Comprometido'), $porcentaje('% Obligado'), $porcentaje('% Pagado'),
        ];
        $filas = [];
        foreach ($this->seguimiento->metas() as $seguida) {
            $meta = $seguida->meta;
            foreach ($seguida->proyectos ?: [null] as $proyecto) {
                $valores = $proyecto->valores ?? RecursoDeMeta::sumar([]);
                $filas[] = ListingSpreadsheet::row([
                    $seguida->clasificacion->sector, $seguida->clasificacion->nombreSector, $seguida->clasificacion->programa, $seguida->clasificacion->nombrePrograma, $seguida->clasificacion->producto, $seguida->clasificacion->nombreProducto,
                    $meta->indicador, $seguida->clasificacion->nombreIndicador, $proyecto->bpin ?? '', $proyecto->nombre ?? 'Sin recursos', $meta->codigo, $meta->nombre,
                    $meta->acumulada ? 'Acumulada' : 'No acumulada', $seguida->unidad(), $meta->cuatrienio,
                    ...array_map(static fn (string $vigencia): float => $meta->programado[$vigencia] ?? 0.0, $vigencias),
                    ...array_map($meta->certificadoEn(...), $vigencias),
                    $seguida->avance(), $meta->avanceCuatrienio(), $seguida->rango()->nombre(), $seguida->linea(), $proyecto->responsable ?? '', $proyecto->certificado ?? 0.0,
                    ...array_values($valores), RecursoDeMeta::porComprometer($valores), ...array_map(static fn (string $campo): ?float => RecursoDeMeta::delPresupuesto($valores, $campo), ['rp', 'cxp', 'egreso']),
                ]);
            }
        }
        $valores = $this->seguimiento->total()->valores();
        $sumas = [...array_values($valores), RecursoDeMeta::porComprometer($valores)];
        // Los valores van antes de los tres porcentajes.
        $primera = count($columnas) - 3 - count($sumas);

        return [$columnas, $filas, array_combine(range($primera, $primera + count($sumas) - 1), $sumas)];
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, array<int, float>}
     */
    private function resumen(GrupoSeguimiento $grupo): array
    {
        $cantidad = static fn (string $titulo): array => ['title' => $titulo, 'width' => 12, 'type' => ListingSpreadsheet::NUMBER];
        $columnas = [
            ['title' => $grupo->nombre(), 'width' => 60], $cantidad('Metas'),
            ...array_map($cantidad, array_values(RangoAvance::nombres())),
            self::porcentaje('Avance promedio'), self::valor('Presupuesto'), self::valor('Comprometido'), self::valor('Obligado'), self::valor('Pagado'), self::valor('Por comprometer'),
            self::porcentaje('% Comprometido'), self::porcentaje('% Obligado'), self::porcentaje('% Pagado'),
        ];
        $total = self::celdas($this->seguimiento->total());

        return [
            $columnas,
            array_map(static fn (ResumenMetas $resumen): array => ListingSpreadsheet::row(self::celdas($resumen)), $this->seguimiento->resumen($grupo)),
            array_map(floatval(...), array_filter(array_slice($total, 1, preserve_keys: true), static fn (mixed $celda): bool => $celda !== null)),
        ];
    }

    /**
     * @return list<string|int|float|null>
     */
    private static function celdas(ResumenMetas $resumen): array
    {
        $valores = $resumen->valores();

        return [$resumen->nombre, $resumen->cantidad(), ...array_values($resumen->rangos()), $resumen->avance(), $valores['definitivo'], $valores['rp'], $valores['cxp'], $valores['egreso'], RecursoDeMeta::porComprometer($valores), ...array_map(static fn (string $campo): ?float => RecursoDeMeta::delPresupuesto($valores, $campo), ['rp', 'cxp', 'egreso'])];
    }

    /** @return array{title: string, width: int, type: string} */
    private static function valor(string $titulo, int $ancho = 19): array
    {
        return ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::AMOUNT];
    }

    /** @return array{title: string, width: int, type: string} */
    private static function porcentaje(string $titulo): array
    {
        return ['title' => $titulo, 'width' => 13, 'type' => ListingSpreadsheet::PERCENT];
    }
}
