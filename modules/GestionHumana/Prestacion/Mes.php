<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use DateTimeImmutable;

/** Un mes de un año, para comparar en qué mes se causó y en cuál se pagó. */
final readonly class Mes
{
    private const array NOMBRES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    public function __construct(public int $anio, public int $mes)
    {
    }

    public static function de(DateTimeImmutable $fecha): self
    {
        return new self((int) $fecha->format('Y'), (int) $fecha->format('n'));
    }

    /** Cuántos meses hay desde otro; negativo si el otro es posterior. */
    public function desde(self $otro): int
    {
        return ($this->anio - $otro->anio) * 12 + $this->mes - $otro->mes;
    }

    public function ultimoDia(): DateTimeImmutable
    {
        return new DateTimeImmutable(sprintf('last day of %04d-%02d', $this->anio, $this->mes));
    }

    public function nombre(): string
    {
        return self::NOMBRES[$this->mes]." de {$this->anio}";
    }
}
