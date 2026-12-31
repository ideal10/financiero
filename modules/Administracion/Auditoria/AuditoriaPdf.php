<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use App\Pdf\DocumentPdf;
use App\Pdf\DrawsCharts;
use App\Pdf\Issuer;
use App\Pdf\Palette;
use DateTimeImmutable;

/**
 * El PDF del reporte, con todo lo que muestra la pantalla: el resumen, los
 * indicadores de actividad inusual con sus casos, las gráficas y los registros
 * que cumplen los filtros. Donde la pantalla da a elegir (el mapa por fecha o
 * por horario, el rol) van todos. Con más de MAX_RECORDS el listado se omite, y
 * lo dice. No lleva firmas: no está en el catálogo de Firmas pdf.
 */
final class AuditoriaPdf extends DocumentPdf
{
    use DrawsCharts;

    /** Un listado más largo tarda demasiado en armarse y no es práctico de leer. */
    public const int MAX_RECORDS = 2000;

    protected const string ORIENTATION = 'L';

    private const string COLOR = '#00bc7d';

    /** Los de la gráfica por rol en pantalla (COLOR_ACCION, en auditoria_graficas.js). */
    private const array ACTION_COLORS = [
        'Crear' => self::COLOR,
        'Editar' => '#004aad',
        'Anular' => '#dc3545',
        'Reversar' => '#f8ba00',
        'Reflejar' => '#8b5cf6',
        'Eliminar' => '#7f1d1d',
        'Exportar' => '#0ea5e9',
        'Cerrar' => '#475569',
        'Reabrir' => '#f97316',
        'Sin clasificar' => '#94a3b8',
    ];

    private const array HIGHLIGHTS = ['modulo' => 'Módulo más activo', 'funcion' => 'Función más utilizada', 'accion' => 'Acción más frecuente'];

    private const array GROUPINGS = ['dia' => 'día', 'semana' => 'semana', 'mes' => 'mes', 'anio' => 'año'];

    private const array DAYS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    private const array MONTHS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    /** El ancho de los nombres de los días, a la izquierda de los mapas. */
    private const float DAY_NAMES = 18.0;

    /** Las semanas de una franja del calendario; un rango más largo sigue debajo. */
    private const int WEEKS_PER_STRIP = 53;

    /**
     * @param  string  $filters  los filtros en palabras (AuditoriaSearch::label())
     * @param  array<string, mixed>  $charts  GraficasAuditoria::of()
     * @param  list<array<string, mixed>>  $indicators  IndicadoresActividad::of()
     * @param  list<RegistroAuditoria>|null  $records  null cuando son más de MAX_RECORDS
     */
    public function __construct(
        Issuer $issuer,
        private readonly string $filters,
        private readonly ResumenAuditoria $summary,
        private readonly array $charts,
        private readonly array $indicators,
        private readonly ?array $records,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);
        $this->SetTitle(AuditoriaSpreadsheet::TITLE);
        $this->SetSubject(AuditoriaSpreadsheet::TITLE);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summaryBoxes([['label' => 'Filtros', 'value' => $this->filters]]);
        if ($this->summary->total === 0) {
            $this->paragraph('No hay registros con estos filtros.');

            return $this;
        }
        $this->summaryCards();
        $this->unusualActivity();
        $this->activityMaps();
        $this->breakdowns();
        $this->timeline();
        $this->listing();

