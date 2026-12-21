<?php

declare(strict_types=1);

namespace App\Storage;

use App\Storage;
use FilesystemIterator;
use Generator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Copies the tenant files of one legacy single-tenant clone (its web root,
 * with informacion/, archivos/, logs/, ... mixed in with code) into a
 * tenant's storage zones, keeping each file's relative path. The clone is
 * only read: nothing in it is moved or changed.
 *
 * Only tenant data is copied:
 * - files under a zone's prefixes (see Zone::prefixes()), except scratch
 *   folders (any temp/ but informacion/proyectos/temp/, which holds
 *   permanent contract documents);
 * - from imagenes/, only the branding the app reads per tenant (escudo,
 *   eng, firma*, logo*, photo_*, articulo_*), not the UI icons beside it;
 * - from the per-entity logos and signatures of a clone serving several
 *   entities (assets/img/logos/{escudo,eng,logoentidad}<code>.*,
 *   assets/img/firmas/<code>/) and bank statements
 *   (informacion/extractos/<code>/), only the tenant's own legacy domain
 *   code; the statements directly in informacion/extractos/ are kept;
 * - no file the deployed app ships at the same path, which a tenant copy
 *   would shadow, and no executable file type.
 *
 * A file already stored with the same contents is left alone; one stored
 * with other contents is reported as a conflict unless $overwrite. Every
 * copy is checked against the source's SHA-256.
 */
final class Importer
{
    /** The folders of a clone that can hold tenant files. */
    private const array ROOTS = [
        'informacion', 'archivos', 'files', 'anexos', 'fotos', 'assets/files', 'assets/img',
        'almacen/archivos', 'archivosfacsp', 'imagenes', 'formatos', 'plantillas', 'backups', 'logs',
    ];

    /** The imagenes/ files that are per-tenant branding. */
    private const string BRANDING = '~^imagenes/(escudo|eng|firma|logo|photo_|articulo_)~i';

    private readonly string $cloneRoot;

    /**
     * @param  string  $tenantId  the tenant ULID
     * @param  string|null  $domainCode  the tenant's legacy_domain_code
     */
    public function __construct(
        string $cloneRoot,
        private readonly string $tenantId,
        private readonly ?string $domainCode = null,
        private readonly bool $overwrite = false,
    ) {
        $this->cloneRoot = rtrim($cloneRoot, '/');
    }

    /**
     * Imports the clone, yielding one entry per file it looked at. With
     * $dryRun nothing is written, and each entry says what would happen.
     *
     * @return Generator<int, ImportEntry>
     */
    public function run(bool $dryRun = false): Generator
    {
        foreach ($this->files() as $path => $file) {
            yield $this->import($path, $file, $dryRun);
        }
    }

    /**
     * The zone $path belongs to, or why it is not imported.
     *
     * @return Zone|string a zone, or the skip reason
     */
    public function classify(string $path): Zone|string
    {
        if (str_contains("/{$path}", '/temp/') && ! str_starts_with($path, 'informacion/proyectos/temp/')) {
            return 'scratch folder';
        }

        if (str_starts_with($path, 'imagenes/') && ! preg_match(self::BRANDING, $path)) {
            return 'shared image';
        }

        if (str_starts_with($path, 'assets/img/modulo_') && ! preg_match('~^assets/img/modulo_[0-9a-f]{12}\.~', $path)) {
            return 'shipped image';
        }

        if (preg_match('~^assets/img/(?:logos/(?:escudo|eng|logoentidad)|firmas/)([^/.]*)|^informacion/extractos/([^/]+)/~', $path, $matches) && $this->domainCode !== null && ($matches[2] ?? $matches[1]) !== $this->domainCode) {
            return 'other entity';
        }

        if (is_file(Storage::repoPath($path))) {
            return 'shipped with the app';
        }

        foreach (Zone::cases() as $zone) {
            if ($zone->allows($path)) {
                return $zone;
            }
        }

        return 'not tenant data';
    }

    private function import(string $path, SplFileInfo $file, bool $dryRun): ImportEntry
    {
        $bytes = $file->isLink() ? 0 : (int) $file->getSize();

        if ($file->isLink()) {
            return new ImportEntry($path, null, ImportEntry::SKIP, 0, 'symbolic link');
        }

        $zone = $this->classify($path);
        if (is_string($zone)) {
            return new ImportEntry($path, null, ImportEntry::SKIP, $bytes, $zone);
        }

        foreach (['invalid path' => fn () => LogicalPath::normalize($path, $zone), 'executable file type' => fn () => LogicalPath::assertNotExecutable($path)] as $reason => $check) {
            try {
                $check();
            } catch (StorageException) {
                return new ImportEntry($path, $zone, ImportEntry::SKIP, $bytes, $reason);
            }
        }

        $sha256 = (string) hash_file('sha256', $file->getPathname());
        $disk = Storage::forTenant($this->tenantId, $zone);

        try {
            if ($disk->exists($path)) {
                if ($disk->size($path) === $bytes && self::streamHash($disk->readStream($path)) === $sha256) {
                    return new ImportEntry($path, $zone, ImportEntry::UNCHANGED, $bytes, null, $sha256);
                }

                if (! $this->overwrite) {
                    return new ImportEntry($path, $zone, ImportEntry::CONFLICT, $bytes, 'stored with other contents', $sha256);
                }
            }

            if (! $dryRun) {
                $disk->putLocalFile($file->getPathname(), $path);

                if (self::streamHash($disk->readStream($path)) !== $sha256) {
                    return new ImportEntry($path, $zone, ImportEntry::CONFLICT, $bytes, 'checksum mismatch after copy', $sha256);
                }
            }
        } catch (StorageException $e) {
            return new ImportEntry($path, $zone, ImportEntry::SKIP, $bytes, $e->getMessage(), $sha256);
        }

        return new ImportEntry($path, $zone, ImportEntry::COPY, $bytes, null, $sha256);
    }

    /**
     * Every file (and file symlink) under the clone's tenant folders, as
     * relative path => file, without following directory symlinks.
     *
     * @return Generator<string, SplFileInfo>
     */
    private function files(): Generator
    {
        foreach (self::ROOTS as $root) {
            $directory = "{$this->cloneRoot}/{$root}";
            if (! is_dir($directory) || is_link($directory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                /** @var SplFileInfo $file */
                $path = substr($file->getPathname(), strlen($this->cloneRoot) + 1);

                // assets/img holds the static images too; only its tenant subfolders count.
                if ($root === 'assets/img' && ! Zone::Uploads->allows($path) && ! Zone::Assets->allows($path)) {
                    continue;
                }

                if ($file->isFile() || $file->isLink()) {
                    yield $path => $file;
                }
            }
        }
    }

    /**
     * @param  resource  $stream
     */
    private static function streamHash($stream): string
    {
        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }
}
