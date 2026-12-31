<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Las acciones por día, semana, mes o año, según lo largo del rango: así la
 * gráfica no queda con cientos de puntos ni con uno solo. Lo que no tuvo
 * acciones va en cero.
 */
final readonly class LineaTiempo
{
    /** Hasta cuántos días de rango va cada agrupación; con más, por año. */
    private const array MAX_DAYS = ['dia' => 31, 'semana' => 183, 'mes' => 1830];

    private const array MONTHS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

    /**
     * @param  string  $groupedBy  dia, semana, mes o anio
     * @param  list<array{etiqueta: string, total: int}>  $points
     */
    private function __construct(
        public string $groupedBy,
        public array $points,
    ) {
    }

    /**
     * @param  array<string, int>  $perDay  Y-m-d => acciones, en orden
     * @param  string  $from  la fecha inicial del filtro, o '' para empezar en el primer registro
     * @param  string  $to  la final, o '' para terminar en el último
     */
    public static function of(array $perDay, string $from, string $to): self
    {
        $range = RangoFechas::of($perDay, $from, $to);
        if ($range === null) {
            return new self('dia', []);
        }
        $start = $range->start;
        $end = $range->end;
        $groupedBy = self::grouping($range->days());

        $totals = [];
        for ($date = self::startOf($start, $groupedBy); $date <= $end; $date = $date->modify(self::step($groupedBy))) {
            $totals[$date->format('Y-m-d')] = 0;
        }
        foreach ($perDay as $day => $total) {
            $key = self::startOf(new DateTimeImmutable($day), $groupedBy)->format('Y-m-d');
            $totals[$key] = ($totals[$key] ?? 0) + $total;
        }

        return new self($groupedBy, array_map(
            // Una semana que empieza antes del rango se nombra por el primer día que sí entra.
            static fn (string $day, int $total): array => ['etiqueta' => self::label(max(new DateTimeImmutable($day), $start), $groupedBy), 'total' => $total],
            array_keys($totals),
            array_values($totals),
        ));
    }

    /**
     * @return array{agrupacion: string, puntos: list<array{etiqueta: string, total: int}>}
     */
    public function toArray(): array
    {
        return ['agrupacion' => $this->groupedBy, 'puntos' => $this->points];
    }

    private static function grouping(int $days): string
    {
        foreach (self::MAX_DAYS as $grouping => $max) {
            if ($days <= $max) {
                return $grouping;
            }
        }

        return 'anio';
    }

    private static function startOf(DateTimeImmutable $day, string $groupedBy): DateTimeImmutable
    {
        return match ($groupedBy) {
            'semana' => $day->modify('-'.((int) $day->format('N') - 1).' days'),
            'mes' => $day->modify('first day of this month'),
            'anio' => $day->setDate((int) $day->format('Y'), 1, 1),
            default => $day,
        };
    }

    private static function step(string $groupedBy): string
    {
        return ['dia' => '+1 day', 'semana' => '+1 week', 'mes' => '+1 month', 'anio' => '+1 year'][$groupedBy];
    }

    private static function label(DateTimeImmutable $day, string $groupedBy): string
    {
        return match ($groupedBy) {
            'mes' => self::MONTHS[(int) $day->format('n') - 1].' '.$day->format('Y'),
            'anio' => $day->format('Y'),
            default => $day->format('d/m/Y'),
        };
    }
}
