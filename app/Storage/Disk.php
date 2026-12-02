<?php

declare(strict_types=1);

namespace App\Storage;

use App\Storage;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\StorageAttributes;

/**
 * One zone of one tenant's storage (or of the legacy single-tenant app
 * root). Every method takes a logical path in the legacy tree, normalizes
 * it into the zone (see LogicalPath) and runs the operation on the
 * Flysystem adapter behind it, so the same calls work on local disk now and
 * on an S3-compatible bucket later. Nothing hands out a filesystem path
 * except localPath(), the bridge for libraries that need a file name.
 *
 * Every failure throws StorageException and logs one line naming the
 * owner (tenant ULID or "legacy"), zone, operation and path. Wrap a call in
 * Storage::attempt() where legacy code expects false instead.
 */
final class Disk
{
    /**
     * @param  string  $owner  the tenant ULID, or "legacy" for the app root
     * @param  string|null  $localRoot  the zone's directory when the adapter is local
     */
    public function __construct(
        private readonly FilesystemOperator $filesystem,
        public readonly Zone $zone,
        public readonly string $owner,
        private readonly ?string $localRoot,
    ) {
    }

    public function get(string $path): string
    {
        return $this->run('read', $path, fn (string $path): string => $this->filesystem->read($path));
    }

    /**
     * @return resource
     */
    public function readStream(string $path)
    {
        return $this->run('readStream', $path, fn (string $path) => $this->filesystem->readStream($path));
    }

    /**
     * @return string the normalized logical path written
     */
    public function put(string $path, string $contents): string
    {
        return $this->run('write', $path, function (string $path) use ($contents): string {
            LogicalPath::assertNotExecutable($path);
            $this->filesystem->write($path, $contents);

            return $path;
        });
    }

    /**
     * @param  resource  $stream
     * @return string the normalized logical path written
     */
    public function writeStream(string $path, $stream): string
    {
        return $this->run('writeStream', $path, function (string $path) use ($stream): string {
            LogicalPath::assertNotExecutable($path);
            $this->filesystem->writeStream($path, $stream);

            return $path;
        });
    }

    /**
     * Appends $contents to $path, creating it: for logs. A locked native
     * append on local disk; a read and rewrite on a remote adapter.
     *
     * @return string the normalized logical path written
     */
    public function append(string $path, string $contents): string
    {
        return $this->run('append', $path, function (string $path) use ($contents): string {
            LogicalPath::assertNotExecutable($path);
            if ($this->localRoot === null) {
                $existing = $this->filesystem->fileExists($path) ? $this->filesystem->read($path) : '';
                $this->filesystem->write($path, $existing.$contents);

                return $path;
            }

            $this->filesystem->createDirectory(dirname($path));
            if (file_put_contents($this->localRoot.'/'.$path, $contents, FILE_APPEND | LOCK_EX) === false) {
                throw StorageException::operationFailed($this->zone, 'append', $path);
            }

            return $path;
        });
    }

