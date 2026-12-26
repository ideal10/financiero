<?php

declare(strict_types=1);

namespace App\Identity;

use App\Query;
use mysqli;

/**
 * SubjectLinks in the `identity_subjects` table of the tenant database
 * (Database/Migraciones/2026_12_21_000090_create_identity_subjects.php).
 */
final readonly class DatabaseSubjectLinks implements SubjectLinks
{
    public function __construct(private mysqli $connection)
    {
    }

    public function localIdFor(string $sub): ?int
    {
        $rows = Query::select($this->connection, 'SELECT usuario_id FROM identity_subjects WHERE sub = ?', [$sub]);

        return $rows === [] ? null : (int) $rows[0]['usuario_id'];
    }

    public function link(string $sub, int $localId): void
    {
        Query::execute($this->connection, 'DELETE FROM identity_subjects WHERE sub = ? OR usuario_id = ?', [$sub, (string) $localId]);
        Query::execute(
            $this->connection,
            'INSERT INTO identity_subjects (sub, usuario_id, vinculado) VALUES (?, ?, NOW())',
            [$sub, (string) $localId],
        );
    }
}
