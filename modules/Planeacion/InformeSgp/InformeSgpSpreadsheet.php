<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte. Detallado lleva una fila por recurso con toda su
 * clasificación, sin subtotales, para filtrar y sumar, y empieza con las columnas
 * del informe anterior. Resumido y Por fuente son las tablas de la pantalla.
 */
final readonly class InformeSgpSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private InformeSgp $informe,
        private ModoSgp $modo,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        [$columnas, $filas, $totales] = match ($this->modo) {
            ModoSgp::Resumido => $this->resumido(),
            ModoSgp::Detallado => $this->detallado(),
            ModoSgp::PorFuente => $this->fuentes(),
        };

        return (new ListingSpreadsheet(
            $this->issuer,
            InformeSgp::TITULO,
            $this->informe->descripcion($this->modo === ModoSgp::PorFuente),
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
    private function detallado(): array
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
            $valor('Banco de proyectos'), $valor('Total presupuesto'), $valor('Certificado'), $valor('CDP'), $valor('Comprometido'), $valor('Obligado'), $valor('Pagado'), $valor('Saldo por comprometer'),
            $porcentaje('Ejecución'), $codigo('Estado', 16),
        ];
        $lineas = $this->informe->lineas();
        $primera = 24;
        $sumas = self::conSaldo(LineaSgp::sumar($lineas));

        return [$columnas, array_map(static fn (LineaSgp $linea): array => ListingSpreadsheet::row([
            $linea->linea(), $linea->sector, $linea->nombreSector, $linea->programa, $linea->nombrePrograma,
            $linea->meta, $linea->nombreMeta, $linea->bpin, $linea->proyecto, $linea->nombreProducto,
            $linea->indicador, $linea->nombreIndicador, $linea->unidad, $linea->lineaBase, $linea->cuatrienio,
            $linea->programado, $linea->meta === '' ? null : $linea->cantidadCertificada, $linea->avance(), $linea->responsable,
            (string) $linea->participacion()?->nombre(), RecursoSgp::deFuente($linea->fuente)->nombre(), $linea->fuente, $linea->nombreFuente, $linea->medioPago,
            ...array_values(self::conSaldo($linea->valores)),
            $linea->ejecucion(), $linea->estado()->nombre(),
        ]), $lineas), array_combine(range($primera, $primera + count($sumas) - 1), array_values($sumas))];
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, array<int, float>}
     */
    private function resumido(): array
    {
        $columnas = [
            ['title' => 'Meta', 'width' => 50],
            ['title' => 'Indicador de producto', 'width' => 40],
            ['title' => 'Unidad', 'width' => 14],
            ['title' => 'Programado', 'width' => 13, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Cumplimiento', 'width' => 14, 'type' => ListingSpreadsheet::PERCENT],
            ['title' => 'Fuente', 'width' => 46],
            ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 19, 'type' => ListingSpreadsheet::AMOUNT], ['Banco de proyectos', 'Total presupuesto', 'Comprometido', 'Obligado', 'Pagado', 'Saldo por comprometer']),
        ];
        $filas = [];
        foreach ($this->informe->proyectos() as $lineas) {
            $datos = $lineas[0];
            $filas[] = ListingSpreadsheet::row([implode(' · ', array_filter([
                "{$datos->bpin} - {$datos->proyecto}",
                $datos->responsable,
                $datos->linea() === '' ? '' : 'Línea: '.$datos->linea(),
                "Sector: {$datos->sector} - {$datos->nombreSector}",
                "Programa: {$datos->programa} - {$datos->nombrePrograma}",
            ]))], ListingSpreadsheet::GROUP);
            foreach ($lineas as $linea) {
                $filas[] = ListingSpreadsheet::row([
                    $linea->meta === '' ? 'No está en el banco de proyectos' : trim("{$linea->meta} - {$linea->nombreMeta}", ' -'),
                    "{$linea->indicador} - {$linea->nombreIndicador}",
                    $linea->unidad,
                    $linea->programado,
                    $linea->avance(),
                    "{$linea->fuente} - {$linea->nombreFuente} ({$linea->medioPago})",
                    ...self::ejecutado($linea->valores),
                ]);
            }
            $filas[] = ListingSpreadsheet::row(['Subtotal del proyecto', '', '', '', '', '', ...self::ejecutado(LineaSgp::sumar($lineas))], ListingSpreadsheet::SUBTOTAL);
        }
        $sumas = self::ejecutado(LineaSgp::sumar($this->informe->lineas()));

        return [$columnas, $filas, array_combine(range(6, 5 + count($sumas)), $sumas)];
    }

    /**
     * Los valores que se ven en la pantalla: sin lo certificado ni el CDP.
     *
     * @param  array<string, float>  $valores
     * @return list<float>
     */
    private static function ejecutado(array $valores): array
    {
        return array_values(array_diff_key(self::conSaldo($valores), ['certificado' => true, 'cdp' => true]));
    }

    /**
     * @param  array<string, float>  $valores
     * @return array<string, float>
     */
    private static function conSaldo(array $valores): array
    {
        return $valores + ['saldo' => LineaSgp::saldo($valores)];
    }

    /**
     * @return array{list<array{title: string, width: int, type?: string}>, list<array{cells: list<string|int|float|null>, kind: string}>, array<int, float>}
     */
    private function fuentes(): array
    {
        $columnas = [
            ['title' => 'Fuente', 'width' => 60],
            ...array_map(static fn (string $titulo): array => ['title' => $titulo, 'width' => 21, 'type' => ListingSpreadsheet::AMOUNT], ['Ingresos presupuestados', 'Recaudado', 'Banco de proyectos', 'Inversión', 'Funcionamiento', 'Comprometido', 'Obligado', 'Pagado', 'Saldo por comprometer', 'Recaudado sin comprometer']),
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
