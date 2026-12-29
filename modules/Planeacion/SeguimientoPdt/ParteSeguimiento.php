<?php

declare(strict_types=1);

namespace Modules\Planeacion\SeguimientoPdt;

/** Las dos pestañas del seguimiento: las cantidades de las metas y sus recursos. */
enum ParteSeguimiento: string
{
    case Fisico = 'fisico';
    case Financiero = 'financiero';

    /** La física si lo que llega no es ninguna. */
    public static function desde(mixed $valor): self
    {
        return is_string($valor) ? self::tryFrom($valor) ?? self::Fisico : self::Fisico;
    }

    public function nombre(): string
    {
        return match ($this) {
            self::Fisico => 'Avance físico',
            self::Financiero => 'Avance financiero',
        };
    }
}
