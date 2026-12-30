<?php

declare(strict_types=1);

namespace Modules\Administracion\Perfil;

use RuntimeException;

/**
 * Los permisos del perfil cambian y tiene usuarios: no se guarda nada hasta
 * que quien lo edita diga a quién se le aplican.
 */
final class AlcancePendiente extends RuntimeException
{
    /**
     * @param  list<array{id: int, nombre: string, usuario: string, activo: bool, individual: bool, diferencias: int}>  $users
     * @param  int  $changes  cuántas opciones cambian
     */
    public function __construct(public readonly array $users, public readonly int $changes)
    {
        parent::__construct('¿A quién deseas aplicar los cambios de permisos?');
    }
}
