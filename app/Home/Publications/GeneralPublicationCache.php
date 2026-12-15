<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Ideal10\Ideal10ApiUnavailable;
use Closure;

/**
 * The general publications kept in the session for a few minutes, so the
 * home page doesn't call ideal-10.com on every visit. When the API can't be
 * read the home page goes on without them, and the failure is remembered
 * for a minute so a site that is down doesn't slow every visit.
 */
final class GeneralPublicationCache
{
    public const string SESSION_KEY = 'generalPublications';

    public const int TTL_SECONDS = 300;

    public const int FAILURE_TTL_SECONDS = 60;

    /**
     * @param  array<string, mixed>  $session  `$_SESSION`
     * @param  Closure(): list<Publication>  $load  reads them from the API
     * @param  int  $now  Unix time
     * @return list<Publication>
     */
    public static function publications(array &$session, Closure $load, int $now): array
    {
        $cached = $session[self::SESSION_KEY] ?? null;
        if (is_array($cached) && is_int($cached['expires'] ?? null) && $cached['expires'] > $now && is_array($cached['items'] ?? null)) {
            return array_map(Publication::fromApi(...), $cached['items']);
        }

        try {
            $publications = $load();
            $session[self::SESSION_KEY] = [
                'expires' => $now + self::TTL_SECONDS,
                'items' => array_map(static fn (Publication $publication): array => $publication->toArray(), $publications),
            ];

            return $publications;
        } catch (Ideal10ApiUnavailable $e) {
            error_log('General publications unavailable: ' . $e->getMessage());
            $session[self::SESSION_KEY] = ['expires' => $now + self::FAILURE_TTL_SECONDS, 'items' => []];

            return [];
        }
    }

    /**
     * Forgets them, e.g. so the next visit reads them again.
     *
     * @param  array<string, mixed>  $session
     */
    public static function forget(array &$session): void
    {
        unset($session[self::SESSION_KEY]);
    }
}
