<?php

declare(strict_types=1);

namespace Modules\Planeacion\TableroProyectos;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\RangoAvance;
use Modules\Planeacion\SeguimientoPdt\ResumenMetas;

/**
 * El PDF del tablero, con las gráficas dibujadas aquí con los mismos datos de
 * la pantalla. No lleva firmas: no está en el catálogo de Firmas pdf.
 */
final class TableroProyectosPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    private const float FILA = 5.6;

    /** Lo que ocupan los nombres y, a la derecha, los valores de una gráfica. */
    private const float NOMBRES = 88.0;

    private const float VALORES = 52.0;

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
        $this->barras('Avance físico', [...$avances, self::barraDeAvance('Cuatrienio', $this->tablero->totalCuatrienio())]);

        $programadas = TableroProyectos::programadas($total);
        $mayor = max([1, ...array_values($total->rangos())]);
        $this->barras('Metas por rango de avance', array_map(static function (RangoAvance $rango) use ($total, $programadas, $mayor): array {
            $metas = $total->rangos()[$rango->value];
            $parte = $rango === RangoAvance::SinProgramacion || $programadas === 0 ? '' : ' · '.self::porcentaje($metas / $programadas);

            return ["{$rango->nombre()} ({$rango->limites()})", [[$metas / $mayor, TableroProyectos::color($rango)]], self::contar($metas, 'meta').$parte];
        }, RangoAvance::cases()));

        $base = max(1.0, ...array_map(static fn (string $campo): float => (float) $valores[$campo], array_keys(self::PASOS)));
        $this->barras('Del presupuesto al pago', array_map(fn (string $campo, string $nombre): array => [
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
        $this->barras("Avance físico por {$nombre}", array_map(static fn (array $fila): array => self::barraDeAvance($fila['actual']->nombre, $fila['actual']), $filas));

        $rangos = array_values(array_filter(RangoAvance::cases(), static fn (RangoAvance $rango): bool => $rango !== RangoAvance::SinProgramacion));
        $conMetas = array_values(array_filter(array_column($filas, 'actual'), static fn (ResumenMetas $resumen): bool => TableroProyectos::programadas($resumen) > 0));
        $this->barras("Metas programadas por rango en cada {$nombre}", array_map(static function (ResumenMetas $resumen) use ($rangos): array {
            $programadas = TableroProyectos::programadas($resumen);

            return [$resumen->nombre, array_map(static fn (RangoAvance $rango): array => [$resumen->rangos()[$rango->value] / $programadas, TableroProyectos::color($rango), (string) $resumen->rangos()[$rango->value]], $rangos), self::contar($programadas, 'meta')];
        }, $conMetas), array_combine(array_map(static fn (RangoAvance $rango): string => $rango->nombre(), $rangos), array_map(TableroProyectos::color(...), $rangos)));

        $this->barras('Avance de cada vigencia del plan', array_map(static fn (array $fila): array => $fila['empezada'] ? self::barraDeAvance($fila['vigencia'], $fila['metas']) : [$fila['vigencia'], [], 'Posterior al corte'], $this->tablero->vigencias()));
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
            $this->barras('Estado de los proyectos en la Radiografía, en toda la vigencia', array_map(static fn (array $fila): array => [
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
        $this->barras($titulo, array_map(fn (array $fila): array => [
            $fila[0],
            [[$fila[1]['obligado'] / $mayor, self::COLORES['obligado']], [max(0.0, (float) $fila[1]['desvio']) / $mayor, self::COLORES['definitivo']]],
            'Faltan '.$this->money((float) $fila[1]['desvio']).' · '.self::parte((float) $fila[1]['desvio'], (float) $fila[1]['definitivo']),
        ], $filas), ['Obligado' => self::COLORES['obligado'], 'Por obligar' => self::COLORES['definitivo']]);
    }

    /**
     * Una gráfica de barras horizontales; si no cabe, sigue en otra página.
     *
     * @param  list<array{string, list<array{0: float, 1: string, 2?: string}>, string}>  $filas  nombre, partes (del ancho, color y número) y valor
     * @param  array<string, string>  $leyenda  nombre => color
     */
    private function barras(string $titulo, array $filas, array $leyenda = []): void
    {
        if ($filas === []) {
            return;
        }
        // Las cortas no se parten entre dos páginas.
        $this->sectionTitle($titulo, min(8, count($filas)) * self::FILA + 6.0);
        $this->leyenda($leyenda);
        $ancho = $this->contentWidth() - self::NOMBRES - self::VALORES;
        foreach ($filas as [$nombre, $partes, $valor]) {
            $this->keepSpace(self::FILA);
            [$x, $y] = [self::MARGIN, $this->GetY()];
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...Palette::TEXT);
            $this->Cell(self::NOMBRES, self::FILA, self::recortar($nombre, 50), 0, 0, 'L');
            $this->SetFillColor(...Palette::BORDER);
            $this->Rect($x + self::NOMBRES, $y + self::FILA - 0.9, $ancho, 0.1, 'F');
            $desde = $x + self::NOMBRES;
            foreach ($partes as $parte) {
                $largo = min(1.0, max(0.0, $parte[0])) * $ancho;
                if ($largo <= 0.0) {
                    continue;
                }
                $this->SetFillColor(...self::rgb($parte[1]));
                $this->Rect($desde, $y + 0.9, max(0.3, $largo - 0.3), self::FILA - 1.8, 'F');
                if (isset($parte[2]) && $largo > 4.0) {
                    $this->SetFont('helvetica', 'B', 6.5);
                    $this->SetTextColor(...self::sobre($parte[1]));
                    $this->SetXY($desde, $y);
                    $this->Cell($largo, self::FILA, $parte[2], 0, 0, 'C');
                }
                $desde += $largo;
            }
            $this->SetFont('helvetica', '', 7);
            $this->SetTextColor(...Palette::TEXT);
            $this->SetXY($x + self::NOMBRES + $ancho, $y);
            $this->Cell(self::VALORES, self::FILA, $valor, 0, 1, 'R', false, '', 1);
        }
        $this->Ln(3);
    }

    /** Lo acumulado al final de cada mes frente al presupuesto. */
    private function lineas(): void
    {
        $alto = 48.0;
        $this->sectionTitle('Presupuesto y ejecución de cada mes, en millones', $alto + 14.0);
        $series = ['definitivo' => 'Presupuesto', 'compromisos' => 'Comprometido', 'obligado' => 'Obligado', 'pagos' => 'Pagado'];
        $color = static fn (string $campo): string => $campo === 'definitivo' ? '#64748b' : self::COLORES[$campo];
        $this->leyenda(array_combine(array_values($series), array_map($color, array_keys($series))));
        [$x, $y] = [self::MARGIN + 18.0, $this->GetY() + 2.0];
        $ancho = $this->contentWidth() - 24.0;
        $mayor = max(1.0, ...array_merge(...array_map(static fn (array $mes): array => array_map(static fn (string $campo): float => (float) $mes[$campo], array_keys($series)), $this->meses)));
        $paso = $ancho / max(1, count($this->meses));
        $this->SetFont('helvetica', '', 6.5);
        $this->SetTextColor(...Palette::MUTED);
        foreach ([0.0, 0.25, 0.5, 0.75, 1.0] as $corte) {
            $this->SetFillColor(...Palette::BORDER);
            $this->Rect($x, $y + $alto * (1 - $corte), $ancho, 0.1, 'F');
            $this->SetXY(self::MARGIN, $y + $alto * (1 - $corte) - 2.0);
            $this->Cell(17.0, 4.0, number_format($mayor * $corte / 1_000_000, 0), 0, 0, 'R');
        }
        foreach ($this->meses as $posicion => $mes) {
            $this->SetXY($x + $posicion * $paso, $y + $alto + 0.5);
            $this->Cell($paso, 4.0, (string) $mes['mes'], 0, 0, 'C');
        }
        foreach (array_keys($series) as $campo) {
            $estilo = ['width' => 0.5, 'color' => self::rgb($color($campo)), 'dash' => match ($campo) {
                'definitivo' => '3,2',
                // Casi siempre va encima de lo obligado: los dos se ven.
                'pagos' => '1,1',
                default => 0,
            }];
            $puntos = array_map(static fn (int $posicion, array $mes): array => [$x + ($posicion + 0.5) * $paso, $y + $alto * (1 - max(0.0, (float) $mes[$campo]) / $mayor)], array_keys($this->meses), $this->meses);
            foreach ($puntos as $posicion => $punto) {
                if ($posicion > 0) {
                    $this->Line(...$puntos[$posicion - 1], ...$punto, style: $estilo);
                }
                $this->Circle($punto[0], $punto[1], 0.6, 0, 360, 'F', [], self::rgb($color($campo)));
            }
        }
        $this->SetLineStyle(['width' => 0.2, 'dash' => 0, 'color' => Palette::BORDER]);
        $this->SetXY(self::MARGIN, $y + $alto + 7.0);
    }

    /** @param  array<string, string>  $nombres  nombre => color */
    private function leyenda(array $nombres): void
    {
        if ($nombres === []) {
            return;
        }
        $this->SetFont('helvetica', '', 7);
        $this->SetTextColor(...Palette::TEXT);
        foreach ($nombres as $nombre => $color) {
            $this->SetFillColor(...self::rgb($color));
            $this->Rect($this->GetX() + 1.0, $this->GetY() + 1.0, 2.6, 2.6, 'F');
            $this->SetX($this->GetX() + 4.0);
            $this->Cell($this->GetStringWidth($nombre) + 6.0, 4.6, $nombre);
        }
        $this->Ln(5.5);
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

    private static function recortar(string $texto, int $maximo): string
    {
        return mb_strlen($texto) > $maximo ? mb_substr($texto, 0, $maximo - 1).'…' : $texto;
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hexadecimal): array
    {
        return sscanf($hexadecimal, '#%02x%02x%02x');
    }

    /**
     * El texto que se lee sobre un color: el blanco se pierde en los claros.
     *
     * @return array{int, int, int}
     */
    private static function sobre(string $hexadecimal): array
    {
        [$rojo, $verde, $azul] = self::rgb($hexadecimal);

        return 0.299 * $rojo + 0.587 * $verde + 0.114 * $azul > 145 ? Palette::TEXT : Palette::WHITE;
    }
}
