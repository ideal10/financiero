<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** Cómo trata la retención en la fuente a un pago, por el código de su variable. */
enum ClasePago
{
    case Laboral;

    /** En el procedimiento 1 se le retiene aparte del resto del mes (artículo 385). */
    case PrimaNavidad;

    /** Solo paga sobre lo que pase de 1.000 UVT en el mes (artículo 206, numeral 5). */
    case Mesada;

    /** Cesantías con sus intereses y viáticos: no se les retiene. */
    case SinRetencion;

    public static function de(string $variable): self
    {
        return match ($variable) {
            '15' => self::PrimaNavidad,
            '49' => self::Mesada,
            '17', '27', '52' => self::SinRetencion,
            default => self::Laboral,
        };
    }
}
