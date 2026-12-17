<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\EntityPublicationRepository;
use App\Home\Publications\Importance;
use App\Home\Publications\MarkdownRenderer;
use App\Home\Publications\Publication;
use App\Home\Publications\PublicationDraft;
use App\Home\Publications\PublicationFeed;
use App\Home\Publications\PublicationImages;
use App\Home\Publications\PublicationSource;
use App\Storage;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class PublicationFeedTest extends TestCase
{
    use ThrowawayDatabase;

    private static function general(int $id, string $date, Importance $importance = Importance::Normal): Publication
    {
        return new Publication(PublicationSource::General, $id, 'General '.$id, $date, null, $importance, null, '<p>g</p>', null);
    }

    public function test_general_and_entity_publications_are_merged_newest_first(): void
    {
        Storage::fake();
        $con = $this->throwawayDatabase();
        $con->set_charset('utf8');
        $migration = (string) file_get_contents(dirname(__DIR__, 4).'/Database/Migraciones/2026_12_14_000075_create_publicaciones.php');
        preg_match('/"(CREATE TABLE.+?)",/s', $migration, $match);
        $con->query($match[1]);
        $repository = new EntityPublicationRepository($this->throwawayConnection());
        $form = ['content' => '**Hola**', 'link' => '', 'endsOn' => '', 'importance' => 'urgent', 'published' => '1'];
        $entityId = $repository->create(PublicationDraft::fromForm(['title' => 'Propia', 'startsOn' => '2026-12-10', ...$form]), 'informacion/publicaciones/portadas/p.jpg', '1');
        $hidden = $repository->create(PublicationDraft::fromForm(['title' => 'Oculta', 'startsOn' => '2026-12-10', ...$form, 'published' => '0']), null, '1');
        $feed = new PublicationFeed($repository, new MarkdownRenderer(), new PublicationImages(Storage::uploads()));

        $publications = $feed->active([self::general(3, '2026-12-12'), self::general(1, '2026-12-10')], '2026-12-15');

        $this->assertSame(['general:3', 'general:1', 'entidad:'.$entityId], array_map(fn (Publication $p) => $p->source->value.':'.$p->id, $publications));
        $entity = $publications[2];
        $this->assertSame('<p><strong>Hola</strong></p>', $entity->html);
        $this->assertSame(Importance::Urgent, $entity->importance);
        $this->assertStringContainsString('p=informacion%2Fpublicaciones%2Fportadas%2Fp.jpg', (string) $entity->imageUrl);
        $this->assertSame('https://financiero.test/principal/publicaciones/entidad/'.$entityId, $entity->url('https://financiero.test/'));

        $this->assertSame('Propia', $feed->entityPublication($entityId, '2026-12-15')?->title);
        $this->assertNull($feed->entityPublication($hidden, '2026-12-15'));
        $this->assertNull($feed->entityPublication($entityId, '2026-12-09'));
    }

    public function test_entity_publications_that_cannot_be_read_leave_the_general_ones(): void
    {
        Storage::fake();
        $this->throwawayDatabase();
        $feed = new PublicationFeed(new EntityPublicationRepository($this->throwawayConnection()), new MarkdownRenderer(), new PublicationImages(Storage::uploads()));

        $this->assertSame([1], array_map(fn (Publication $p) => $p->id, $feed->active([self::general(1, '2026-12-10')], '2026-12-15')));
    }

    public function test_urgent_ones_are_announced_once_per_session(): void
    {
        $session = [];
        $urgent = self::general(1, '2026-12-10', Importance::Urgent);
        $important = self::general(2, '2026-12-10', Importance::Important);

        $this->assertSame([$urgent], PublicationFeed::toAnnounce([$urgent, $important], $session));
        $this->assertSame([], PublicationFeed::toAnnounce([$urgent, $important], $session));

        $newer = self::general(5, '2026-12-14', Importance::Urgent);
        $this->assertSame([$newer], PublicationFeed::toAnnounce([$newer, $urgent], $session));
    }

    public function test_urgent_ones_the_user_acknowledged_are_not_announced_again(): void
    {
        $session = [];
        $acknowledged = self::general(1, '2026-12-10', Importance::Urgent);
        $pending = self::general(2, '2026-12-11', Importance::Urgent);

        $this->assertSame([$pending], PublicationFeed::toAnnounce([$pending, $acknowledged], $session, ['general:1', 'entidad:2']));
    }

    public function test_a_publication_key_names_its_source_and_id(): void
    {
        $this->assertSame('general:7', self::general(7, '2026-12-10')->key());
    }
}
