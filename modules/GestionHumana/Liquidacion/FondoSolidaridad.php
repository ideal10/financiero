<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

/** La tarifa del fondo de solidaridad pensional según el ingreso base del mes. */
final readonly class FondoSolidaridad
{
    /** @param  list<array{desde: float, tarifa: float}>  $rangos  en pesos y en fracción */
    public function __construct(private array $rangos)
    {
    }

    /** @param  iterable<array<string, mixed>>  $filas  con rangoinicial, en pesos, y porcentaje, en fracción */
    public static function fromRows(iterable $filas): self
    {
        $rangos = [];
        foreach ($filas as $fila) {
            $rangos[] = ['desde' => (float) $fila['rangoinicial'], 'tarifa' => (float) $fila['porcentaje']];
        }
        usort($rangos, static fn (array $a, array $b): int => $a['desde'] <=> $b['desde']);

        return new self($rangos);
    }

    /** Cada rango empieza en su valor: con dieciséis salarios justos ya es el segundo. */
    public function tarifa(float $base): float
    {
        $tarifa = 0.0;
        foreach ($this->rangos as $rango) {
            if ($base >= $rango['desde']) {
                $tarifa = $rango['tarifa'];
            }
        }

        return $tarifa;
    }
}
