<?php

declare(strict_types=1);

namespace App\Home;

/**
 * The favourites the home page shows: the pinned options the user may still
 * open, in the order they were pinned. Options that were removed from the
 * menu or whose permission was taken away are left out.
 */
final class FavoriteOptions
{
    public const int LIMIT = 12;

    /**
     * @param  list<int>  $pinnedIds  oldest first
     * @param  list<array{id: int, name: string, url: string, module: string}>  $visibleOptions
     * @return list<array{id: int, name: string, url: string, module: string}>
     */
    public static function shown(array $pinnedIds, array $visibleOptions): array
    {
        $byId = array_column($visibleOptions, null, 'id');

        $shown = [];
        foreach ($pinnedIds as $id) {
            if (isset($byId[$id]) && ! isset($shown[$id])) {
                $shown[$id] = $byId[$id];
            }
        }

        return array_slice(array_values($shown), 0, self::LIMIT);
    }

    /**
     * Whether the user may pin one more option.
     *
     * @param  list<int>  $pinnedIds
     * @param  list<array{id: int, name: string, url: string, module: string}>  $visibleOptions
     */
    public static function hasRoomFor(array $pinnedIds, array $visibleOptions): bool
    {
        return count(self::shown($pinnedIds, $visibleOptions)) < self::LIMIT;
    }
}
