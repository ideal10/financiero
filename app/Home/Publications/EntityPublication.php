<?php

declare(strict_types=1);

namespace App\Home\Publications;

/**
 * One of the entity's own publications as stored (`publicaciones`), with
 * its Markdown, for the management screen and to build the Publication the
 * home page shows.
 */
final readonly class EntityPublication
{
    /**
     * @param  string  $startsOn  Y-m-d
     * @param  string|null  $endsOn  Y-m-d, null for no end
     * @param  string|null  $imagePath  the cover's path in the uploads zone
     */
    public function __construct(
        public int $id,
        public string $title,
        public string $content,
        public ?string $imagePath,
        public ?string $link,
        public string $startsOn,
        public ?string $endsOn,
        public Importance $importance,
        public bool $published,
        public string $createdBy,
    ) {
    }

    /**
     * The one place that reads `publicaciones`' column names.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $optional = static fn (mixed $value): ?string => $value === null || $value === '' ? null : (string) $value;

        return new self(
            (int) $row['id'],
            (string) $row['titulo'],
            (string) ($row['contenido'] ?? ''),
            $optional($row['imagen'] ?? null),
            $optional($row['enlace'] ?? null),
            (string) $row['fecha_publicacion'],
            $optional($row['fecha_fin'] ?? null),
            Importance::fromValue((string) ($row['importancia'] ?? '')),
            ($row['estado'] ?? 'N') === 'S',
            (string) ($row['creado_por'] ?? ''),
        );
    }

    /**
     * Where it stands on $today (Y-m-d), for the management list.
     *
     * @return 'draft'|'scheduled'|'expired'|'active'
     */
    public function status(string $today): string
    {
        return match (true) {
            ! $this->published => 'draft',
            $this->startsOn > $today => 'scheduled',
            $this->endsOn !== null && $this->endsOn < $today => 'expired',
            default => 'active',
        };
    }

    /**
     * @param  callable(string): string  $imageUrl  a cover path's address
     */
    public function toPublication(MarkdownRenderer $markdown, callable $imageUrl): Publication
    {
        return new Publication(
            PublicationSource::Entity,
            $this->id,
            $this->title,
            $this->startsOn,
            $this->endsOn,
            $this->importance,
            $this->imagePath === null ? null : $imageUrl($this->imagePath),
            $markdown->render($this->content),
            $this->link,
        );
    }
}