    /**
     * Copies a file built on local disk (a spreadsheet saved by
     * PhpSpreadsheet, a ZIP, an fopen() export) into the zone. $localFile is
     * left in place for the caller to remove.
     *
     * @return string the normalized logical path written
     */
    public function putLocalFile(string $localFile, string $path): string
    {
        return $this->run('putLocalFile', $path, function (string $path) use ($localFile): string {
            LogicalPath::assertNotExecutable($path);
            $stream = @fopen($localFile, 'rb');
            if ($stream === false) {
                throw StorageException::invalidPath($localFile, 'local file not readable');
            }

            try {
                $this->filesystem->writeStream($path, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            return $path;
        });
    }

    /**
     * Stores an uploaded file from $_FILES under $directory, as $name or as
     * the cleaned client file name. Refuses upload errors, files that did
     * not come from this request's upload, executable file types, and
     * replacing an existing file unless $overwrite.
     *
     * @param  array{name?: string, tmp_name?: string, error?: int, size?: int}  $file  one $_FILES entry
     * @return string the logical path stored, to save in the DB
     */
    public function storeUpload(array $file, string $directory, ?string $name = null, bool $overwrite = false): string
    {
        $target = rtrim($directory, '/').'/'.($name ?? '');

        return $this->run('storeUpload', $target, function () use ($file, $directory, $name, $overwrite): string {
            $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
            if ($error !== UPLOAD_ERR_OK) {
                throw StorageException::invalidPath((string) ($file['name'] ?? ''), self::uploadErrorMessage($error));
            }

            $tmp = (string) ($file['tmp_name'] ?? '');
            if (! Storage::isUploadedFile($tmp)) {
                throw StorageException::invalidPath($tmp, 'not an uploaded file');
            }

            if ($name === null) {
                $name = LogicalPath::safeFileName((string) ($file['name'] ?? ''));
            } elseif (str_contains($name, '/') || str_contains($name, '\\')) {
                throw StorageException::invalidPath($name, 'file name with a directory');
            } else {
                LogicalPath::assertNotExecutable($name);
            }

            $path = LogicalPath::normalize(rtrim($directory, '/').'/'.$name, $this->zone);
            if (! $overwrite && $this->filesystem->fileExists($path)) {
                throw StorageException::invalidPath($path, 'a file with this name already exists');
            }

            $stream = fopen($tmp, 'rb');
            try {
                $this->filesystem->writeStream($path, $stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            return $path;
        });
    }

    public function exists(string $path): bool
    {
        return $this->run('exists', $path, fn (string $path): bool => $this->filesystem->fileExists($path));
    }

    public function directoryExists(string $path): bool
    {
        return $this->run('directoryExists', $path, fn (string $path): bool => $this->filesystem->directoryExists($path));
    }

    /**
     * Deletes a file; a missing file is not an error, as with legacy
     * `if (file_exists($f)) unlink($f)`.
     */
    public function delete(string $path): void
    {
        $this->run('delete', $path, fn (string $path) => $this->filesystem->delete($path));
    }

    public function copy(string $from, string $to): void
    {
        $this->run('copy', $from, fn (string $from) => $this->filesystem->copy($from, self::writableTarget($to, $this->zone)));
    }

    public function move(string $from, string $to): void
    {
        $this->run('move', $from, fn (string $from) => $this->filesystem->move($from, self::writableTarget($to, $this->zone)));
    }

    public function size(string $path): int
    {
        return $this->run('size', $path, fn (string $path): int => $this->filesystem->fileSize($path));
    }

    public function mimeType(string $path): string
    {
        return $this->run('mimeType', $path, fn (string $path): string => $this->filesystem->mimeType($path));
    }

    public function lastModified(string $path): int
    {
        return $this->run('lastModified', $path, fn (string $path): int => $this->filesystem->lastModified($path));
    }

    /**
     * Creates $path and its parents. Only meaningful on local disk: on a
     * bucket, directories are key prefixes and exist once a file is in them.
     */
    public function makeDirectory(string $path): void
    {
        $this->run('makeDirectory', $path, fn (string $path) => $this->filesystem->createDirectory($path));
    }

    /**
     * The logical paths of the files directly in $directory, sorted, whose
     * name matches the fnmatch() $pattern when given. Replaces glob() and
     * scandir(); an absent directory lists nothing.
     *
     * @return list<string>
     */
    public function files(string $directory, ?string $pattern = null): array
    {
        return $this->run('files', $directory, function (string $directory) use ($pattern): array {
            $files = $this->filesystem->listContents($directory, false)
                ->filter(fn (StorageAttributes $item): bool => $item instanceof FileAttributes)
                ->map(fn (StorageAttributes $item): string => $item->path())
                ->toArray();

            if ($pattern !== null) {
                $files = array_filter($files, fn (string $file): bool => fnmatch($pattern, basename($file)));
            }

            sort($files);

            return array_values($files);
        });
    }

    /**
     * Deletes $directory and everything in it. Refuses the zone's top-level
     * folders and the folders holding permanent documents (see
     * Zone::protectedDirectories()), which legacy cleanup code used to wipe.
     */
    public function deleteDirectory(string $directory): void
    {
        $this->run('deleteDirectory', $directory, function (string $directory): void {
            if (in_array($directory, $this->zone->protectedDirectories(), true)) {
                throw StorageException::invalidPath($directory, 'protected directory');
            }

            $this->filesystem->deleteDirectory($directory);
        });
    }

    /**
     * A local file name holding $path's contents, for libraries that only
     * take file names (PhpSpreadsheet load, TCPDF Image, ZipArchive). On
     * local disk it is the file itself; on a remote adapter, a temporary
     * copy removed when the request ends. Read-only use: writes to it are
     * not stored (use putLocalFile()).
     */
    public function localPath(string $path): string
    {
        return $this->run('localPath', $path, function (string $path): string {
            if (! $this->filesystem->fileExists($path)) {
                throw StorageException::invalidPath($path, 'no such file');
            }

            if ($this->localRoot !== null) {
                return $this->localRoot.'/'.$path;
            }

            return Storage::temporaryCopy($this->filesystem->readStream($path), basename($path));
        });
    }

    /**
     * localPath() of the first of $paths that exists, or null when none
     * does: e.g. a tenant's own logo, before falling back to the shared one
     * with `?? Storage::repoPath('imagenes/escudo.jpg')`.
     *
     * @param  list<string>  $paths
     */
    public function firstLocalPath(array $paths): ?string
    {
        foreach ($paths as $path) {
            if ($this->exists($path)) {
                return $this->localPath($path);
            }
        }

        return null;
    }

    /**
     * The URL file.php serves $path at, checking the visitor's tenant and
     * session first. $download asks for an attachment instead of inline.
     */
    public function url(string $path, bool $download = false): string
    {
        $path = $this->run('url', $path, function (string $path): string {
            if (! $this->zone->isServable()) {
                throw StorageException::invalidPath($path, "the {$this->zone->value} zone is never served");
            }

            return $path;
        });

        return Storage::endpoint().'?'.http_build_query(['z' => $this->zone->value, 'p' => $path] + ($download ? ['d' => 1] : []));
    }

    /**
     * url() of $path when it is a file stored in this zone, else null, with
     * nothing logged: for names that are either a tenant upload or an image
     * shipped with the app (assets/img/modulo_x.webp, usuario_defecto.png),
     * so the caller falls back to the shipped one.
     */
    public function urlIfExists(string $path, bool $download = false): ?string
    {
        try {
            $path = LogicalPath::normalize($path, $this->zone);

            return $this->zone->isServable() && $this->filesystem->fileExists($path) ? $this->url($path, $download) : null;
        } catch (StorageException|FilesystemException) {
            return null;
        }
    }

    /**
     * Normalizes $path and runs $operation on it, turning any failure into
     * a logged StorageException.
     *
     * @template T
     *
     * @param  callable(string): T  $operation
     * @return T
     */
    private function run(string $name, string $path, callable $operation): mixed
    {
        try {
            return $operation(LogicalPath::normalize($path, $this->zone));
        } catch (StorageException $e) {
            $this->log($name, $path, $e->getMessage());

            throw $e;
        } catch (FilesystemException $e) {
            $this->log($name, $path, $e->getMessage());

            throw StorageException::operationFailed($this->zone, $name, $path, $e);
        }
    }

    private function log(string $operation, string $path, string $message): void
    {
        error_log(sprintf('[storage] %s %s %s "%s": %s', $this->owner, $this->zone->value, $operation, addcslashes($path, "\0..\37\177"), $message));
    }

    /**
     * $path normalized into $zone, refusing an executable file type.
     */
    private static function writableTarget(string $path, Zone $zone): string
    {
        $path = LogicalPath::normalize($path, $zone);
        LogicalPath::assertNotExecutable($path);

        return $path;
    }

    private static function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'the file is too large',
            UPLOAD_ERR_PARTIAL => 'the file was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'no file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'the server could not save the upload',
            UPLOAD_ERR_EXTENSION => 'a PHP extension blocked the upload',
            default => "upload error {$error}",
        };
    }
}
