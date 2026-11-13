<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage\LogicalPath;
use App\Storage\StorageException;
use App\Storage\Zone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LogicalPathTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: Zone, 2: string}>
     */
    public static function legacyPaths(): array
    {
        return [
            'plain relative' => ['informacion/proyectos/temp/acta.pdf', Zone::Uploads, 'informacion/proyectos/temp/acta.pdf'],
            'dot slash' => ['./archivos/plano.xls', Zone::Uploads, 'archivos/plano.xls'],
            'from a subfolder' => ['../../informacion/documentosradicados/RA/12/x.pdf', Zone::Uploads, 'informacion/documentosradicados/RA/12/x.pdf'],
            'uploadFile() default' => ['/informacion/proyectos/temp/', Zone::Uploads, 'informacion/proyectos/temp'],
            'repeated slashes and dots' => ['informacion//extractos/./02/e.pdf', Zone::Uploads, 'informacion/extractos/02/e.pdf'],
            'profile photo' => ['/assets/img/perfil_ab12cd.png', Zone::Uploads, 'assets/img/perfil_ab12cd.png'],
            'directory itself' => ['informacion', Zone::Uploads, 'informacion'],
            'logo' => ['assets/img/logos/escudo02.jpg', Zone::Assets, 'assets/img/logos/escudo02.jpg'],
            'signature' => ['assets/img/firmas/02/firma_alcalde.png', Zone::Assets, 'assets/img/firmas/02/firma_alcalde.png'],
            'backup' => ['backups/2026-10-31.sql', Zone::Private, 'backups/2026-10-31.sql'],
            'spaces and accents' => ['informacion/proyectos/temp/Acta Inicio Año.pdf', Zone::Uploads, 'informacion/proyectos/temp/Acta Inicio Año.pdf'],
        ];
    }

    #[DataProvider('legacyPaths')]
    public function test_legacy_path_forms_normalize_into_the_zone(string $path, Zone $zone, string $expected): void
    {
        $this->assertSame($expected, LogicalPath::normalize($path, $zone));
    }

    /**
     * @return array<string, array{0: string, 1: Zone}>
     */
    public static function rejectedPaths(): array
    {
        return [
            'traversal after a prefix' => ['informacion/../../.env', Zone::Uploads],
            'traversal inside the zone' => ['informacion/proyectos/../../backups/x.sql', Zone::Uploads],
            'traversal only' => ['../../', Zone::Uploads],
            'empty' => ['', Zone::Uploads],
            'null byte' => ["informacion/x.pdf\0.php", Zone::Uploads],
            'newline' => ["informacion/x\n.pdf", Zone::Uploads],
            'backslash traversal' => ['informacion\\..\\..\\.env', Zone::Uploads],
            'stream wrapper' => ['php://filter/resource=informacion/x', Zone::Uploads],
            'phar wrapper' => ['phar://informacion/x.phar', Zone::Uploads],
            'drive letter' => ['C:/informacion/x', Zone::Uploads],
            'absolute system path' => ['/etc/passwd', Zone::Uploads],
            'app code' => ['Librerias/core/bases/zxy00.inc.php', Zone::Uploads],
            'web root file' => ['index.php', Zone::Uploads],
            'upload reaching assets' => ['assets/img/logos/escudo02.jpg', Zone::Uploads],
            'static image beside avatars' => ['assets/img/logo.png', Zone::Uploads],
            'asset reaching uploads' => ['informacion/x.pdf', Zone::Assets],
            'upload reaching private' => ['backups/dump.sql', Zone::Uploads],
            'prefix lookalike' => ['informacionx/a.pdf', Zone::Uploads],
        ];
    }

    #[DataProvider('rejectedPaths')]
    public function test_paths_that_could_escape_the_zone_are_rejected(string $path, Zone $zone): void
    {
        $this->expectException(StorageException::class);

        LogicalPath::normalize($path, $zone);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function clientNames(): array
    {
        return [
            'plain' => ['acta.pdf', 'acta.pdf'],
            'accents and spaces kept' => ['Acta de Inicio Año 2026.pdf', 'Acta de Inicio Año 2026.pdf'],
            'directories dropped' => ['../../informacion/x.pdf', 'x.pdf'],
            'windows path' => ['C:\\Users\\ana\\RUT.pdf', 'RUT.pdf'],
            'hidden file' => ['.oculto.pdf', 'oculto.pdf'],
            'odd characters' => ['factura#12;$(rm).pdf', 'factura_12_(rm).pdf'],
            'latin-1 bytes' => ["Resoluci\xF3n.pdf", 'Resolución.pdf'],
        ];
    }

    #[DataProvider('clientNames')]
    public function test_client_file_names_are_cleaned(string $clientName, string $expected): void
    {
        $this->assertSame($expected, LogicalPath::safeFileName($clientName));
    }

    public function test_long_names_are_cut_keeping_the_extension(): void
    {
        $name = LogicalPath::safeFileName(str_repeat('a', 300).'.pdf');

        $this->assertSame(180, strlen($name));
        $this->assertStringEndsWith('.pdf', $name);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function executableNames(): array
    {
        return [
            'php' => ['shell.php'],
            'upper case' => ['shell.PHP'],
            'double extension' => ['shell.php.jpg'],
            'phtml' => ['x.phtml'],
            'phar' => ['x.phar'],
            'htaccess' => ['.htaccess'],
            'user ini' => ['.user.ini'],
            'legacy include' => ['zxy01.inc'],
        ];
    }

    #[DataProvider('executableNames')]
    public function test_executable_file_types_are_rejected(string $name): void
    {
        $this->expectException(StorageException::class);

        LogicalPath::assertNotExecutable($name);
        LogicalPath::safeFileName($name);
    }

    public function test_a_name_that_cleans_to_nothing_is_rejected(): void
    {
        $this->expectException(StorageException::class);

        LogicalPath::safeFileName('...');
    }
}
