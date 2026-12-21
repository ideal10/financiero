<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage;
use App\Storage\ImportEntry;
use App\Storage\Importer;
use App\Storage\Zone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImporterTest extends TestCase
{
    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private string $clone;

    protected function setUp(): void
    {
        Storage::fake();
        ini_set('error_log', '/dev/null');
        $this->clone = sys_get_temp_dir().'/clone-'.bin2hex(random_bytes(6));
        mkdir($this->clone);
    }

    /**
     * @return array<string, array{0: string, 1: Zone|string}>
     */
    public static function paths(): array
    {
        return [
            'contract document' => ['informacion/proyectos/temp/contrato.pdf', Zone::Uploads],
            'bank extract' => ['informacion/extractos/02/e.pdf', Zone::Uploads],
            'bank extract without a domain code' => ['informacion/extractos/e.pdf', Zone::Uploads],
            'export' => ['archivos/reporte.csv', Zone::Uploads],
            'profile photo' => ['assets/img/perfil_ab12cd34ef56.png', Zone::Uploads],
            'uploaded module image' => ['assets/img/modulo_0123456789ab.png', Zone::Uploads],
            'logo' => ['imagenes/escudo.jpg', Zone::Assets],
            'signature, any case' => ['imagenes/Firma_Fabian.png', Zone::Assets],
            'domain logo' => ['assets/img/logos/escudo02.jpg', Zone::Assets],
            'domain report header' => ['assets/img/logos/eng02.jpg', Zone::Assets],
            'domain entity logo' => ['assets/img/logos/logoentidad02.jpg', Zone::Assets],
            'domain signature' => ['assets/img/firmas/02/firma_alcalde.png', Zone::Assets],
            'template' => ['formatos/plantilla_tenant.xlsx', Zone::Assets],
            'contract document template' => ['plantillas/plantilla_tenant.docx', Zone::Assets],
            'log' => ['logs/error/contabilidad.log', Zone::Private],
            'dump' => ['backups/db.sql', Zone::Private],
            'user staging' => ['informacion/temp/us123/a.pdf', 'scratch folder'],
            'radicados staging' => ['informacion/documentosradicados/temp/RA/1/a.pdf', 'scratch folder'],
            'UI icon' => ['imagenes/descargar.png', 'shared image'],
            'shipped module icon' => ['assets/img/modulo_contabilidad.webp', 'shipped image'],
            'another entity logo' => ['assets/img/logos/escudo07.jpg', 'other entity'],
            'another entity report header' => ['assets/img/logos/eng07.jpg', 'other entity'],
            'another entity entity logo' => ['assets/img/logos/logoentidad08.png', 'other entity'],
            'another entity signature' => ['assets/img/firmas/07/firma.png', 'other entity'],
            'another entity bank extract' => ['informacion/extractos/07/e.pdf', 'other entity'],
            'file shipped with the app' => ['informacion/listacamposnuevos.xlsx', 'shipped with the app'],
        ];
    }

    #[DataProvider('paths')]
    public function test_clone_files_are_classified_by_zone(string $path, Zone|string $expected): void
    {
        $this->assertSame($expected, $this->importer()->classify($path));
    }

    public function test_tenant_files_are_copied_with_their_relative_path(): void
    {
        $this->cloneFile('informacion/proyectos/temp/contrato.pdf', 'pdf');
        $this->cloneFile('imagenes/escudo.jpg', 'logo');
        $this->cloneFile('logs/error/a.log', 'log');
        $this->cloneFile('imagenes/descargar.png', 'icon');

        $entries = $this->import();

        $this->assertSame(ImportEntry::COPY, $entries['informacion/proyectos/temp/contrato.pdf']->action);
        $this->assertSame('pdf', Storage::forTenant(self::TENANT, Zone::Uploads)->get('informacion/proyectos/temp/contrato.pdf'));
        $this->assertSame('logo', Storage::forTenant(self::TENANT, Zone::Assets)->get('imagenes/escudo.jpg'));
        $this->assertSame('log', Storage::forTenant(self::TENANT, Zone::Private)->get('logs/error/a.log'));
        $this->assertSame([ImportEntry::SKIP, 'shared image'], [$entries['imagenes/descargar.png']->action, $entries['imagenes/descargar.png']->reason]);
        $this->assertSame(hash('sha256', 'pdf'), $entries['informacion/proyectos/temp/contrato.pdf']->sha256);
    }

    public function test_a_dry_run_writes_nothing(): void
    {
        $this->cloneFile('archivos/reporte.csv', 'a;b');

        $entries = $this->import(dryRun: true);

        $this->assertSame(ImportEntry::COPY, $entries['archivos/reporte.csv']->action);
        $this->assertFalse(Storage::forTenant(self::TENANT, Zone::Uploads)->exists('archivos/reporte.csv'));
    }

    public function test_running_again_leaves_identical_files_alone(): void
    {
        $this->cloneFile('archivos/reporte.csv', 'a;b');
        $this->import();

        $this->assertSame(ImportEntry::UNCHANGED, $this->import()['archivos/reporte.csv']->action);
    }

    public function test_different_stored_contents_are_a_conflict_unless_overwriting(): void
    {
        $this->cloneFile('archivos/reporte.csv', 'from the clone');
        Storage::forTenant(self::TENANT, Zone::Uploads)->put('archivos/reporte.csv', 'already stored');

        $this->assertSame(ImportEntry::CONFLICT, $this->import()['archivos/reporte.csv']->action);
        $this->assertSame('already stored', Storage::forTenant(self::TENANT, Zone::Uploads)->get('archivos/reporte.csv'));

        $this->assertSame(ImportEntry::COPY, $this->import(overwrite: true)['archivos/reporte.csv']->action);
        $this->assertSame('from the clone', Storage::forTenant(self::TENANT, Zone::Uploads)->get('archivos/reporte.csv'));
    }

    public function test_executables_and_symlinks_are_skipped_and_the_clone_is_untouched(): void
    {
        $this->cloneFile('logs/index.php', '<?php');
        $this->cloneFile('informacion/x.pdf', 'pdf');
        symlink('/etc/passwd', "{$this->clone}/informacion/passwd");

        $entries = $this->import();

        $this->assertSame([ImportEntry::SKIP, ImportEntry::SKIP], [$entries['logs/index.php']->action, $entries['informacion/passwd']->action]);
        $this->assertSame('symbolic link', $entries['informacion/passwd']->reason);
        $this->assertSame('executable file type', $entries['logs/index.php']->reason);
        $this->assertFalse(Storage::forTenant(self::TENANT, Zone::Private)->exists('logs/index.php'));
        $this->assertFileExists("{$this->clone}/informacion/x.pdf");
    }

    public function test_static_images_beside_the_tenant_folders_are_not_listed(): void
    {
        $this->cloneFile('assets/img/login.jpg', 'static');
        $this->cloneFile('assets/img/perfil_ab12cd34ef56.png', 'photo');

        $this->assertSame(['assets/img/perfil_ab12cd34ef56.png'], array_keys($this->import(dryRun: true)));
    }

    public function test_without_a_domain_code_every_entity_folder_is_imported(): void
    {
        $importer = new Importer($this->clone, self::TENANT);

        $this->assertSame(Zone::Assets, $importer->classify('assets/img/logos/escudo07.jpg'));
        $this->assertSame(Zone::Uploads, $importer->classify('informacion/extractos/07/e.pdf'));
    }

    private function importer(bool $overwrite = false): Importer
    {
        return new Importer($this->clone, self::TENANT, '02', $overwrite);
    }

    /**
     * @return array<string, ImportEntry>
     */
    private function import(bool $dryRun = false, bool $overwrite = false): array
    {
        $entries = [];
        foreach ($this->importer($overwrite)->run($dryRun) as $entry) {
            $entries[$entry->path] = $entry;
        }

        return $entries;
    }

    private function cloneFile(string $path, string $contents): void
    {
        @mkdir(dirname("{$this->clone}/{$path}"), 0755, true);
        file_put_contents("{$this->clone}/{$path}", $contents);
    }
}
