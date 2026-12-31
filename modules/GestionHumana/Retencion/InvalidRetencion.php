<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use DomainException;

/** Lo que se envió no se puede guardar; el mensaje es para el usuario. */
final class InvalidRetencion extends DomainException
{
    /** @param  string  $campo  el del formulario, para señalarlo; vacío si no es de uno solo */
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
