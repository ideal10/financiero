<?php

declare(strict_types=1);

namespace App\Stylebook;

use App\Home\FavoriteOptionRepository;
use App\Home\OptionSearch;
use App\Home\PinnedOptionCache;
use Closure;
use Illuminate\Database\Connection;

/**
 * The options the user may open, as the search of the toolbar of a stylebook
 * screen (<ui-menu-search>) takes them, with their favourites.
 */
final class SearchOptions
{
    /**
     * @param  array<string, mixed>  $session  PinnedOptionCache keeps the favourites in it
     * @param  Closure(): Connection  $db
     * @return list<array{id: int, label: string, module: string, href: string, favorite: bool}>
     */
    public static function fromSession(array &$session, Closure $db): array
    {
        $pinnedIds = PinnedOptionCache::ids($session, static fn (): FavoriteOptionRepository => new FavoriteOptionRepository($db()));

        return array_map(
            static fn (array $option): array => [
                'id' => $option['id'], 'label' => $option['name'], 'module' => $option['module'], 'href' => $option['url'],
                'favorite' => in_array($option['id'], $pinnedIds, true),
            ],
            OptionSearch::visible($session['opciones'] ?? [], $session['navegacion'] ?? []),
        );
    }
}
