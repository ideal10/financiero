<?php

declare(strict_types=1);

namespace App\Users;

use App\Query;
use mysqli;

/**
 * Reads the application's users (`usuarios`).
 */
final class UserRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The full name of the user with this identity document, or '' when
     * there is none.
     */
    public function nameByDocument(string $document): string
    {
        $rows = Query::select($this->connection, 'SELECT nom_usu FROM usuarios WHERE cc_usu = ? LIMIT 1', [$document]);

        return (string) ($rows[0]['nom_usu'] ?? '');
    }
}
