<?php

declare(strict_types=1);

namespace App\Home;

use Illuminate\Database\Connection;

/**
 * The menu options a user pinned on the home page (`opciones_favoritas`).
 */
final class FavoriteOptionRepository
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * The user's favourite option ids, oldest first.
     *
     * @return list<int>
     */
    public function forUser(int $userId): array
    {
        return $this->db->table('opciones_favoritas')
            ->where('id_usuario', $userId)
            ->orderBy('creado')
            ->orderBy('id_opcion')
            ->pluck('id_opcion')
            ->map(static fn (mixed $optionId): int => (int) $optionId)
            ->all();
    }

    /**
     * Pins an option; pinning it again keeps its place.
     */
    public function add(int $userId, int $optionId): void
    {
        $this->db->table('opciones_favoritas')->insertOrIgnore([
            'id_usuario' => $userId,
            'id_opcion' => $optionId,
        ]);
    }

    public function remove(int $userId, int $optionId): void
    {
        $this->db->table('opciones_favoritas')
            ->where('id_usuario', $userId)
            ->where('id_opcion', $optionId)
            ->delete();
    }
}
