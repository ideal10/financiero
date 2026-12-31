<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

/** Los días de un mes que se le quitan al sueldo, con lo que valen. */
final readonly class LineaNovedad
{
    public function __construct(
        public int $vigencia,
        public int $mes,
        public float $porcentaje,
        public int $dias,
        public float $valorDia,
    ) {
    }

    /** AAAA-MM. */
    public function periodo(): string
    {
        return sprintf('%04d-%02d', $this->vigencia, $this->mes);
    }

    public function valor(): float
    {
        return $this->dias * $this->valorDia;
    }

    /** Del mismo mes y el mismo porcentaje. */
    public function esLaDe(self $otra): bool
    {
        return $this->periodo() === $otra->periodo() && abs($this->porcentaje - $otra->porcentaje) < 0.005;
    }

    public function esIgual(self $otra): bool
    {
        return $this->esLaDe($otra) && $this->dias === $otra->dias && abs($this->valorDia - $otra->valorDia) < 0.005;
    }

    /** @return array{periodo: string, porcentaje: float, dias: int, valor_dia: float} */
    public function fila(): array
    {
        return ['periodo' => $this->periodo(), 'porcentaje' => $this->porcentaje, 'dias' => $this->dias, 'valor_dia' => $this->valorDia];
    }
}
