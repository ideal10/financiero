<?php

declare(strict_types=1);

namespace App\Home\Publications;

use RuntimeException;

/**
 * The publications the home page and its reader pages show: the general
 * ones (ideal-10.com) together with the entity's own, newest first.
 */
final readonly class PublicationFeed
{
    public function __construct(
        private EntityPublicationRepository $entities,
        private MarkdownRenderer $markdown,
        private PublicationImages $images,
    ) {
    }

    /**
     * Both kinds active on $today (Y-m-d), newest first; on the same day
     * the general ones go first. When the entity's can't be read (its
     * table not migrated yet) only the general ones are listed.
     *
     * @param  list<Publication>  $general  the general ones, already active
     * @return list<Publication>
     */
    public function active(array $general, string $today): array
    {
        try {
            $entity = array_map(fn (EntityPublication $publication): Publication => $this->toPublication($publication), $this->entities->active($today));
        } catch (RuntimeException $e) {
            error_log('Entity publications unavailable: ' . $e->getMessage());
            $entity = [];
        }

        $all = [...$general, ...$entity];
        usort($all, static fn (Publication $a, Publication $b): int => [$b->date, $a->source === PublicationSource::General ? 0 : 1, $b->id]
            <=> [$a->date, $b->source === PublicationSource::General ? 0 : 1, $a->id]);

        return $all;
    }

    /** One of the entity's own, while active on $today; null otherwise. */
    public function entityPublication(int $id, string $today): ?Publication
    {
        $publication = $this->entities->find($id);

        return $publication !== null && $publication->status($today) === 'active' ? $this->toPublication($publication) : null;
    }

    /**
     * The urgent ones not announced yet in this session, which the home
     * page shows in a dialog when the user logs in. They are noted as
     * announced, so each shows once per session.
     *
     * @param  list<Publication>  $publications
     * @param  array<string, mixed>  $session  `$_SESSION`
     * @return list<Publication>
     */
    public static function toAnnounce(array $publications, array &$session): array
    {
        $announced = is_array($session['announcedPublications'] ?? null) ? $session['announcedPublications'] : [];
        $pending = array_values(array_filter(
            $publications,
            static fn (Publication $publication): bool => $publication->importance === Importance::Urgent
                && ! in_array(self::key($publication), $announced, true)
        ));
        $session['announcedPublications'] = [...$announced, ...array_map(self::key(...), $pending)];

        return $pending;
    }

    private static function key(Publication $publication): string
    {
        return $publication->source->value . ':' . $publication->id;
    }

    private function toPublication(EntityPublication $publication): Publication
    {
        return $publication->toPublication($this->markdown, $this->images->url(...));
    }
}
