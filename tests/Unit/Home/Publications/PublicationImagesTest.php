<?php

declare(strict_types=1);

namespace Tests\Unit\Home\Publications;

use App\Home\Publications\InvalidPublication;
use App\Home\Publications\PublicationImages;
use App\Storage;
use PHPUnit\Framework\TestCase;

final class PublicationImagesTest extends TestCase
{
    private PublicationImages $images;

    protected function setUp(): void
    {
        Storage::fake();
        $this->images = new PublicationImages(Storage::uploads());
    }

    /** @return array{name: string, tmp_name: string, error: int, size: int} */
    private static function upload(string $name, string $contents): array
    {
        $tmp = (string) tempnam(sys_get_temp_dir(), 'pub');
        file_put_contents($tmp, $contents);

        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($contents)];
    }

    private static function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    }

    public function test_a_cover_is_stored_under_a_generated_name(): void
    {
        $path = $this->images->storeCover(self::upload('Foto Jornada.PNG', self::png()));

        $this->assertMatchesRegularExpression('#^informacion/publicaciones/portadas/[0-9a-z]{26}\.png$#', $path);
        $this->assertTrue(Storage::uploads()->exists($path));

        $this->images->delete($path);
        $this->assertFalse(Storage::uploads()->exists($path));
        $this->images->delete($path);
    }

    public function test_only_jpg_png_or_webp_images_up_to_two_megabytes_are_taken(): void
    {
        $errors = static function (callable $store): array {
            try {
                $store();
            } catch (InvalidPublication $e) {
                return $e->errors;
            }

            return [];
        };

        $this->assertSame(['image' => 'La imagen debe ser JPG, PNG o WEBP.'], $errors(fn () => $this->images->storeCover(self::upload('acta.pdf', '%PDF-1.4'))));
        $this->assertSame(['image' => 'La imagen debe ser JPG, PNG o WEBP.'], $errors(fn () => $this->images->storeCover(self::upload('falsa.png', '<?php echo 1;'))));
        $this->assertSame(['image' => 'La imagen no puede pesar más de 2 MB.'], $errors(fn () => $this->images->storeCover([...self::upload('grande.png', self::png()), 'size' => 3 * 1024 * 1024])));
        $this->assertSame(['image' => 'No se pudo subir la imagen. Intente de nuevo.'], $errors(fn () => $this->images->storeCover(['name' => 'x.png', 'error' => UPLOAD_ERR_INI_SIZE])));
    }

    public function test_editor_images_are_found_in_the_markdown_by_their_address(): void
    {
        $stored = $this->images->storeContentImage(self::upload('paso_1-tesoreria.png', self::png()));

        $this->assertSame('paso 1 tesoreria', $stored['alt']);
        $this->assertStringContainsString('p=informacion%2Fpublicaciones%2Fcontenido%2F', $stored['url']);

        $markdown = "Hola\n\n![paso]({$stored['url']})\n\n![otra](/assets/img/logo.png) ![dup]({$stored['url']})";
        $paths = $this->images->contentImages($markdown);

        $this->assertCount(1, $paths);
        $this->assertStringStartsWith('informacion/publicaciones/contenido/', $paths[0]);
        $this->assertTrue(Storage::uploads()->exists($paths[0]));
        $this->assertStringContainsString(PublicationImages::contentImageNeedle($paths[0]), $markdown);
    }
}
