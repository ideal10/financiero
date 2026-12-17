<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\EntityPublicationManager;
use App\Home\Publications\EntityPublicationRepository;
use App\Home\Publications\InvalidPublication;
use App\Home\Publications\PublicationImages;
use App\Home\Publications\PublicationNotFound;
use App\Storage;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class EntityPublicationManagerTest extends TestCase
{
    use ThrowawayDatabase;

    private EntityPublicationRepository $repository;

    private PublicationImages $images;

    private EntityPublicationManager $manager;

    protected function setUp(): void
    {
        Storage::fake();
        $con = $this->throwawayDatabase();
        $con->set_charset('utf8');
        $migration = (string) file_get_contents(dirname(__DIR__, 4).'/Database/Migraciones/2026_12_14_000075_create_publicaciones.php');
        preg_match('/"(CREATE TABLE.+?)",/s', $migration, $match);
        $con->query($match[1]);
        $this->repository = new EntityPublicationRepository($this->throwawayConnection());
        $this->images = new PublicationImages(Storage::uploads());
        $this->manager = new EntityPublicationManager($this->repository, $this->images);
    }

    /** @return array<string, string> */
    private static function form(array $overrides = []): array
    {
        return ['title' => 'Aviso', 'content' => 'Texto', 'link' => '', 'startsOn' => '2026-12-15', 'endsOn' => '', 'importance' => 'normal', 'published' => '1', ...$overrides];
    }

    /** @return array{name: string, tmp_name: string, error: int, size: int} */
    private static function png(string $name = 'foto.png'): array
    {
        $tmp = (string) tempnam(sys_get_temp_dir(), 'pub');
        file_put_contents($tmp, (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($tmp)];
    }

    public function test_the_cover_is_stored_kept_replaced_and_removed(): void
    {
        $id = $this->manager->save(0, self::form(), self::png(), '1121');
        $first = (string) $this->repository->find($id)->imagePath;
        $this->assertTrue(Storage::uploads()->exists($first));
        $this->assertSame('1121', $this->repository->find($id)->createdBy);

        $this->manager->save($id, self::form(['title' => 'Otro']), ['error' => UPLOAD_ERR_NO_FILE], '9');
        $this->assertSame($first, $this->repository->find($id)->imagePath);
        $this->assertSame('1121', $this->repository->find($id)->createdBy);

        $this->manager->save($id, self::form(), self::png('nueva.png'), '9');
        $second = (string) $this->repository->find($id)->imagePath;
        $this->assertNotSame($first, $second);
        $this->assertFalse(Storage::uploads()->exists($first));

        $this->manager->save($id, self::form(['removeImage' => '1']), null, '9');
        $this->assertNull($this->repository->find($id)->imagePath);
        $this->assertFalse(Storage::uploads()->exists($second));
    }

    public function test_editor_images_dropped_from_the_content_are_deleted_unless_shown_elsewhere(): void
    {
        $shared = $this->images->storeContentImage(self::png('compartida.png'));
        $own = $this->images->storeContentImage(self::png('propia.png'));
        $content = "![a]({$shared['url']}) ![b]({$own['url']})";
        $id = $this->manager->save(0, self::form(['content' => $content]), null, '1');
        $this->manager->save(0, self::form(['content' => "![a]({$shared['url']})"]), null, '1');
        [$sharedPath, $ownPath] = $this->images->contentImages($content);

        $this->manager->save($id, self::form(['content' => 'Sin imágenes']), null, '1');

        $this->assertTrue(Storage::uploads()->exists($sharedPath));
        $this->assertFalse(Storage::uploads()->exists($ownPath));
    }

    public function test_deleting_takes_its_cover_and_images_with_it(): void
    {
        $image = $this->images->storeContentImage(self::png());
        $id = $this->manager->save(0, self::form(['content' => "![x]({$image['url']})"]), self::png(), '1');
        $cover = (string) $this->repository->find($id)->imagePath;
        [$imagePath] = $this->images->contentImages("![x]({$image['url']})");

        $this->manager->delete($id);

        $this->assertNull($this->repository->find($id));
        $this->assertFalse(Storage::uploads()->exists($cover));
        $this->assertFalse(Storage::uploads()->exists($imagePath));
        $this->expectException(PublicationNotFound::class);
        $this->manager->delete($id);
    }

    public function test_an_invalid_form_saves_nothing(): void
    {
        try {
            $this->manager->save(0, self::form(['title' => '']), self::png(), '1');
            $this->fail('Expected InvalidPublication');
        } catch (InvalidPublication $e) {
            $this->assertSame(['title' => 'Escriba el título.'], $e->errors);
        }

        $this->assertSame([], $this->repository->all());
        $this->assertSame([], Storage::uploads()->files(PublicationImages::COVER_DIRECTORY));
        $this->expectException(PublicationNotFound::class);
        $this->manager->save(99, self::form(), null, '1');
    }
}
