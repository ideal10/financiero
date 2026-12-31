<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Novedad;

use InvalidArgumentException;

/** Unas vacaciones o una incapacidad que no se pueden guardar; el mensaje es para el usuario. */
final class InvalidNovedad extends InvalidArgumentException
{
    /** @param  string  $campo  el del formulario, para señalarlo; vacío si no es de uno solo */
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
