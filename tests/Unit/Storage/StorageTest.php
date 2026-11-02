<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage;
use App\Storage\StorageException;
use App\Storage\Zone;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Each case runs in its own process: they change the process environment
 * and Storage's cached disks.
 */
final class StorageTest extends TestCase
{
    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    #[RunInSeparateProcess]
    public function test_without_tenancy_every_zone_is_the_app_root(): void
    {
        putenv('TENANCY_ENABLED=false');
        $_ENV['TENANCY_ENABLED'] = $_SERVER['TENANCY_ENABLED'] = 'false';

        $appRoot = dirname(__DIR__, 3);

        $this->assertSame($appRoot.'/informacion/listacamposnuevos.xlsx', Storage::uploads()->localPath('informacion/listacamposnuevos.xlsx'));
        $this->assertSame('legacy', Storage::assets()->owner);
        $this->assertSame(Zone::Private, Storage::private()->zone);
    }

    #[RunInSeparateProcess]
    public function test_tenant_disks_live_under_storage_path(): void
    {
        $root = sys_get_temp_dir().'/storage-path-'.bin2hex(random_bytes(4));
        putenv("STORAGE_PATH={$root}");

        Storage::forTenant(self::TENANT, Zone::Uploads)->put('archivos/a.txt', 'a');

        $this->assertFileExists("{$root}/".self::TENANT.'/uploads/archivos/a.txt');
    }

    #[RunInSeparateProcess]
    public function test_the_s3_driver_explains_what_it_needs(): void
    {
        putenv('STORAGE_DRIVER=s3');

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('league/flysystem-aws-s3-v3');

        Storage::forTenant(self::TENANT, Zone::Uploads);
    }

    #[RunInSeparateProcess]
    public function test_the_legacy_app_root_stays_local_whatever_the_driver(): void
    {
        putenv('STORAGE_DRIVER=s3');
        putenv('TENANCY_ENABLED=false');

        $this->assertSame(dirname(__DIR__, 3).'/informacion/listacamposnuevos.xlsx', Storage::uploads()->localPath('informacion/listacamposnuevos.xlsx'));
    }

    #[RunInSeparateProcess]
    public function test_only_files_uploaded_in_this_request_are_stored(): void
    {
        putenv('STORAGE_PATH='.sys_get_temp_dir().'/storage-path-'.bin2hex(random_bytes(4)));
        ini_set('error_log', '/dev/null');
        $tmp = tempnam(sys_get_temp_dir(), 'upload');

        $this->expectException(StorageException::class);
        $this->expectExceptionMessage('not an uploaded file');

        Storage::forTenant(self::TENANT, Zone::Uploads)->storeUpload(['name' => 'a.pdf', 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK], 'archivos');
    }

    #[RunInSeparateProcess]
    public function test_an_unknown_driver_is_rejected(): void
    {
        putenv('STORAGE_DRIVER=ftp');

        $this->expectException(StorageException::class);

        Storage::forTenant(self::TENANT, Zone::Uploads);
    }

    public function test_the_endpoint_follows_the_app_folder_under_the_document_root(): void
    {
        $appRoot = dirname(__DIR__, 3);

        $_SERVER['DOCUMENT_ROOT'] = dirname($appRoot);
        $this->assertSame('/'.basename($appRoot).'/file.php', Storage::endpoint());

        $_SERVER['DOCUMENT_ROOT'] = $appRoot;
        $this->assertSame('/file.php', Storage::endpoint());

        unset($_SERVER['DOCUMENT_ROOT']);
        $this->assertSame('/file.php', Storage::endpoint());
    }

    public function test_repo_paths_are_under_the_app_root(): void
    {
        $this->assertSame(dirname(__DIR__, 3).'/imagenes/escudo.jpg', Storage::repoPath('/imagenes/escudo.jpg'));
    }

    public function test_the_js_url_helper_targets_the_same_endpoint(): void
    {
        $_SERVER['DOCUMENT_ROOT'] = dirname(dirname(__DIR__, 3));

        $script = Storage::urlScript();

        $this->assertStringStartsWith('<script>window.storageUrl = ', $script);
        $this->assertStringContainsString(json_encode(Storage::endpoint(), JSON_UNESCAPED_SLASHES), $script);
    }
}
