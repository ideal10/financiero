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
        return new self(array_filter([
            'sueldo' => $salario,
            'transporte' => $salario <= $variables->valores['base_transporte'] ? $variables->valores['transporte'] : 0.0,
            'alimentación' => $salario <= $variables->valores['base_alimentacion'] ? $variables->valores['alimentacion'] : 0.0,
        ] + $otros, static fn (float $valor): bool => $valor > 0));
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
