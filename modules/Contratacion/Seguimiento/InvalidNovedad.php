<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use RuntimeException;

/** Una novedad que no se puede guardar; `campo` dice junto a cuál va el mensaje, o vacío. */
final class InvalidNovedad extends RuntimeException
{
    public function __construct(string $mensaje, public readonly string $campo = '')
    {
        parent::__construct($mensaje);
    }
}
