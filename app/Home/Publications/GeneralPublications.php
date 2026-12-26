<?php

declare(strict_types=1);

namespace App\Home\Publications;

use AMS\Content;
use AMS\ContentUnavailable;

/**
 * The general publications every entity sees on its home page, written by
 * Ideal 10 in AMS's Admin (Financiero › Publicaciones) and read through the
 * AMS bridge. Only the active ones are served.
 */
final readonly class GeneralPublications
{
    public function __construct(private Content $content = new Content())
    {
    }

    /**
     * Active today, newest first.
     *
     * @return list<Publication>
     *
     * @throws ContentUnavailable
     */
    public function all(): array
    {
        $items = $this->content->get('publications')['data'] ?? [];

        return array_map(
            static fn (array $item): Publication => Publication::fromApi($item),
            array_values(array_filter(is_array($items) ? $items : [], 'is_array'))
        );
    }

    /**
     * An active one, or null when there is none with that id.
     *
     * @throws ContentUnavailable
     */
    public function find(int $id): ?Publication
    {
        $item = $this->content->get('publications/' . $id, allowNotFound: true)['data'] ?? null;

        return is_array($item) ? Publication::fromApi($item) : null;
    }
}
