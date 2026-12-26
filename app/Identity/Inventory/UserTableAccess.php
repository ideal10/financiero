<?php

declare(strict_types=1);

namespace App\Identity\Inventory;

/**
 * How one SQL statement uses the legacy `usuarios` table. Cases are listed
 * in precedence order: a statement that both joins the table and reads
 * `pass_usu` is a Credentials access, one that updates it is an Update.
 */
enum UserTableAccess: string
{
    /** `INSERT INTO usuarios`: creates a user. */
    case Insert = 'insert';

    /** `UPDATE usuarios`: changes a user (password, role, state, photo…). */
    case Update = 'update';

    /** `DELETE FROM usuarios`: removes users. */
    case Delete = 'delete';

    /** Reads `pass_usu`: a login or password check. */
    case Credentials = 'credentials';

    /** Reads `usuarios` together with other tables (JOIN or comma join). */
    case Join = 'join';

    /** Reads `usuarios` alone, usually one user by document or nickname. */
    case Lookup = 'lookup';
}
