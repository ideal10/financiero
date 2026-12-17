<?php

declare(strict_types=1);

namespace Modules\Contabilidad;

use App\Query;
use mysqli;

/**
 * The fiscal year the administrator gave a user, as the legacy
 * `vigencia_usuarios()` (funciones.inc) read it: the `tipo` of the user's
 * `dominios` PERMISO_MODIFICA_DOC row (valor_inicial = the user's ID). With
 * several rows the last one the database returns wins; with none it is
 * blank.
 */
final class VigenciaUsuario
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    public function of(string $user): string
    {
        $rows = Query::select(
            $this->connection,
            "SELECT dom.tipo FROM dominios dom WHERE dom.nombre_dominio = 'PERMISO_MODIFICA_DOC' AND dom.valor_inicial = ?",
            [$user],
        );

        return $rows === [] ? '' : (string) $rows[array_key_last($rows)]['tipo'];
    }
}
