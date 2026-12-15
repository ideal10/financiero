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

    /**
     * The start of its content as plain text, for the cards that list it:
     * tags dropped, entities decoded, whitespace collapsed, cut on a word
     * with an ellipsis when longer than $length characters.
     */
    public function excerpt(int $length = 160): string
    {
        $blocks = (string) preg_replace('~<(?:br|/p|/li|/h[1-6]|/blockquote)\b[^>]*>~i', ' ', $this->html);
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($blocks), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        $cut = mb_substr($text, 0, $length);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space === false ? $cut : mb_substr($cut, 0, $space), " ,.;:").'…';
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