        return $this;
    }

    protected function documentTitle(): string
    {
        return AuditoriaSpreadsheet::TITLE;
    }

    protected function headerFields(): array
    {
        return ['Fecha' => $this->printedAt, 'Registros' => number_format($this->summary->total)];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([...parent::footerPeople(), $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '']));
    }

    private function summaryCards(): void
    {
        $highlight = $this->summary->toArray()['destacado'];
        $boxes = [
            ['label' => 'Total de acciones', 'value' => number_format($this->summary->total)],
            ['label' => 'Usuarios activos', 'value' => number_format($this->summary->users)],
        ];
        if ($highlight !== null) {
            $tied = $highlight['empatados'] > 0 ? " · empate con {$highlight['empatados']} más" : '';
            $boxes[] = ['label' => self::HIGHLIGHTS[$highlight['tipo']], 'value' => "{$highlight['nombre']}: ".self::actions($highlight['total'])." · {$highlight['porcentaje']}% del total{$tied}", 'width' => 130.0];
        }
        $this->summaryBoxes($boxes);
    }

    private function unusualActivity(): void
    {
        $this->sectionTitle('Indicadores de actividad inusual. Orientan una revisión: no indican que algo esté mal', 40.0);
        $this->summaryBoxes(array_map(static fn (array $indicator): array => ['label' => $indicator['titulo'], 'value' => self::count($indicator), 'emphasis' => true], $this->indicators));

        $columns = $this->sized([['Fecha', 40.0, 'C'], ['Usuario', 50.0, 'L'], ['Detectado', 36.0, 'L'], ['Habitual', 36.0, 'L'], ['Por qué se señala', 0.0, 'L']]);
        foreach ($this->indicators as $indicator) {
            $this->sectionTitle($indicator['titulo'].': '.mb_lcfirst(self::count($indicator)), 32.0);
            $this->paragraph($indicator['criterio']);
            if ($indicator['aviso'] !== '') {
                $this->paragraph($indicator['aviso']);
            }
            if ($indicator['cantidad'] === 0) {
                $this->paragraph('No hay nada fuera de lo habitual con estos filtros.');
            }
            if ($indicator['casos'] !== []) {
                $this->table($columns, array_map(static fn (array $case): array => [$case['fecha'], $case['usuario'], $case['detectado'], $case['habitual'], $case['motivo']], $indicator['casos']), null, 7.0);
            }
        }
    }

    private function activityMaps(): void
    {
        ['horas' => $hours, 'fechas' => $dates] = $this->charts['mapa'];
        if ($dates !== null) {
            $this->calendar($dates);
        }

        $levels = NivelesActividad::equal(array_merge(...$hours));
        $row = 5.6;
        $this->sectionTitle('Actividad por día y hora', 7 * $row + 14.0);
        $this->chartLegend($levels->legend());
        $width = ($this->contentWidth() - self::DAY_NAMES) / 24;
        $y = $this->GetY();
        for ($hour = 0; $hour < 24; $hour++) {
            $this->mapLabel(self::MARGIN + self::DAY_NAMES + $hour * $width, $y, $width, sprintf('%02d:00', $hour), 'C');
        }
        $y += 4.0;
        foreach ($hours as $day => $totals) {
            $this->mapLabel(self::MARGIN, $y + $day * $row, self::DAY_NAMES, self::DAYS[$day], 'L', $row);
            foreach ($totals as $hour => $total) {
                $this->mapCell(self::MARGIN + self::DAY_NAMES + $hour * $width, $y + $day * $row, $width, $row, $levels->color($total), $total);
            }
        }
        $this->SetXY(self::MARGIN, $y + 7 * $row + 4.0);
    }

    /**
     * Cada columna es una semana, desde el lunes; las fechas fuera del rango no salen.
     *
     * @param  array{desde: string, hasta: string, dias: array<string, array{total: int, acciones: array<string, int>}>}  $dates
     */
    private function calendar(array $dates): void
    {
        $strips = array_chunk(CalendarioActividad::weeks($dates['desde'], $dates['hasta']), self::WEEKS_PER_STRIP);
        $side = min(8.0, ($this->contentWidth() - self::DAY_NAMES) / count($strips[0]));
        $levels = NivelesActividad::balanced(array_column($dates['dias'], 'total'));
        $height = 7.0 + 7 * $side + 3.0;

        $this->sectionTitle('Actividad por día', $height + 6.0);
        $this->chartLegend($levels->legend());
        foreach ($strips as $weeks) {
            $this->keepSpace($height);
            $y = $this->GetY();
            $previous = null;
            foreach ($weeks as $column => $days) {
                $x = self::MARGIN + self::DAY_NAMES + $column * $side;
                $date = new DateTimeImmutable((string) array_last(array_filter($days)));
                // Un rango que empieza en la última semana de un año: los dos años se montarían.
                $next = array_last(array_filter($weeks[$column + 1] ?? $days));
                if ($previous?->format('Y') !== $date->format('Y') && str_starts_with((string) $next, $date->format('Y'))) {
                    $this->mapLabel($x, $y, 10.0, $date->format('Y'), 'L');
                }
                if ($previous?->format('Y-m') !== $date->format('Y-m')) {
                    $this->mapLabel($x, $y + 3.0, 10.0, self::MONTHS[(int) $date->format('n') - 1], 'L');
                }
                $previous = $date;
                foreach ($days as $day => $cell) {
                    if ($cell !== null) {
                        $total = $dates['dias'][$cell]['total'] ?? 0;
                        $this->mapCell($x, $y + 7.0 + $day * $side, $side, $side, $levels->color($total), $side >= 6.0 ? $total : 0);
                    }
                }
            }
            foreach (self::DAYS as $day => $name) {
                $this->mapLabel(self::MARGIN, $y + 7.0 + $day * $side, self::DAY_NAMES, $name, 'L', $side);
            }
            $this->SetXY(self::MARGIN, $y + $height);
        }
        $this->Ln(1);
    }

    private function mapLabel(float $x, float $y, float $width, string $text, string $align, float $height = 4.0): void
    {
        $this->SetFont('helvetica', '', 6.0);
        $this->SetTextColor(...Palette::MUTED);
        $this->setCellPaddings(0, 0, 0, 0);
        $this->SetXY($x, $y);
        $this->Cell($width, $height, $text, 0, 0, $align);
        $this->setCellPaddings(1.5, 0.5, 1.5, 0.5);
    }

    /** Una casilla con su cantidad, que en papel no hay cómo señalarla para verla; en cero, sola. */
    private function mapCell(float $x, float $y, float $width, float $height, string $color, int $total): void
    {
        $this->SetFillColor(...self::rgb($color));
        $this->Rect($x, $y, $width - 0.4, $height - 0.4, 'F');
        if ($total > 0) {
            $this->SetFont('helvetica', '', 5.5);
            $this->SetTextColor(...self::readableOn($color));
            $this->setCellPaddings(0, 0, 0, 0);
            $this->SetXY($x, $y);
            $this->Cell($width - 0.4, $height - 0.4, number_format($total), 0, 0, 'C', false, '', 1);
            $this->setCellPaddings(1.5, 0.5, 1.5, 0.5);
        }
    }

    private function breakdowns(): void
    {
        ['desglose' => $places, 'usuarios' => $users, 'roles' => $roles, 'acciones' => $actions] = $this->charts;
        if ($places !== null) {
            $this->topChart($places['tipo'] === 'modulo' ? 'Acciones por módulo' : 'Acciones por función', $places);
        }
        $this->topChart('Acciones por usuario', $users);
        foreach ($roles as $role) {
            $this->roleChart($role);
        }
        if ($actions !== null) {
            $this->topChart('Acciones por tipo', $actions);
        }
    }

    /**
     * @param  array{cuantos: int, barras: list<array{nombre: string, total: int}>}  $top
     */
    private function topChart(string $title, array $top): void
    {
        $shown = count($top['barras']);
        $highest = max(array_column($top['barras'], 'total'));
        $this->barChart(
            $title.($top['cuantos'] > $shown ? ". Los {$shown} con más, de {$top['cuantos']}" : ''),
            array_map(fn (array $bar): array => [
                $bar['nombre'],
                [[$bar['total'] / $highest, self::COLOR]],
                self::actions($bar['total']).' · '.number_format($bar['total'] * 100 / $this->summary->total, 1).'%',
            ], $top['barras']),
        );
    }

    /**
     * Las funciones que más usa un rol, cada barra partida por tipo de acción.
     *
     * @param  array{nombre: string, total: int, cuantas: int, funciones: list<array{nombre: string, total: int, acciones: array<string, int>}>}  $role
     */
    private function roleChart(array $role): void
    {
        $shown = count($role['funciones']);
        $highest = max(array_column($role['funciones'], 'total'));
        $used = array_merge(...array_column($role['funciones'], 'acciones'));
        $this->barChart(
            "Actividad por rol: {$role['nombre']}, ".self::actions($role['total']).($role['cuantas'] > $shown ? ". {$shown} de {$role['cuantas']} funciones" : ''),
            array_map(static fn (array $function): array => [
                $function['nombre'],
                array_values(array_map(
                    static fn (string $action, string $color): array => [($function['acciones'][$action] ?? 0) / $highest, $color, number_format($function['acciones'][$action] ?? 0)],
                    array_keys(self::ACTION_COLORS),
                    self::ACTION_COLORS,
                )),
                self::actions($function['total']),
            ], $role['funciones']),
            array_intersect_key(self::ACTION_COLORS, $used),
        );
    }

    private function timeline(): void
    {
        ['agrupacion' => $grouping, 'puntos' => $points] = $this->charts['tiempo'];
        $totals = array_map(floatval(...), array_column($points, 'total'));
        $this->lineChart(
            'Actividad por mes/día. Agrupada por '.self::GROUPINGS[$grouping],
            array_column($points, 'etiqueta'),
            [['name' => 'Acciones', 'color' => self::COLOR, 'values' => $totals]],
            // Múltiplo de cuatro: las cinco marcas del eje quedan en enteros, que no hay medias acciones.
            max(4.0, ceil(max($totals) / 4) * 4),
            static fn (float $total): string => number_format($total),
            withValues: true,
        );
    }

    private function listing(): void
    {
        if ($this->records === null) {
            $this->sectionTitle('Registros');
            $this->paragraph('El listado no se incluye: son '.number_format($this->summary->total).' registros y el PDF admite hasta '.number_format(self::MAX_RECORDS).'. Use más filtros o descargue el Excel.');

            return;
        }
        $this->sectionTitle('Registros');
        $this->table(
            $this->sized([['Módulo', 26.0, 'L'], ['Opción', 36.0, 'L'], ['Función', 0.0, 'L'], ['Usuario', 40.0, 'L'], ['Rol', 28.0, 'L'], ['Acción', 18.0, 'C'], ['Consecutivo', 20.0, 'C'], ['Fecha', 28.0, 'C'], ['IP', 24.0, 'C']]),
            array_map(static fn (RegistroAuditoria $record): array => [
                $record->module,
                $record->option,
                $record->function,
                $record->userName,
                $record->roleName,
                RegistroAuditoria::actionLabel($record->action),
                $record->reference,
                $record->dateTime(),
                $record->ipAddress,
            ], $this->records),
            null,
            7.0,
        );
    }

    private function paragraph(string $text): void
    {
        $this->SetFont('helvetica', '', 7.5);
        $this->SetTextColor(...Palette::MUTED);
        $this->MultiCell(0, 4, $text, 0, 'L', false, 1);
        $this->Ln(1);
    }

    /**
     * @param  list<array{string, float, string}>  $columns  nombre, ancho (0 toma lo que dejan las demás) y alineación
     * @return list<array{label: string, width: float, align: string}>
     */
    private function sized(array $columns): array
    {
        $free = $this->contentWidth() - array_sum(array_column($columns, 1));

        return array_map(static fn (array $column): array => ['label' => $column[0], 'width' => $column[1] ?: $free, 'align' => $column[2]], $columns);
    }

    /** @param  array<string, mixed>  $indicator */
    private static function count(array $indicator): string
    {
        return $indicator['cantidad'] === null ? 'No aplica' : number_format($indicator['cantidad'])." {$indicator['unidad']}";
    }

    private static function actions(int $total): string
    {
        return number_format($total).($total === 1 ? ' acción' : ' acciones');
    }
}
