<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Ideal10\Ideal10Api;
use App\Ideal10\Ideal10ApiUnavailable;

/**
 * The general publications every entity sees on its home page, written by
 * Ideal 10 in ideal-10.com's panel (Financiero › Publicaciones) and read
 * from that site's API. Only the active ones are served.
 */
final readonly class GeneralPublications
{
    public function __construct(private Ideal10Api $api)
    {
    }

    /**
     * Active today, newest first.
     *
     * @return list<Publication>
     *
     * @throws Ideal10ApiUnavailable
     */
    public function all(): array
    {
        $items = $this->api->get('publications')['data'] ?? [];

        return array_map(
            static fn (array $item): Publication => Publication::fromApi($item),
            array_values(array_filter(is_array($items) ? $items : [], 'is_array'))
        );
    }

    /**
     * An active one, or null when there is none with that id.
     *
     * @throws Ideal10ApiUnavailable
     */
    public function find(int $id): ?Publication
    {
        $item = $this->api->get('publications/' . $id, allowNotFound: true)['data'] ?? null;

        return is_array($item) ? Publication::fromApi($item) : null;
    }
}
