<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ConciliacionBancaria;

use App\Storage;
use App\Storage\Disk;
use App\Storage\DomainCode;
use App\Storage\LogicalPath;
use App\Storage\StorageException;

/**
 * The bank statements (extractos) uploaded on the reconciliation screen, in
 * the tenant's uploads zone. cont_extractos_conciliacion keeps only the file
 * name; the file lives where the legacy screen put it, so the files imported
 * from a clone are found as they were: informacion/extractos/<code>/ when the
 * entity has a legacy domain code, else informacion/extractos/.
 */
final class ExtractoStorage
{
    private const string FOLDER = 'informacion/extractos/'; // @storage-path

    public function __construct(
        private readonly Disk $disk,
        private readonly ?string $domainCode,
    ) {
    }

    /** The statements of the current tenant and entity. */
    public static function current(): self
    {
        return new self(Storage::uploads(), DomainCode::current());
    }

    /**
     * Stores an uploaded statement under its own name and returns the name
     * stored. Unlike the legacy screen, which overwrote a file with the same
     * name (so an older row of another account or period opened the new
     * file), a taken name gets a -2, -3... suffix.
     *
     * @param  array{name?: string, tmp_name?: string, error?: int}  $file  an entry of $_FILES
     *
     * @throws StorageException when the file cannot be stored
     */
    public function store(array $file): string
    {
        $name = LogicalPath::safeFileName((string) ($file['name'] ?? ''));
        $folder = $this->folder();
        $stem = pathinfo($name, PATHINFO_FILENAME);
        $suffix = pathinfo($name, PATHINFO_EXTENSION) === '' ? '' : '.'.pathinfo($name, PATHINFO_EXTENSION);

        $candidate = $name;
        for ($copy = 2; $this->disk->exists($folder.$candidate); $copy++) {
            $candidate = "{$stem}-{$copy}{$suffix}";
        }

        return basename($this->disk->storeUpload($file, $folder, $candidate));
    }

    /**
     * The link to the stored statement $file, null when it is not stored.
     * The domain code's folder comes first, then the plain one, where a
     * clone without a domain code at upload time left it.
     */
    public function url(string $file): ?string
    {
        $file = basename($file);
        if ($file === '') {
            return null;
        }

        $folders = $this->domainCode === null ? [self::FOLDER] : [$this->folder(), self::FOLDER];
        foreach ($folders as $folder) {
            $url = $this->disk->urlIfExists($folder.$file);
            if ($url !== null) {
                return $url;
            }
        }

        return null;
    }

    /** Where new statements are stored. */
    private function folder(): string
    {
        return $this->domainCode === null ? self::FOLDER : self::FOLDER.$this->domainCode.'/';
    }
}
