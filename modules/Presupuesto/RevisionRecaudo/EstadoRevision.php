<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

/**
 * Cómo quedó un recaudo de tesorería frente al presupuesto de ingresos.
 */
enum EstadoRevision: string
{
    case NoPaso = 'no_paso';
    case PasoDeMenos = 'de_menos';
    case PasoDeMas = 'de_mas';
    case SinRubro = 'sin_rubro';
    case PorClasificar = 'por_clasificar';
    case NoLleva = 'no_lleva';
    case Completo = 'completo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::NoPaso => 'No pasó',
            self::PasoDeMenos => 'Pasó de menos',
            self::PasoDeMas => 'Pasó de más',
            self::SinRubro => 'Concepto sin rubro',
            self::PorClasificar => 'Por clasificar',
            self::NoLleva => 'De terceros',
            self::Completo => 'Completo',
        };
    }

    /** El tono del stylebook. */
    public function tono(): string
    {
        return match ($this) {
            self::NoPaso, self::PasoDeMenos, self::PasoDeMas => 'danger',
            self::SinRubro, self::PorClasificar => 'warning',
            self::NoLleva => 'neutral',
            self::Completo => 'success',
        };
    }

    /** Si alguien tiene que mirarlo: lo completo y lo recaudado para terceros están bien. */
    public function porRevisar(): bool
    {
        return ! in_array($this, [self::NoLleva, self::Completo], true);
    }
}
