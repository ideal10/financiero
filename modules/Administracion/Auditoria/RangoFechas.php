<?php

declare(strict_types=1);

namespace Modules\Administracion\Auditoria;

use DateTimeImmutable;

/**
 * Las fechas que cubren las gráficas: las del filtro o, donde falte una (o no
 * exista en el calendario, 2026-02-31), el primer o el último día con acciones.
 */
final readonly class RangoFechas
{
    private function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
    }

    /**
     * @param  array<string, int>  $perDay  Y-m-d => acciones, en orden
     * @return self|null null si no hay acciones
     */
    public static function of(array $perDay, string $from, string $to): ?self
    {
        if ($perDay === []) {
            return null;
        }

        return new self(
            self::day($from) ?? new DateTimeImmutable((string) array_key_first($perDay)),
            self::day($to) ?? new DateTimeImmutable((string) array_key_last($perDay)),
        );
    }

    /** Cuántos días son, con el primero y el último. */
    public function days(): int
    {
        return (int) $this->start->diff($this->end)->days + 1;
    }

    private static function day(string $date): ?DateTimeImmutable
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $day !== false && $day->format('Y-m-d') === $date ? $day : null;
    }
}
