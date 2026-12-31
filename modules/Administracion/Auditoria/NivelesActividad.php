<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

/**
 * El nivel de color de cada casilla de los mapas de actividad en el PDF, con
 * los mismos cortes y colores de la pantalla (mapa() y calendario() de
 * assets/js/Administracion/Reportes/auditoria_graficas.js).
 */
final readonly class NivelesActividad
{
    public const string SIN_ACTIVIDAD = '#e9edf2';

    /** De menos a más actividad. */
    public const array COLORES = ['#b9f3d9', '#66dcb0', '#00bc7d', '#008a5c', '#00523a'];

    /**
     * @param  list<int>  $cuts  la mayor cantidad de cada nivel, de menos a más
     */
    private function __construct(private array $cuts)
    {
    }

    /**
     * Tramos iguales, de cero a la casilla con más acciones: el mapa por horario.
     *
     * @param  non-empty-list<int>  $totals
     */
    public static function equal(array $totals): self
    {
        $highest = max($totals);
        $step = max(1, (int) ceil($highest / count(self::COLORES)));

        return new self(self::distinct(array_map(static fn (int $level): int => min(($level + 1) * $step, $highest), array_keys(self::COLORES))));
    }

    /**
     * Reparten por igual los días con actividad: el calendario, donde con tramos
     * iguales casi todos saldrían del mismo color.
     *
     * @param  non-empty-list<int>  $totals  solo los días con acciones
     */
    public static function balanced(array $totals): self
    {
        sort($totals);
        $levels = count(self::COLORES);

        return new self(self::distinct(array_map(static fn (int $level): int => $totals[(int) ceil(($level + 1) * count($totals) / $levels) - 1], array_keys(self::COLORES))));
    }

    public function color(int $total): string
    {
        return $total === 0 ? self::SIN_ACTIVIDAD : self::COLORES[array_find_key($this->cuts, static fn (int $cut): bool => $total <= $cut)];
    }

    /**
     * @return array<array-key, string> "2 a 5" => su color
     */
    public function legend(): array
    {
        $legend = ['Sin actividad' => self::SIN_ACTIVIDAD];
        foreach ($this->cuts as $level => $to) {
            $from = ($this->cuts[$level - 1] ?? 0) + 1;
            $legend[$from === $to ? number_format($to) : number_format($from).' a '.number_format($to)] = self::COLORES[$level];
        }

        return $legend;
    }

    /**
     * @param  list<int>  $cuts
     * @return list<int>
     */
    private static function distinct(array $cuts): array
    {
        return array_values(array_unique($cuts));
    }
}
