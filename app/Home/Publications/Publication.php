<?php

declare(strict_types=1);

namespace App\Home\Publications;

/**
 * A publication as the home page and the reader pages show it, general or
 * the entity's own. Its content is already HTML: rendered from Markdown
 * with raw HTML stripped, here (MarkdownRenderer) or by the help API.
 */
final readonly class Publication
{
    /**
     * @param  string  $date  publication day, Y-m-d
     * @param  string|null  $endsOn  last day it shows, Y-m-d, null for no end
     */
    public function __construct(
        public PublicationSource $source,
        public int $id,
        public string $title,
        public string $date,
        public ?string $endsOn,
        public Importance $importance,
        public ?string $imageUrl,
        public string $html,
        public ?string $link,
    ) {
    }

    /**
     * From one item of the help API's /api/help/publications.
     *
     * @param  array<string, mixed>  $item
     */
    public static function fromApi(array $item): self
    {
        return new self(
            PublicationSource::General,
            (int) ($item['id'] ?? 0),
            (string) ($item['title'] ?? ''),
            (string) ($item['date'] ?? ''),
            isset($item['endsOn']) ? (string) $item['endsOn'] : null,
            Importance::fromValue((string) ($item['importance'] ?? '')),
            isset($item['imageUrl']) && $item['imageUrl'] !== '' ? (string) $item['imageUrl'] : null,
            (string) ($item['html'] ?? ''),
            isset($item['link']) && $item['link'] !== '' ? (string) $item['link'] : null,
        );
    }

    /** Identifies it among both sources, e.g. general:12 or entidad:3. */
    public function key(): string
    {
        return $this->source->value.':'.$this->id;
    }

    /** Its reader page, under financiero's base address. */
    public function url(string $appUrl): string
    {
        return rtrim($appUrl, '/').'/principal/publicaciones/'.$this->source->value.'/'.$this->id;
    }

    /**
     * For the session cache of the general publications.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'date' => $this->date,
            'endsOn' => $this->endsOn,
            'importance' => $this->importance->value,
            'imageUrl' => $this->imageUrl,
            'html' => $this->html,
            'link' => $this->link,
        ];
    }
}
