<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Prestacion;

use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

/** Los pagos mensuales que forman la base de una prestación. */
final readonly class Factores
{
    /** @param  array<string, float>  $valores  por su nombre en la cuenta */
    private function __construct(private array $valores)
    {
    }

    /**
     * El sueldo, los auxilios si no pasa sus topes, y los otros factores de esa prestación.
     *
     * @param  array<string, float>  $otros  por su nombre en la cuenta
     */
    public static function de(float $salario, VariablesGenerales $variables, array $otros): self
    {
        return self::con([
            'sueldo' => $salario,
            'transporte' => $salario <= $variables->valores['base_transporte'] ? $variables->valores['transporte'] : 0.0,
            'alimentación' => $salario <= $variables->valores['base_alimentacion'] ? $variables->valores['alimentacion'] : 0.0,
        ] + $otros);
    }

    /**
     * Con el sueldo y los auxilios en promedio, para quien cambió de salario hace poco.
     *
     * @param  array{sueldo: float, transporte: float, alimentacion: float}  $promedio  de ContratoPrestacion::promedio()
     * @param  array<string, float>  $otros
     */
    public static function enPromedio(array $promedio, array $otros): self
    {
        return self::con(['sueldo en promedio' => $promedio['sueldo'], 'transporte en promedio' => $promedio['transporte'], 'alimentación en promedio' => $promedio['alimentacion']] + $otros);
    }

    /** @param  array<string, float>  $valores */
    private static function con(array $valores): self
    {
        return new self(array_filter($valores, static fn (float $valor): bool => $valor > 0));
    }

    public function total(): float
    {
        return array_sum($this->valores);
    }

    public function cuenta(): string
    {
        return implode(' + ', array_map(static fn (string $nombre, float $valor): string => Pesos::escribir($valor)." de {$nombre}", array_keys($this->valores), $this->valores));
    }
}
