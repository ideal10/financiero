<?php

declare(strict_types=1);

namespace Modules\GestionHumana\VariablesGenerales;

use RuntimeException;

/**
 * La vigencia no tiene variables generales, así que su nómina no se puede
 * calcular: nunca se usan las de otro año. El mensaje se muestra al usuario.
 */
final class SinVariablesGenerales extends RuntimeException
{
    public function __construct(public readonly int $vigencia, ?string $mensaje = null)
    {
        parent::__construct($mensaje ?? "No existen las variables generales de {$vigencia}. Créelas en Parametrización > Nómina > Variables generales.");
    }

    public static function sinHoras(int $vigencia): self
    {
        return new self($vigencia, "Faltan las horas mensuales de {$vigencia}. Escríbalas en Parametrización > Nómina > Variables generales.");
    }
}
