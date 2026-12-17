<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Database;
use App\Ideal10\Ideal10Api;
use App\Storage;

/**
 * Wires the publications for the pages that show them (the home page and
 * /principal/publicaciones) against the current tenant: its database and
 * uploads, and ideal-10.com's API for the general ones.
 */
final readonly class HomePublications
{
    private function __construct(private PublicationFeed $feed)
    {
    }

    public static function forCurrentTenant(): self
    {
        return new self(new PublicationFeed(
            new EntityPublicationRepository(Database::connection()),
            new MarkdownRenderer(),
            new PublicationImages(Storage::uploads()),
        ));
    }

    /**
     * Every publication active on $today (Y-m-d), general and the entity's,
     * newest first. The general ones come from the session cache.
     *
     * @param  array<string, mixed>  $session  `$_SESSION`
     * @return list<Publication>
     */
    public function active(array &$session, string $today, int $now): array
    {
        $general = GeneralPublicationCache::publications(
            $session,
            static fn (): array => (new GeneralPublications(Ideal10Api::fromEnv()))->all(),
            $now
        );

        return $this->feed->active($general, $today);
    }

    /**
     * One active publication for its reader page, or null. A general one is
     * read fresh from the API.
     *
     * @throws \App\Ideal10\Ideal10ApiUnavailable when a general one can't be read
     */
    public function find(PublicationSource $source, int $id, string $today): ?Publication
    {
        return match ($source) {
            PublicationSource::General => (new GeneralPublications(Ideal10Api::fromEnv()))->find($id),
            PublicationSource::Entity => $this->feed->entityPublication($id, $today),
        };
    }
}
