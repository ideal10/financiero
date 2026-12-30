<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** Lo que se escoge en la pantalla para calcular la retención de un empleado. */
final readonly class OpcionesRetencion
{
    public function __construct(public int $procedimiento = 1, public Deducciones $deducciones = new Deducciones())
    {
    }

    /**
     * @param  array<string, mixed>  $entrada  procedimiento, dependiente ('S' o 'N'), vivienda y medicina
     *
     * @throws InvalidRetencion
     */
    public static function fromInput(array $entrada, string $empleado): self
    {
        return new self(
            (int) ($entrada['procedimiento'] ?? 1) === 2 ? 2 : 1,
            new Deducciones(
                ($entrada['dependiente'] ?? 'N') === 'S',
                self::valor($entrada['vivienda'] ?? 0, "Los intereses de vivienda de {$empleado}"),
                self::valor($entrada['medicina'] ?? 0, "La medicina prepagada de {$empleado}"),
            ),
        );
    }

    /** @throws InvalidRetencion si no es un número de cero en adelante */
    public static function valor(mixed $valor, string $nombre): float
    {
        if (! is_numeric($valor) || (float) $valor < 0 || (float) $valor > 999_999_999_999) {
            throw new InvalidRetencion("{$nombre}: escriba un número de cero en adelante.");
        }

        return (float) $valor;
    }
}
