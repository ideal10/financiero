<?php

declare(strict_types=1);

namespace Modules\Planeacion\TableroProyectos;

use App\Pdf\DocumentPdf;
use App\Pdf\DrawsCharts;
use App\Pdf\Issuer;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\RangoAvance;
use Modules\Planeacion\SeguimientoPdt\ResumenMetas;

/**
 * El PDF del tablero, con las gráficas dibujadas aquí con los mismos datos de
 * la pantalla. No lleva firmas: no está en el catálogo de Firmas pdf.
 */
final class TableroProyectosPdf extends DocumentPdf
{
    use DrawsCharts;

    protected const string ORIENTATION = 'L';

    /** Los del tablero en pantalla. */
    private const array COLORES = ['definitivo' => '#cbd5e1', 'certificado' => '#9ec5f0', 'compromisos' => '#1baf7a', 'obligado' => '#eda100', 'pagos' => '#4a3aa7'];

    private const array PASOS = ['definitivo' => 'Presupuesto', 'certificado' => 'Certificado', 'compromisos' => 'Comprometido', 'obligado' => 'Obligado', 'pagos' => 'Pagado'];

    /**
     * @param  list<array<string, float|string|null>>  $meses  TableroProyectosQuery::meses()
     */
    public function __construct(
        Issuer $issuer,
        private readonly TableroProyectos $tablero,
        private readonly array $meses,
        private readonly GrupoSeguimiento $grupo,
        string $logoPath = '',
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);
        $this->SetTitle(TableroProyectos::TITULO);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Plan de desarrollo', 'value' => $this->tablero->seguimiento->plan['nombre']],
            ['label' => 'Filtros', 'value' => $this->tablero->seguimiento->descripcion()],
        ]);
        $total = $this->tablero->total();
        $valores = TableroProyectos::valores($total->valores());
        $this->summaryBoxes([
            ['label' => 'Proyectos y metas', 'value' => count($this->tablero->proyectos())." proyectos, {$total->cantidad()} metas"],
            ['label' => 'Presupuesto', 'value' => $this->money($valores['definitivo'])],
            ['label' => 'Obligado', 'value' => $this->money($valores['obligado'])],
            ['label' => 'Desvío (por obligar)', 'value' => $this->money($valores['desvio'])],
        ]);
        $this->resumen($total, $valores);
        $this->avanceFisico();
        $this->ejecucion();
        $this->proyectos();

        return $this;
    }

    protected function documentTitle(): string
    {
        return TableroProyectos::TITULO;
    }

    protected function headerFields(): array
    {
        return ['Vigencia' => $this->tablero->seguimiento->periodo(), 'Corte' => $this->tablero->seguimiento->corte(), 'Avance físico' => self::porcentaje($this->tablero->total()->avance())];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([...parent::footerPeople(), $this->printedAt !== '' ? "Fecha: {$this->printedAt}" : '']));
    }

    /**
     * @param  array<string, float|null>  $valores
     */
    private function resumen(ResumenMetas $total, array $valores): void
    {
        $avances = $this->tablero->seguimiento->search->vigencia === '' ? [] : [self::barraDeAvance("Vigencia {$this->tablero->seguimiento->periodo()}", $total)];
        $this->barChart('Avance físico', [...$avances, self::barraDeAvance('Cuatrienio', $this->tablero->totalCuatrienio())]);

        $programadas = TableroProyectos::programadas($total);
        $mayor = max([1, ...array_values($total->rangos())]);
        $this->barChart('Metas por rango de avance', array_map(static function (RangoAvance $rango) use ($total, $programadas, $mayor): array {
            $metas = $total->rangos()[$rango->value];
            $parte = $rango === RangoAvance::SinProgramacion || $programadas === 0 ? '' : ' · '.self::porcentaje($metas / $programadas);

            return ["{$rango->nombre()} ({$rango->limites()})", [[$metas / $mayor, TableroProyectos::color($rango)]], self::contar($metas, 'meta').$parte];
        }, RangoAvance::cases()));

        $base = max(1.0, ...array_map(static fn (string $campo): float => (float) $valores[$campo], array_keys(self::PASOS)));
        $this->barChart('Del presupuesto al pago', array_map(fn (string $campo, string $nombre): array => [
            $nombre,
            [[$valores[$campo] / $base, self::COLORES[$campo]]],
            $this->money((float) $valores[$campo]).' · '.self::parte((float) $valores[$campo], (float) $valores['definitivo']),
        ], array_keys(self::PASOS), array_values(self::PASOS)));

        if ($this->meses !== []) {
            $this->lineas();
        }
    }

    private function avanceFisico(): void
    {
        $nombre = mb_strtolower($this->grupo->nombre());
        $filas = $this->tablero->grupos($this->grupo);
        $this->barChart("Avance físico por {$nombre}", array_map(static fn (array $fila): array => self::barraDeAvance($fila['actual']->nombre, $fila['actual']), $filas));

        $rangos = array_values(array_filter(RangoAvance::cases(), static fn (RangoAvance $rango): bool => $rango !== RangoAvance::SinProgramacion));
        $conMetas = array_values(array_filter(array_column($filas, 'actual'), static fn (ResumenMetas $resumen): bool => TableroProyectos::programadas($resumen) > 0));
        $this->barChart("Metas programadas por rango en cada {$nombre}", array_map(static function (ResumenMetas $resumen) use ($rangos): array {
            $programadas = TableroProyectos::programadas($resumen);

            return [$resumen->nombre, array_map(static fn (RangoAvance $rango): array => [$resumen->rangos()[$rango->value] / $programadas, TableroProyectos::color($rango), (string) $resumen->rangos()[$rango->value]], $rangos), self::contar($programadas, 'meta')];
        }, $conMetas), array_combine(array_map(static fn (RangoAvance $rango): string => $rango->nombre(), $rangos), array_map(TableroProyectos::color(...), $rangos)));

        $this->barChart('Avance de cada vigencia del plan', array_map(static fn (array $fila): array => $fila['empezada'] ? self::barraDeAvance($fila['vigencia'], $fila['metas']) : [$fila['vigencia'], [], 'Posterior al corte'], $this->tablero->vigencias()));
    }

    private function ejecucion(): void
    {
        $filas = array_map(static fn (array $fila): array => [$fila['actual']->nombre, TableroProyectos::valores($fila['actual']->valores())], $this->tablero->grupos($this->grupo));
        $filas = array_values(array_filter($filas, static fn (array $fila): bool => $fila[1]['definitivo'] > 0.0));
        usort($filas, static fn (array $una, array $otra): int => $otra[1]['desvio'] <=> $una[1]['desvio']);
        $this->deObligado('Presupuesto obligado y desvío por '.mb_strtolower($this->grupo->nombre()), $filas);
        $this->deObligado('Presupuesto obligado y desvío por tipo de fuente', array_map(static fn (array $tipo): array => [$tipo['nombre'], TableroProyectos::valores($tipo['valores'])], $this->tablero->tipos()));
    }

    private function proyectos(): void
    {
        $cuadre = $this->tablero->cuadre();
        if ($cuadre !== null) {
            $mayor = max([1, ...array_column($cuadre, 'cantidad')]);
            $this->barChart('Estado de los proyectos en la Radiografía, en toda la vigencia', array_map(static fn (array $fila): array => [
                $fila['estado']->nombre(), [[$fila['cantidad'] / $mayor, '#2a78d6']], self::contar($fila['cantidad'], 'proyecto'),
            ], $cuadre));
        }
        $total = TableroProyectos::valores($this->tablero->total()->valores());
        $this->sectionTitle('Proyectos. La diferencia es el avance físico menos lo ejecutado, en puntos porcentuales');
        $columnas = [['BPIN', 25.0, 'L'], ['Proyecto', 0.0, 'L'], ['Metas', 12.0, 'C'], ['% físico', 17.0, 'R'], ['Presupuesto', 29.0, 'R'], ['Comprometido', 29.0, 'R'], ['Obligado', 29.0, 'R'], ['Desvío', 29.0, 'R'], ['% ejecutado', 18.0, 'R'], ['Diferencia', 17.0, 'R']];
        $libre = $this->contentWidth() - array_sum(array_column($columnas, 1));
        $this->table(
            array_map(static fn (array $columna): array => ['label' => $columna[0], 'width' => $columna[1] ?: $libre, 'align' => $columna[2]], $columnas),
            array_map(static function (ProyectoTablero $proyecto): array {
                $valores = TableroProyectos::valores($proyecto->valores());

                return [$proyecto->bpin, $proyecto->nombre(), (string) $proyecto->metas()->cantidad(), self::porcentaje($proyecto->metas()->avance()), ...self::cantidades($valores), $proyecto->brecha() === null ? '—' : number_format($proyecto->brecha(), 2)];
            }, $this->tablero->proyectos()),
            ['label' => 'Total', 'values' => [...self::cantidades($total), '']],
            6.5,
        );
    }

    /**
     * @param  list<array{string, array<string, float|null>}>  $filas  nombre y TableroProyectos::valores()
     */
    private function deObligado(string $titulo, array $filas): void
    {
        $mayor = max([1.0, ...array_map(static fn (array $fila): float => (float) $fila[1]['definitivo'], $filas)]);
        $this->barChart($titulo, array_map(fn (array $fila): array => [
            $fila[0],
            [[$fila[1]['obligado'] / $mayor, self::COLORES['obligado']], [max(0.0, (float) $fila[1]['desvio']) / $mayor, self::COLORES['definitivo']]],
            'Faltan '.$this->money((float) $fila[1]['desvio']).' · '.self::parte((float) $fila[1]['desvio'], (float) $fila[1]['definitivo']),
        ], $filas), ['Obligado' => self::COLORES['obligado'], 'Por obligar' => self::COLORES['definitivo']]);
    }

    /** Lo acumulado al final de cada mes frente al presupuesto. */
    private function lineas(): void
    {
        $series = array_map(fn (string $campo, string $nombre): array => [
            'name' => $nombre,
            'color' => $campo === 'definitivo' ? '#64748b' : self::COLORES[$campo],
            'values' => array_map(static fn (array $mes): float => (float) $mes[$campo], $this->meses),
            // Lo pagado casi siempre va encima de lo obligado: los dos se ven.
            'dash' => ['definitivo' => '3,2', 'pagos' => '1,1'][$campo] ?? '',
        ], ['definitivo', 'compromisos', 'obligado', 'pagos'], ['Presupuesto', 'Comprometido', 'Obligado', 'Pagado']);
        $this->lineChart(
            'Presupuesto y ejecución de cada mes, en millones',
            array_map(static fn (array $mes): string => (string) $mes['mes'], $this->meses),
            $series,
            max(1.0, ...array_merge(...array_column($series, 'values'))),
            static fn (float $valor): string => number_format($valor / 1_000_000, 0),
        );
    }

    /**
     * @return array{string, list<array{float, string}>, string}
     */
    private static function barraDeAvance(string $nombre, ResumenMetas $metas): array
    {
        $avance = $metas->avance();
        $rango = RangoAvance::de($avance);

        return [$nombre, $avance === null ? [] : [[$avance, TableroProyectos::color($rango)]], $avance === null ? $rango->nombre() : self::porcentaje($avance)." · {$rango->nombre()}"];
    }

    /**
     * @param  array<string, float|null>  $valores
     * @return list<string>
     */
    private static function cantidades(array $valores): array
    {
        return [...array_map(static fn (string $campo): string => number_format((float) $valores[$campo], 2), ['definitivo', 'compromisos', 'obligado', 'desvio']), self::porcentaje($valores['ejecucion'])];
    }

    private static function contar(int $cantidad, string $nombre): string
    {
        return "{$cantidad} {$nombre}".($cantidad === 1 ? '' : 's');
    }

    private static function parte(float $valor, float $total): string
    {
        return self::porcentaje($total > 0.0 ? $valor / $total : null);
    }

    private static function porcentaje(?float $fraccion): string
    {
        return $fraccion === null ? '—' : number_format($fraccion * 100, 2).' %';
    }
}
