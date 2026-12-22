<?php

declare(strict_types=1);

namespace Modules\Mipg\AtencionCiudadano;

use App\Storage\Disk;
use App\Storage\LogicalPath;
use App\Storage\StorageException;
use Closure;
use ZipArchive;

/**
 * The files of the filings (RA) or of the internal tasks (TR) in the
 * tenant's uploads, where the legacy pages kept them: the attachments under
 * <kind>/<number>/, a ZIP of them at <kind>/<number>.zip and the
 * responsibles' answers under responsables/<kind>/<responsible id>/.
 *
 * Fixed, with a test: a second file with the same name gets a suffix
 * instead of replacing the first.
 */
final readonly class ArchivosRadicacion
{
    private const string ROOT = 'informacion/documentosradicados/'; // @storage-path

    /** The longest name `nomarchivo` takes. */
    private const int NAME_LENGTH = 100;

    /**
     * @param  string  $kind  RadicacionRepository::FILING or TASK
     */
    public function __construct(private Disk $disk, private string $kind = RadicacionRepository::FILING)
    {
    }

    /**
     * $_FILES['archivos'] (one input that takes many) as one entry per file.
     *
     * @param  mixed  $input
     * @return list<array{name: string, tmp_name: string, error: int, size: int}>
     */
    public static function fromUpload(mixed $input): array
    {
        if (! is_array($input) || ! is_array($input['name'] ?? null)) {
            return [];
        }
        $files = [];
        foreach ($input['name'] as $index => $name) {
            $error = (int) ($input['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_NO_FILE) {
                $files[] = ['name' => (string) $name, 'tmp_name' => (string) ($input['tmp_name'][$index] ?? ''), 'error' => $error, 'size' => (int) ($input['size'][$index] ?? 0)];
            }
        }

        return $files;
    }

    /**
     * Stores $files as attachments of the filing, all or none.
     *
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $files
     * @return list<string> the names stored
     *
     * @throws InvalidRadicacion
     */
    public function store(int $number, array $files): array
    {
        return $this->storeIn($this->directory($number), $files);
    }

    /**
     * Stores the files a responsible sends with what they answer, all or
     * none.
     *
     * @param  int  $responsible  `planacresponsables.codigo`
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $files
     * @return list<string> the names stored
     *
     * @throws InvalidRadicacion
     */
    public function storeAnswer(int $responsible, array $files): array
    {
        return $this->storeIn($this->answerDirectory($responsible), $files);
    }

    /**
     * @param  list<string>  $names  files store() returned in a save that failed
     */
    public function discard(int $number, array $names): void
    {
        $this->discardIn($this->directory($number), $names);
    }

    /**
     * @param  list<string>  $names  files storeAnswer() returned in a save that failed
     */
    public function discardAnswer(int $responsible, array $names): void
    {
        $this->discardIn($this->answerDirectory($responsible), $names);
    }

    /**
     * Rewrites the ZIP with the filing's current attachments; a file that is
     * not in the disk is left out, and without any there is no ZIP. It is
     * made from what is already saved, so failing does not undo the save.
     *
     * @param  list<string>  $names
     */
    public function pack(int $number, array $names): void
    {
        $target = self::ROOT.$this->kind.'/'.$number.'.zip';
        $local = (string) tempnam(sys_get_temp_dir(), 'radicacion');
        $zip = new ZipArchive();
        $zip->open($local, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($names as $name) {
            $path = $this->directory($number).basename($name);
            $this->quietly(fn () => $zip->addFromString($path, $this->disk->get($path)));
        }
        $packed = $zip->count();
        $zip->close();
        $this->quietly(function () use ($packed, $local, $target): void {
            if ($packed > 0) {
                $this->disk->putLocalFile($local, $target);
            } elseif ($this->disk->exists($target)) {
                $this->disk->delete($target);
            }
        });
        if (is_file($local)) {
            unlink($local);
        }
    }

    /** The download URL of an attachment, null when the file is not in the disk. */
    public function attachmentUrl(int $number, string $name): ?string
    {
        return $this->url($this->directory($number).basename($name));
    }

    /** The download URL of a file a responsible answered with. */
    public function answerUrl(int $responsible, string $name): ?string
    {
        return $this->url($this->answerDirectory($responsible).basename($name));
    }

    /** What an attachment has inside, null when the file is not in the disk. */
    public function attachment(int $number, string $name): ?string
    {
        return $this->contents($this->directory($number).basename($name));
    }

    /** What a file a responsible answered with has inside. */
    public function answer(int $responsible, string $name): ?string
    {
        return $this->contents($this->answerDirectory($responsible).basename($name));
    }

    private function contents(string $path): ?string
    {
        try {
            return $this->disk->get($path);
        } catch (StorageException) {
            return null;
        }
    }

    private function directory(int $number): string
    {
        return self::ROOT.$this->kind.'/'.$number.'/';
    }

    private function answerDirectory(int $responsible): string
    {
        return self::ROOT.'responsables/'.$this->kind.'/'.$responsible.'/';
    }

    /**
     * @param  list<array{name: string, tmp_name: string, error: int, size: int}>  $files
     * @return list<string>
     */
    private function storeIn(string $directory, array $files): array
    {
        $stored = [];
        foreach ($files as $file) {
            try {
                $name = $this->freeName($directory, $file['name']);
                $this->disk->storeUpload($file, $directory, $name);
                $stored[] = $name;
            } catch (StorageException) {
                $this->discardIn($directory, $stored);

                throw new InvalidRadicacion("No se pudo cargar el archivo \"{$file['name']}\", intente de nuevo.");
            }
        }

        return $stored;
    }

    /**
     * @param  list<string>  $names
     */
    private function discardIn(string $directory, array $names): void
    {
        foreach ($names as $name) {
            $this->quietly(fn () => $this->disk->delete($directory.$name));
        }
    }

    private function url(string $path): ?string
    {
        try {
            return $this->disk->urlIfExists($path, download: true);
        } catch (StorageException) {
            return null;
        }
    }

    private function freeName(string $directory, string $clientName): string
    {
        $name = LogicalPath::safeFileName($clientName);
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $extension = $extension === '' ? '' : '.'.mb_substr($extension, 0, 10);
        $stem = pathinfo($name, PATHINFO_FILENAME);
        for ($copy = 1; ; $copy++) {
            $suffix = ($copy === 1 ? '' : "-{$copy}").$extension;
            $candidate = mb_substr($stem, 0, self::NAME_LENGTH - mb_strlen($suffix)).$suffix;
            if (! $this->disk->exists($directory.$candidate)) {
                return $candidate;
            }
        }
    }

    private function quietly(Closure $operation): void
    {
        try {
            $operation();
        } catch (StorageException) {
            // The disk already logged it.
        }
    }
}
