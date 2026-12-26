<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Planeacion\MetasPlan\MetaPlan;
use Modules\Planeacion\MetasPlan\RecursoDeMeta;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del seguimiento por fuentes. Por meta: una fila por meta, proyecto y
 * fuente, para filtrar y sumar; empieza con las columnas del reporte anterior,
 * que abría una columna por fuente. Por fuente: una fila por cada una.
 */
final readonly class SeguimientoFuentesSpreadsheet
{
    /** El título de cada valor de RecursoDeMeta::VALORES. */
    private const array TITULOS = ['Banco de proyectos', 'Presupuesto', 'Valor certificado', 'CDP', 'Comprometido', 'Obligado', 'Pagado'];

    public function __construct(
        private Issuer $issuer,
        private SeguimientoFuentes $fuentes,
        private bool $porMeta,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        [$columnas, $filas, $primera] = $this->porMeta ? $this->metas() : $this->porFuente();
        $sumas = array_values($this->fuentes->total()->valores());

        return (new ListingSpreadsheet(
            $this->issuer,
            SeguimientoFuentes::TITULO,
            $this->fuentes->seguimiento->plan['nombre'].'   ·   '.$this->fuentes->descripcion(),
            $columnas,
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range($primera, $primera + count($sumas) - 1), $sumas)],
            notes: $this->fuentes->avisos(),
            logoPath: $this->logoPath,
            sheetName: 'Fuentes '.$this->fuentes->seguimiento->periodo(),
            subject: 'Planeación',
        ))->build();
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, int}  columnas, filas y la columna del primer valor
     */
    private function metas(): array
    {
        $texto = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho];
        $codigo = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::CODE];
        $columnas = [
            $codigo('Código sector', 9), $texto('Sector', 24), $codigo('Código programa', 10), $texto('Programa', 32), $codigo('Código producto', 11), $texto('Producto', 32),
            $codigo('Código indicador', 12), $texto('Indicador', 32), $codigo('BPIN', 18), $texto('Proyecto', 46), $codigo('Código meta', 11), $texto('Meta', 44),
            $texto('Línea estratégica', 26), $texto('Responsable', 26), $texto('Tipo de fuente', 30), $codigo('Fuente', 13), $texto('Nombre fuente', 40), $codigo('Medio de pago', 9), $codigo('Unidad', 14),
            self::valor('Cantidad certificada', 13), self::valor('Cantidad comprometida', 13), self::valor('Cantidad obligada', 13),
        ];
        $primera = count($columnas);
        $filas = array_map(static function (RecursoSeguido $recurso): array {
            [$meta, $proyecto, $fuente] = [$recurso->meta, $recurso->proyecto, $recurso->fuente];

            return ListingSpreadsheet::row([
                $meta->clasificacion->sector, $meta->clasificacion->nombreSector, $meta->clasificacion->programa, $meta->clasificacion->nombrePrograma, $meta->clasificacion->producto, $meta->clasificacion->nombreProducto,
                $meta->meta->indicador, $meta->clasificacion->nombreIndicador, $proyecto->bpin, $proyecto->nombre, $meta->meta->codigo, $meta->meta->nombre,
                $meta->linea(), $proyecto->responsable, TipoFuente::de($fuente->codigo)->nombre(), $fuente->codigo, $fuente->nombre, $fuente->medioPago, $meta->unidad(),
                $fuente->cantidad, $fuente->cantidadDe('rp'), $fuente->cantidadDe('cxp'),
                ...array_values($fuente->valores), RecursoDeMeta::ejecucion($fuente->valores), $recurso->estado()->nombre(),
            ]);
        }, $this->fuentes->recursos());

        return [[...$columnas, ...array_map(self::valor(...), self::TITULOS), self::porcentaje('Ejecución'), $codigo('Estado', 16)], $filas, $primera];
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, int}
     */
    private function porFuente(): array
    {
        $total = $this->fuentes->total()->valores()['definitivo'];
        $filas = [];
        foreach ($this->fuentes->tipos() as ['tipo' => $tipo, 'fuentes' => $fuentes]) {
            foreach ($fuentes as $fuente) {
                $valores = $fuente->valores();
                $filas[] = ListingSpreadsheet::row([$tipo->nombre, $fuente->codigo, $fuente->nombre, $fuente->metas(), $fuente->proyectos(), MetaPlan::fraccion($valores['definitivo'], $total), ...array_values($valores), $fuente->sinComprometer(), RecursoDeMeta::ejecucion($valores)]);
            }
        }

        return [[
            ['title' => 'Tipo de fuente', 'width' => 40], ['title' => 'Fuente', 'width' => 14, 'type' => ListingSpreadsheet::CODE], ['title' => 'Nombre', 'width' => 60],
            ['title' => 'Metas', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER], ['title' => 'Proyectos', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER], self::porcentaje('Del total'),
            ...array_map(self::valor(...), self::TITULOS), self::valor('Sin comprometer'), self::porcentaje('Ejecución'),
        ], $filas, 6];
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
