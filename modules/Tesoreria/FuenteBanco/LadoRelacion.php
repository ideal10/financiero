<?php

declare(strict_types=1);

namespace Modules\Tesoreria\FuenteBanco;

/**
 * Desde dónde se edita la relación: las cuentas de una fuente o las fuentes de
 * una cuenta. El valor es su columna en `teso_banco_fuente`.
 */
enum LadoRelacion: string
{
    case Fuente = 'fuente';
    case Cuenta = 'banco';

    public function other(): self
    {
        return $this === self::Fuente ? self::Cuenta : self::Fuente;
    }

    public function label(): string
    {
        return $this === self::Fuente ? 'Fuente' : 'Cuenta bancaria';
    }
}
