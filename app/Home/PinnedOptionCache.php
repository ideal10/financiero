<?php

declare(strict_types=1);

namespace App\Home;

use Closure;
use RuntimeException;

/**
 * The ids of the options the user pinned, kept in the session so the
 * toolbar search of every page can star them without a query per page.
 * Inicio::favorito() replaces them whenever the user pins or unpins one.
 * They are stored with the user's id, so a session reused by another login
 * reads that user's favourites again.
 */
final class PinnedOptionCache
{
    public const string SESSION_KEY = 'favoriteOptionIds';

    /**
     * The cached ids, read once per session. Nothing is cached while
     * opciones_favoritas cannot be read (a session started before the login
     * ran its migration), so the next page tries again.
     *
     * @param  array<string, mixed>  $session  `$_SESSION`
     * @param  Closure(): FavoriteOptionRepository  $repository
     * @return list<int>
     */
    public static function ids(array &$session, Closure $repository): array
    {
        $userId = (int) ($session['id'] ?? 0);
        if ($userId === 0) {
            return [];
        }

        $cached = $session[self::SESSION_KEY] ?? null;
        if (is_array($cached) && ($cached['user'] ?? null) === $userId && is_array($cached['ids'] ?? null)) {
            return array_values(array_map(intval(...), $cached['ids']));
        }

        try {
            $ids = $repository()->forUser($userId);
        } catch (RuntimeException) {
            return [];
        }
        self::replace($session, $ids);

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $session  `$_SESSION`
     * @param  list<int>  $ids
     */
    public static function replace(array &$session, array $ids): void
    {
        $session[self::SESSION_KEY] = ['user' => (int) ($session['id'] ?? 0), 'ids' => $ids];
    }
}
