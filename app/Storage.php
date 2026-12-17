<?php

declare(strict_types=1);

namespace App;

use App\Storage\Disk;
use App\Storage\StorageException;
use App\Storage\Zone;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use League\Flysystem\Visibility;
use Symfony\Component\Uid\Ulid;

/**
 * The one entry point to tenant files. Each zone of the current tenant is a
 * Disk rooted at storage/<tenant-ulid>/<zone>/ that keeps the legacy
 * relative path tree:
 *
 *     Storage::uploads()->storeUpload($_FILES['archivo'], 'informacion/proyectos/temp');
 *     Storage::uploads()->url('informacion/proyectos/temp/acta.pdf');
 *     Storage::assets()->firstLocalPath(["assets/img/logos/escudo{$code}.jpg"]) ?? Storage::repoPath('imagenes/escudo.jpg');
 *
 * With TENANCY_ENABLED off, every zone is rooted at the app root instead, so
 * code moved onto this class behaves exactly as before on the single-tenant
 * clones.
 *
 * Config: STORAGE_DRIVER (`local`, the default; `s3` is reserved for the
 * Flysystem S3 adapter) and STORAGE_PATH (local root, default
 * <app>/storage).
 */
final class Storage
{
    /** @var array<string, Disk> */
    private static array $disks = [];

    /** Root of every disk while faked; see fake(). */
    private static ?string $fakeRoot = null;

    /** @var list<string> temporary copies made by temporaryCopy() */
    private static array $temporaryFiles = [];

    public static function uploads(): Disk
    {
        return self::current(Zone::Uploads);
    }

    public static function assets(): Disk
    {
        return self::current(Zone::Assets);
    }

    public static function private(): Disk
    {
        return self::current(Zone::Private);
    }

    /**
     * The $zone disk of the current request's tenant, or of the app root
     * when tenancy is off.
     */
    public static function current(Zone $zone): Disk
    {
        return Tenancy::isEnabled()
            ? self::forTenant(Tenancy::current()['id'], $zone)
            : self::legacy($zone);
    }

    /**
     * The $zone disk of the tenant $tenantId (a ULID), regardless of the
     * request: for CLI tools such as the file importer.
     *
     * @throws StorageException when $tenantId is not a ULID
     */
    public static function forTenant(string $tenantId, Zone $zone): Disk
    {
        if (! Ulid::isValid($tenantId)) {
            throw StorageException::invalidPath($tenantId, 'tenant id is not a ULID');
        }

        return self::$disks["{$tenantId}/{$zone->value}"] ??= self::disk($zone, $tenantId, "{$tenantId}/{$zone->value}");
    }

    /**
     * Roots every disk at a fresh temporary directory (and accepts any
     * readable file as an upload) until the process ends: for tests.
     *
     * @return string the temporary root
     */
    public static function fake(): string
    {
        $root = sys_get_temp_dir().'/storage-fake-'.bin2hex(random_bytes(6));
        mkdir($root, 0755, true);

        self::$fakeRoot = $root;
        self::$disks = [];

        return $root;
    }

    /**
     * Runs $operation, returning false instead of throwing when a storage
     * call fails (the failure is already logged): for legacy code written
     * around `if (! copy(...))`.
     *
     * @param  callable(): mixed  $operation
     */
    public static function attempt(callable $operation): bool
    {
        try {
            $operation();

            return true;
        } catch (StorageException) {
            return false;
        }
    }

    /**
     * The absolute path of a file shipped with the app (shared by every
     * tenant), such as the default imagenes/escudo.jpg.
     */
    public static function repoPath(string $path): string
    {
        return self::appRoot().'/'.ltrim($path, '/');
    }

    /**
     * The URL path of file.php, relative to the web server's document root,
     * so it holds from pages in any subfolder.
     */
    public static function endpoint(): string
    {
        $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $appRoot = realpath(self::appRoot()) ?: self::appRoot();
        $basePath = $documentRoot !== '' && str_starts_with($appRoot, $documentRoot)
            ? substr($appRoot, strlen($documentRoot))
            : '';

        return rtrim(str_replace(DIRECTORY_SEPARATOR, '/', $basePath), '/').'/file.php';
    }

