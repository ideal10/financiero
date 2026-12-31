<?php

declare(strict_types=1);

namespace Modules\Administracion\Perfil;

use RuntimeException;

/**
 * El perfil que se elimina o se inactiva tiene usuarios: no se hace nada
 * hasta que se confirme qué pasa con ellos.
 */
final class UsuariosPendientes extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('El perfil tiene usuarios: escoja qué hacer con ellos.');
    }
}
