<?php

declare(strict_types=1);

namespace App\Home;

use App\Query;
use mysqli;

/**
 * The menu options a user pinned on the home page (`opciones_favoritas`).
 */
final class FavoriteOptionRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The user's favourite option ids, oldest first.
     *
     * @return list<int>
     */
    public function forUser(int $userId): array
    {
        $rows = Query::select(
            $this->connection,
            'SELECT id_opcion FROM opciones_favoritas WHERE id_usuario = ? ORDER BY creado, id_opcion',
            [$userId]
        );

        return array_map(static fn (array $row): int => (int) $row['id_opcion'], $rows);
    }

    /**
     * Pins an option; pinning it again keeps its place.
     */
    public function add(int $userId, int $optionId): void
    {
        Query::execute(
            $this->connection,
            'INSERT IGNORE INTO opciones_favoritas (id_usuario, id_opcion) VALUES (?, ?)',
            [$userId, $optionId]
        );
    }

    public function remove(int $userId, int $optionId): void
    {
        Query::execute(
            $this->connection,
            'DELETE FROM opciones_favoritas WHERE id_usuario = ? AND id_opcion = ?',
            [$userId, $optionId]
        );
    }
}
