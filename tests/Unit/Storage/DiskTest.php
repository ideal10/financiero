<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage;
use App\Storage\Disk;
use App\Storage\StorageException;
use App\Storage\Zone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DiskTest extends TestCase
{
    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string OTHER_TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9B';

    private string $root;

    protected function setUp(): void
    {
        $this->root = Storage::fake();
        ini_set('error_log', '/dev/null');
    }

    private function uploads(string $tenant = self::TENANT): Disk
    {
        return Storage::forTenant($tenant, Zone::Uploads);
    }

    public function test_files_keep_the_legacy_tree_under_the_tenant_zone_root(): void
    {
        $path = $this->uploads()->put('../../informacion/extractos/02/e.pdf', 'pdf');

        $this->assertSame('informacion/extractos/02/e.pdf', $path);
        $this->assertFileExists($this->root.'/'.self::TENANT.'/uploads/informacion/extractos/02/e.pdf');
        $this->assertSame('pdf', $this->uploads()->get('informacion/extractos/02/e.pdf'));
    }

    public function test_directories_are_readable_by_other_local_users(): void
    {
        $this->uploads()->put('informacion/extractos/02/e.pdf', 'pdf');

        $this->assertSame('0755', substr(sprintf('%o', fileperms($this->root.'/'.self::TENANT.'/uploads/informacion/extractos')), -4));
        $this->assertSame('0644', substr(sprintf('%o', fileperms($this->root.'/'.self::TENANT.'/uploads/informacion/extractos/02/e.pdf')), -4));
    }

    public function test_tenants_do_not_see_each_others_files(): void
    {
        $this->uploads()->put('archivos/reporte.csv', 'a');

        $this->assertTrue($this->uploads()->exists('archivos/reporte.csv'));
        $this->assertFalse($this->uploads(self::OTHER_TENANT)->exists('archivos/reporte.csv'));
    }

    public function test_zones_of_one_tenant_are_separate_roots(): void
    {
        Storage::forTenant(self::TENANT, Zone::Assets)->put('assets/img/logos/escudo02.jpg', 'logo');

        $this->assertFileExists($this->root.'/'.self::TENANT.'/assets/assets/img/logos/escudo02.jpg');
        $this->expectException(StorageException::class);
        $this->uploads()->put('assets/img/logos/escudo02.jpg', 'overwrite');
    }

    public function test_a_tenant_id_that_is_not_a_ulid_is_rejected(): void
    {
        $this->expectException(StorageException::class);

        Storage::forTenant('../'.self::TENANT, Zone::Uploads);
    }

    public function test_files_lists_one_level_with_an_optional_pattern(): void
    {
        $disk = $this->uploads();
        $disk->put('informacion/temp/us1/b.pdf', 'b');
        $disk->put('informacion/temp/us1/a.pdf', 'a');
        $disk->put('informacion/temp/us1/c.xls', 'c');
        $disk->put('informacion/temp/us1/sub/d.pdf', 'd');

        $this->assertSame(['informacion/temp/us1/a.pdf', 'informacion/temp/us1/b.pdf', 'informacion/temp/us1/c.xls'], $disk->files('informacion/temp/us1'));
        $this->assertSame(['informacion/temp/us1/a.pdf', 'informacion/temp/us1/b.pdf'], $disk->files('informacion/temp/us1', '*.pdf'));
        $this->assertSame([], $disk->files('informacion/temp/nadie'));
    }

    public function test_append_creates_then_extends_a_file(): void
    {
        $logs = Storage::forTenant(self::TENANT, Zone::Private);

        $logs->append('logs/error/contabilidad.log', "a\n");
        $logs->append('logs/error/contabilidad.log', "b\n");

        $this->assertSame("a\nb\n", $logs->get('logs/error/contabilidad.log'));
    }

    public function test_delete_ignores_missing_files(): void
    {
        $disk = $this->uploads();
        $disk->put('archivos/x.txt', 'x');

        $disk->delete('archivos/x.txt');
        $disk->delete('archivos/x.txt');

        $this->assertFalse($disk->exists('archivos/x.txt'));
    }

    public function test_staging_directories_can_be_deleted(): void
    {
        $disk = $this->uploads();
        $disk->put('informacion/temp/us1/a.pdf', 'a');

        $disk->deleteDirectory('informacion/temp/us1');

        $this->assertFalse($disk->directoryExists('informacion/temp/us1'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function protectedDirectories(): array
    {
        return [
            'contract documents' => ['informacion/proyectos/temp/'],
            'bank statements' => ['./informacion/extractos'],
            'zone top level' => ['informacion'],
            'exports root' => ['archivos'],
        ];
    }

    #[DataProvider('protectedDirectories')]
    public function test_permanent_directories_cannot_be_wiped(string $directory): void
    {
        $this->uploads()->put('informacion/proyectos/temp/contrato.pdf', 'keep');

        try {
            $this->uploads()->deleteDirectory($directory);
            $this->fail('deleteDirectory() accepted a protected directory');
        } catch (StorageException) {
            $this->assertTrue($this->uploads()->exists('informacion/proyectos/temp/contrato.pdf'));
        }
    }

    public function test_an_upload_is_stored_under_its_cleaned_name(): void
    {
        $path = $this->uploads()->storeUpload($this->upload('../../Acta #1.pdf', 'acta'), 'informacion/proyectos/temp');

        $this->assertSame('informacion/proyectos/temp/Acta _1.pdf', $path);
        $this->assertSame('acta', $this->uploads()->get($path));
    }

    public function test_an_upload_can_be_stored_under_a_generated_name(): void
    {
        $path = $this->uploads()->storeUpload($this->upload('foto.png', 'png'), '/assets/img/', 'perfil_ab12.png');

        $this->assertSame('assets/img/perfil_ab12.png', $path);
    }

    public function test_an_upload_does_not_replace_an_existing_file_unless_asked(): void
    {
        $disk = $this->uploads();
        $disk->storeUpload($this->upload('a.pdf', 'first'), 'archivos');

        try {
            $disk->storeUpload($this->upload('a.pdf', 'second'), 'archivos');
            $this->fail('storeUpload() replaced an existing file');
        } catch (StorageException) {
            $this->assertSame('first', $disk->get('archivos/a.pdf'));
        }

        $disk->storeUpload($this->upload('a.pdf', 'second'), 'archivos', overwrite: true);
        $this->assertSame('second', $disk->get('archivos/a.pdf'));
    }

    /**
     * @return array<string, array{0: array{name?: string, tmp_name?: string, error?: int}, 1: string|null}>
     */
    public static function rejectedUploads(): array
    {
        return [
            'php file' => [['name' => 'shell.php', 'error' => UPLOAD_ERR_OK], null],
            'double extension' => [['name' => 'shell.php.jpg', 'error' => UPLOAD_ERR_OK], null],
            'executable generated name' => [['name' => 'a.pdf', 'error' => UPLOAD_ERR_OK], 'x.phtml'],
            'directory in generated name' => [['name' => 'a.pdf', 'error' => UPLOAD_ERR_OK], '../x.pdf'],
            'upload error' => [['name' => 'a.pdf', 'error' => UPLOAD_ERR_PARTIAL], null],
            'no file' => [[], null],
        ];
    }

    /**
     * @param  array{name?: string, tmp_name?: string, error?: int}  $file
     */
    #[DataProvider('rejectedUploads')]
    public function test_unsafe_uploads_are_rejected(array $file, ?string $name): void
    {
        if (isset($file['name'])) {
            $file['tmp_name'] = $this->upload('x', 'x')['tmp_name'];
        }

        $this->expectException(StorageException::class);

        $this->uploads()->storeUpload($file, 'archivos', $name);
    }

    /**
     * @return array<string, array{0: callable(Disk): mixed}>
     */
    public static function executableWrites(): array
    {
        return [
            'put' => [fn (Disk $disk) => $disk->put('archivos/x.php.csv', 'a')],
            'writeStream' => [fn (Disk $disk) => $disk->writeStream('archivos/x.phtml', fopen('php://memory', 'rb'))],
            'append' => [fn (Disk $disk) => $disk->append('archivos/.htaccess', 'a')],
            'copy target' => [fn (Disk $disk) => $disk->copy('archivos/a.csv', 'archivos/a.php')],
            'move target' => [fn (Disk $disk) => $disk->move('archivos/a.csv', 'archivos/a.phar')],
        ];
    }

    /**
     * @param  callable(Disk): mixed  $write
     */
    #[DataProvider('executableWrites')]
    public function test_no_write_creates_an_executable_file_type(callable $write): void
    {
        $this->uploads()->put('archivos/a.csv', 'a');

        try {
            $write($this->uploads());
            $this->fail('a write created an executable file type');
        } catch (StorageException) {
            $this->assertSame(['archivos/a.csv'], $this->uploads()->files('archivos'));
        }
    }

    public function test_local_path_points_at_the_file_on_local_disk(): void
    {
        Storage::forTenant(self::TENANT, Zone::Assets)->put('assets/img/logos/escudo02.jpg', 'logo');

        $path = Storage::forTenant(self::TENANT, Zone::Assets)->localPath('assets/img/logos/escudo02.jpg');

        $this->assertSame('logo', file_get_contents($path));
    }

    public function test_first_local_path_falls_through_to_null(): void
    {
        $assets = Storage::forTenant(self::TENANT, Zone::Assets);
        $assets->put('imagenes/escudo.jpg', 'tenant default');

        $this->assertSame('tenant default', file_get_contents((string) $assets->firstLocalPath(['assets/img/logos/escudo02.jpg', 'imagenes/escudo.jpg'])));
        $this->assertNull($assets->firstLocalPath(['assets/img/logos/escudo99.jpg']));
    }

    public function test_temporary_copies_hold_the_stream_contents(): void
    {
        $stream = fopen('php://memory', 'r+b');
        fwrite($stream, 'remote');
        rewind($stream);

        $file = Storage::temporaryCopy($stream, 'escudo.jpg');

        $this->assertStringEndsWith('.jpg', $file);
        $this->assertSame('remote', file_get_contents($file));
    }

    public function test_put_local_file_copies_a_built_file_into_the_zone(): void
    {
        $local = tempnam(sys_get_temp_dir(), 'export');
        file_put_contents($local, 'col1;col2');

        $path = $this->uploads()->putLocalFile($local, 'archivos/auxiliar.csv');

        $this->assertSame('col1;col2', $this->uploads()->get($path));
        $this->assertFileExists($local);
        unlink($local);
    }

    public function test_urls_point_at_file_php_with_the_normalized_path(): void
    {
        $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);

        $this->assertSame('/file.php?z=uploads&p=informacion%2Fx.pdf', $this->uploads()->url('./informacion/x.pdf'));
        $this->assertSame('/file.php?z=uploads&p=archivos%2Fx.csv&d=1', $this->uploads()->url('archivos/x.csv', download: true));
    }

    public function test_url_if_exists_links_stored_files_only(): void
    {
        $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);
        $this->uploads()->put('assets/img/perfil_abc.png', 'png');

        $this->assertSame('/file.php?z=uploads&p=assets%2Fimg%2Fperfil_abc.png', $this->uploads()->urlIfExists('assets/img/perfil_abc.png'));
        $this->assertNull($this->uploads()->urlIfExists('assets/img/perfil_missing.png'));
        $this->assertNull($this->uploads()->urlIfExists('assets/img/usuario_defecto.png'));
        $this->assertNull($this->uploads()->urlIfExists('assets/img/perfil_../../.env'));

        $private = Storage::forTenant(self::TENANT, Zone::Private);
        $private->put('backups/dump.sql', 'sql');
        $this->assertNull($private->urlIfExists('backups/dump.sql'));
    }

    public function test_the_private_zone_has_no_urls(): void
    {
        $this->expectException(StorageException::class);

        Storage::forTenant(self::TENANT, Zone::Private)->url('backups/dump.sql');
    }

    public function test_attempt_turns_storage_failures_into_false(): void
    {
        $this->assertTrue(Storage::attempt(fn () => $this->uploads()->put('archivos/a.txt', 'a')));
        $this->assertFalse(Storage::attempt(fn () => $this->uploads()->get('archivos/missing.txt')));
        $this->assertFalse(Storage::attempt(fn () => $this->uploads()->get('../.env')));
    }

    /**
     * A $_FILES entry for a temporary file holding $contents.
     *
     * @return array{name: string, tmp_name: string, error: int, size: int}
     */
    private function upload(string $name, string $contents): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($tmp, $contents);

        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => strlen($contents)];
    }
}