    /**
     * A <script> defining the global JS helper storageUrl(zone, path,
     * download), the client-side twin of Disk::url(), for links that JS or
     * Vue templates build from a file name: storageUrl('uploads',
     * 'informacion/proyectos/temp/' + name). Emit it once per page head.
     */
    public static function urlScript(): string
    {
        $endpoint = json_encode(self::endpoint(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES);

        return <<<HTML
            <script>window.storageUrl = window.storageUrl || function (zone, path, download) {
                var query = 'z=' + encodeURIComponent(zone) + '&p=' + encodeURIComponent(String(path).replace(/^(\.{0,2}\/)+/, ''));
                return {$endpoint} + '?' + query + (download ? '&d=1' : '');
            };</script>
            HTML;
    }

    /**
     * Whether $tmp is a file PHP received as an upload in this request
     * (any readable file while faked).
     */
    public static function isUploadedFile(string $tmp): bool
    {
        return self::$fakeRoot !== null ? is_file($tmp) : is_uploaded_file($tmp);
    }

    /**
     * Writes $stream to a temporary file removed when the request ends.
     *
     * @param  resource  $stream
     * @return string the temporary file's path
     */
    public static function temporaryCopy($stream, string $name): string
    {
        if (self::$temporaryFiles === []) {
            register_shutdown_function(static function (): void {
                foreach (self::$temporaryFiles as $file) {
                    @unlink($file);
                }
            });
        }

        // Keep the extension: readers such as PhpSpreadsheet pick a format by it.
        $extension = preg_replace('/[^A-Za-z0-9]/', '', pathinfo($name, PATHINFO_EXTENSION));
        $reserved = tempnam(sys_get_temp_dir(), 'storage-');
        $file = $extension === '' ? $reserved : $reserved.'.'.$extension;
        array_push(self::$temporaryFiles, ...array_unique([$reserved, $file]));

        $target = fopen($file, 'wb');
        stream_copy_to_stream($stream, $target);
        fclose($target);
        fclose($stream);

        return $file;
    }

    private static function legacy(Zone $zone): Disk
    {
        return self::$disks["legacy/{$zone->value}"] ??= self::disk($zone, 'legacy', null);
    }

    /**
     * @param  string|null  $prefix  the disk's path under the storage root,
     *                               or null for the legacy app root
     */
    private static function disk(Zone $zone, string $owner, ?string $prefix): Disk
    {
        $driver = $prefix === null ? 'local' : (env('STORAGE_DRIVER') ?: 'local');

        if (self::$fakeRoot !== null) {
            $driver = 'local';
            $root = $prefix === null ? self::$fakeRoot : self::$fakeRoot.'/'.$prefix;
        } else {
            $root = $prefix === null ? self::appRoot() : rtrim(env('STORAGE_PATH') ?: self::appRoot().'/storage', '/').'/'.$prefix;
        }

        $adapter = self::adapter($driver, $root);

        return new Disk(new Filesystem($adapter), $zone, $owner, $adapter instanceof LocalFilesystemAdapter ? $root : null);
    }

    /**
     * The Flysystem adapter for STORAGE_DRIVER. An S3-compatible bucket
     * plugs in here: `composer require league/flysystem-aws-s3-v3`, then
     * build an AwsS3V3Adapter on STORAGE_S3_{ENDPOINT,BUCKET,KEY,SECRET,
     * REGION,USE_PATH_STYLE} with the disk's prefix (<tenant>/<zone>) as
     * its path prefix. The legacy app root always stays local.
     */
    private static function adapter(string $driver, string $root): FilesystemAdapter
    {
        return match ($driver) {
            // Directories default to 0700 in Flysystem: readable by the
            // web server only when it wrote them, not after a CLI import.
            'local' => new LocalFilesystemAdapter(
                $root,
                PortableVisibilityConverter::fromArray([], Visibility::PUBLIC),
                linkHandling: LocalFilesystemAdapter::SKIP_LINKS,
                lazyRootCreation: true,
            ),
            's3' => throw new StorageException('STORAGE_DRIVER=s3 needs league/flysystem-aws-s3-v3, which is not installed yet.'),
            default => throw new StorageException("Unknown STORAGE_DRIVER: {$driver}"),
        };
    }

    private static function appRoot(): string
    {
        return dirname(__DIR__);
    }
}
