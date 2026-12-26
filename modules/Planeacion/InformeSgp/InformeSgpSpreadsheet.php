<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del informe. Por meta: una fila por recurso con toda su
 * clasificación, sin subtotales, para filtrar y sumar; empieza con las columnas
 * del informe anterior. Por fuente: el resumen de la pantalla.
 */
final readonly class InformeSgpSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private InformeSgp $informe,
        private bool $porFuente,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        [$columnas, $filas, $totales] = $this->porFuente ? $this->fuentes() : $this->metas();

        return (new ListingSpreadsheet(
            $this->issuer,
            InformeSgp::TITULO,
            $this->informe->descripcion($this->porFuente),
            $columnas,
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => $totales],
            notes: $this->informe->avisos(),
            logoPath: $this->logoPath,
            sheetName: 'SGP '.$this->informe->search->vigencia,
            subject: 'Planeación',
        ))->build();
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, array<int, float>}
     */
    private function metas(): array
    {
        $vigencia = $this->informe->search->vigencia;
        $texto = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho];
        $codigo = static fn (string $titulo, int $ancho): array => ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::CODE];
        $valor = static fn (string $titulo, int $ancho = 19): array => ['title' => $titulo, 'width' => $ancho, 'type' => ListingSpreadsheet::AMOUNT];
        $porcentaje = static fn (string $titulo): array => ['title' => $titulo, 'width' => 14, 'type' => ListingSpreadsheet::PERCENT];
        $columnas = [
            $texto('Línea estratégica', 24), $codigo('Código sector', 9), $texto('Sector', 24), $codigo('Código programa', 10), $texto('Programa', 32),
            $codigo('Código meta', 11), $texto('Meta de producto', 44), $codigo('BPIN', 18), $texto('Proyecto', 48), $texto('Producto', 32),
            $codigo('Código indicador', 13), $texto('Indicador de producto', 32), $codigo('Unidad', 14), $valor('Línea base', 11), $valor('Meta cuatrienio', 12),
            $valor('Meta '.$vigencia, 12), $valor('Cantidad certificada', 12), $porcentaje('Cumplimiento de la meta'), $texto('Responsable', 28),
            $texto('Participación', 22), $codigo('Recursos', 15), $codigo('Código fuente', 13), $texto('Fuente', 40), $codigo('Medio de pago', 9),
            $valor('Banco de proyectos'), $valor('Total presupuesto'), $valor('Certificado'), $valor('CDP'), $valor('Comprometido'), $valor('Obligado'), $valor('Pagado'),
            $porcentaje('Ejecución'), $codigo('Estado', 16),
        ];
        $lineas = $this->informe->lineas();
        $primera = 24;
        $sumas = LineaSgp::sumar($lineas);

        return [$columnas, array_map(static fn (LineaSgp $linea): array => ListingSpreadsheet::row([
            $linea->linea(), $linea->sector, $linea->nombreSector, $linea->programa, $linea->nombrePrograma,
            $linea->meta, $linea->nombreMeta, $linea->bpin, $linea->proyecto, $linea->nombreProducto,
            $linea->indicador, $linea->nombreIndicador, $linea->unidad, $linea->lineaBase, $linea->cuatrienio,
            $linea->programado, $linea->meta === '' ? null : $linea->cantidadCertificada, $linea->avance(), $linea->responsable,
            (string) $linea->participacion()?->nombre(), RecursoSgp::deFuente($linea->fuente)->nombre(), $linea->fuente, $linea->nombreFuente, $linea->medioPago,
            ...array_values($linea->valores),
            $linea->ejecucion(), $linea->estado()->nombre(),
        ]), $lineas), array_combine(range($primera, $primera + count($sumas) - 1), array_values($sumas))];
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, array<int, float>}
     */
    private function fuentes(): array
    {
        $columnas = [
            ['title' => 'Fuente', 'width' => 60],
            ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 21, 'type' => ListingSpreadsheet::AMOUNT], ['Ingresos presupuestados', 'Recaudado', 'Inversión', 'Funcionamiento', 'Comprometido', 'Obligado', 'Pagado', 'Recaudado sin comprometer']),
        ];
        $filas = [];
        foreach ($this->informe->porParticipacion() as $participacion => $fuentes) {
            $nombre = ParticipacionSgp::from($participacion)->nombre();
            $filas[] = ListingSpreadsheet::row([$nombre], ListingSpreadsheet::GROUP);
            foreach ($fuentes as $fuente) {
                $filas[] = ListingSpreadsheet::row(["{$fuente->codigo} - {$fuente->nombre}", ...array_values($fuente->valores())]);
            }
            $filas[] = ListingSpreadsheet::row(["Subtotal {$nombre}", ...array_values(FuenteSgp::sumar($fuentes))], ListingSpreadsheet::SUBTOTAL);
        }
        $sumas = array_values(FuenteSgp::sumar($this->informe->fuentes()));

        return [$columnas, $filas, array_combine(range(1, count($sumas)), $sumas)];
    }
}
