<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use InvalidArgumentException;

/** Una preliquidación que no se puede guardar; el mensaje es para el usuario. */
final class InvalidPreliquidacion extends InvalidArgumentException
{
    /** @param  string  $campo  el del formulario, para señalarlo; vacío si no es de uno solo */
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
