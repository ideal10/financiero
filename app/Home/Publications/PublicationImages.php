<?php

declare(strict_types=1);

namespace App\Home\Publications;

use App\Storage\Disk;
use App\Storage\StorageException;
use Symfony\Component\Uid\Ulid;

/**
 * The entity publications' images in the uploads zone: covers under
 * informacion/publicaciones/portadas/ and the images inserted with the
 * editor under informacion/publicaciones/contenido/, both with generated
 * names. Editor images are
 * referenced from the Markdown by their file.php address (Disk::url()).
 */
final readonly class PublicationImages
{
    public const string COVER_DIRECTORY = 'informacion/publicaciones/portadas';

    public const string CONTENT_DIRECTORY = 'informacion/publicaciones/contenido';

    public const int MAX_BYTES = 2 * 1024 * 1024;

    private const array EXTENSIONS = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'png' => 'png', 'webp' => 'webp'];

    public function __construct(private Disk $disk)
    {
    }

    /**
     * Stores an uploaded cover.
     *
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file  one `$_FILES` entry
     * @return string its path, to save with the publication
     *
     * @throws InvalidPublication when it isn't a JPG, PNG or WEBP image of up to 2 MB
     */
    public function storeCover(array $file, string $field = 'image'): string
    {
        return $this->store($file, self::COVER_DIRECTORY, $field);
    }

    /**
     * Stores an image inserted with the editor.
     *
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file
     * @return array{url: string, alt: string} its address and an alt text from the file name
     *
     * @throws InvalidPublication
     */
    public function storeContentImage(array $file): array
    {
        $path = $this->store($file, self::CONTENT_DIRECTORY, 'image');
        $alt = trim((string) preg_replace('/[_\-]+/', ' ', pathinfo((string) ($file['name'] ?? ''), PATHINFO_FILENAME)));

        return ['url' => $this->disk->url($path), 'alt' => $alt];
    }

    public function url(string $path): string
    {
        return $this->disk->url($path);
    }

    /**
     * The editor images (their paths) a Markdown text shows.
     *
     * @return list<string>
     */
    public function contentImages(string $markdown): array
    {
        $prefix = preg_quote(rawurlencode(self::CONTENT_DIRECTORY.'/'), '#');
        preg_match_all('#[?&]p=('.$prefix.'[A-Za-z0-9._-]+)#', $markdown, $matches);

        return array_values(array_unique(array_map('rawurldecode', $matches[1])));
    }

    /** The text an editor image's address carries, to find who else uses it. */
    public static function contentImageNeedle(string $path): string
    {
        return 'p='.rawurlencode($path);
    }

    /** Deletes a stored image; a missing one is ignored. */
    public function delete(string $path): void
    {
        try {
            if ($this->disk->exists($path)) {
                $this->disk->delete($path);
            }
        } catch (StorageException) {
            // Already logged by the disk; a leftover file is harmless.
        }
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file
     *
     * @throws InvalidPublication
     */
    private function store(array $file, string $directory, string $field): string
    {
        $extension = self::EXTENSIONS[strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION))] ?? null;
        $mime = is_file((string) ($file['tmp_name'] ?? '')) ? (string) mime_content_type((string) $file['tmp_name']) : '';

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidPublication([$field => 'No se pudo subir la imagen. Intente de nuevo.']);
        }
        if ($extension === null || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidPublication([$field => 'La imagen debe ser JPG, PNG o WEBP.']);
        }
        if ((int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            throw new InvalidPublication([$field => 'La imagen no puede pesar más de 2 MB.']);
        }

        return $this->disk->storeUpload($file, $directory, strtolower((string) new Ulid()).'.'.$extension);
    }
}
