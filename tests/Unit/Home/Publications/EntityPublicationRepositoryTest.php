<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\EntityPublicationRepository;
use App\Home\Publications\Importance;
use App\Home\Publications\PublicationDraft;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class EntityPublicationRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private static function draft(array $overrides = []): PublicationDraft
    {
        return PublicationDraft::fromForm([
            'title' => 'Jornada de vacunación',
            'content' => 'Asista el **lunes** — habrá café.',
            'link' => '',
            'startsOn' => '2026-12-15',
            'endsOn' => '',
            'importance' => 'normal',
            'published' => '1',
            ...$overrides,
        ]);
    }

    public function test_it_creates_reads_updates_and_deletes_a_publication(): void
    {
        $this->databaseWithPublications();
        $repository = new EntityPublicationRepository($this->throwawayConnection());

        $id = $repository->create(self::draft(), 'informacion/publicaciones/portadas/a.jpg', '1121');
        $stored = $repository->find($id);

        $this->assertSame('Jornada de vacunación', $stored->title);
        $this->assertSame('Asista el **lunes** — habrá café.', $stored->content);
        $this->assertSame('informacion/publicaciones/portadas/a.jpg', $stored->imagePath);
        $this->assertNull($stored->endsOn);
        $this->assertSame(Importance::Normal, $stored->importance);
        $this->assertTrue($stored->published);
        $this->assertSame('1121', $stored->createdBy);

        $repository->update($id, self::draft(['title' => 'Cambiada', 'endsOn' => '2026-12-20', 'importance' => 'urgent', 'published' => '0', 'link' => 'https://x.co']), null);
        $updated = $repository->find($id);
        $this->assertSame('Cambiada', $updated->title);
        $this->assertSame('2026-12-20', $updated->endsOn);
        $this->assertSame(Importance::Urgent, $updated->importance);
        $this->assertFalse($updated->published);
        $this->assertNull($updated->imagePath);
        $this->assertSame('https://x.co', $updated->link);

        $repository->delete($id);
        $this->assertNull($repository->find($id));
    }

    public function test_only_published_ones_within_their_dates_are_active_newest_first(): void
    {
        $this->databaseWithPublications();
        $repository = new EntityPublicationRepository($this->throwawayConnection());
        $old = $repository->create(self::draft(['title' => 'Antigua', 'startsOn' => '2026-12-01']), null, '1');
        $endsToday = $repository->create(self::draft(['title' => 'Termina hoy', 'startsOn' => '2026-12-10', 'endsOn' => '2026-12-15']), null, '1');
        $repository->create(self::draft(['title' => 'Vencida', 'startsOn' => '2026-12-01', 'endsOn' => '2026-12-14']), null, '1');
        $repository->create(self::draft(['title' => 'Mañana', 'startsOn' => '2026-12-16']), null, '1');
        $repository->create(self::draft(['title' => 'Borrador', 'published' => '0']), null, '1');

        $this->assertSame(['Termina hoy', 'Antigua'], array_map(fn ($p) => $p->title, $repository->active('2026-12-15')));
        $this->assertSame([$endsToday, $old], array_map(fn ($p) => $p->id, $repository->active('2026-12-15')));
        $this->assertCount(5, $repository->all());
        $this->assertSame('Mañana', $repository->all()[0]->title);
    }

    public function test_it_counts_who_else_shows_an_editor_image(): void
    {
        $this->databaseWithPublications();
        $repository = new EntityPublicationRepository($this->throwawayConnection());
        $image = '![x](/file.php?z=uploads&p=informacion%2Fpublicaciones%2Fcontenido%2Fa_1.png)';
        $first = $repository->create(self::draft(['content' => $image]), null, '1');
        $repository->create(self::draft(['content' => 'Sin imagen']), null, '1');

        $this->assertSame(0, $repository->countUsingImage('p=informacion%2Fpublicaciones%2Fcontenido%2Fa_1.png', $first));
        $second = $repository->create(self::draft(['content' => $image]), null, '1');
        $this->assertSame(1, $repository->countUsingImage('p=informacion%2Fpublicaciones%2Fcontenido%2Fa_1.png', $first));
        $this->assertSame(1, $repository->countUsingImage('p=informacion%2Fpublicaciones%2Fcontenido%2Fa_1.png', $second));
    }

    /** A throwaway database with `publicaciones` created by its migration. */
    private function databaseWithPublications(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->set_charset('utf8');
        $migration = (string) file_get_contents(dirname(__DIR__, 4).'/Database/Migraciones/2026_12_14_000075_create_publicaciones.php');
        preg_match('/"(CREATE TABLE.+?)",/s', $migration, $match);
        $con->query($match[1]);

        return $con;
    }
}
