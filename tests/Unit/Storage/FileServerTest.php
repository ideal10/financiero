<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage;
use App\Storage\FileServer;
use App\Storage\StorageException;
use App\Storage\Zone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class FileServerTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_a_request_resolves_to_the_current_disk_and_normalized_path(): void
    {
        putenv('TENANCY_ENABLED=false');
        Storage::fake();

        [$disk, $path] = FileServer::resolve('uploads', '../informacion/proyectos/temp/acta.pdf');

        $this->assertSame(Zone::Uploads, $disk->zone);
        $this->assertSame('informacion/proyectos/temp/acta.pdf', $path);
    }

    /**
     * @return array<string, array{0: string|null, 1: string|null}>
     */
    public static function refusedRequests(): array
    {
        return [
            'private zone' => ['private', 'backups/dump.sql'],
            'unknown zone' => ['code', 'index.php'],
            'no zone' => [null, 'informacion/x.pdf'],
            'no path' => ['uploads', null],
            'traversal' => ['uploads', 'informacion/../../.env'],
            'outside the zone' => ['uploads', 'Librerias/core/bases/zxy00.inc.php'],
        ];
    }

    #[DataProvider('refusedRequests')]
    #[RunInSeparateProcess]
    public function test_requests_outside_servable_zones_are_refused(?string $zone, ?string $path): void
    {
        putenv('TENANCY_ENABLED=false');
        Storage::fake();

        $this->expectException(StorageException::class);

        FileServer::resolve($zone, $path);
    }

    public function test_only_logos_are_served_without_a_login(): void
    {
        $this->assertFalse(FileServer::requiresLogin(Zone::Assets, 'assets/img/logos/escudo02.jpg'));
        $this->assertFalse(FileServer::requiresLogin(Zone::Assets, 'imagenes/escudo.jpg'));
        $this->assertTrue(FileServer::requiresLogin(Zone::Assets, 'imagenes/eng.jpg'));
        $this->assertTrue(FileServer::requiresLogin(Zone::Assets, 'assets/img/firmas/02/firma_alcalde.png'));
        $this->assertTrue(FileServer::requiresLogin(Zone::Uploads, 'assets/img/perfil_ab12.png'));
        $this->assertTrue(FileServer::requiresLogin(Zone::Uploads, 'informacion/extractos/e.pdf'));
    }

    public function test_either_login_flow_counts_as_logged_in(): void
    {
        $this->assertTrue(FileServer::isLoggedIn(['login' => true]));
        $this->assertTrue(FileServer::isLoggedIn(['idusuario' => '7']));
        $this->assertFalse(FileServer::isLoggedIn(['tenant_id' => '01JBCD2V8Q4R7S9T1W3X5Y7Z9A']));
        $this->assertFalse(FileServer::isLoggedIn([]));
    }

    public function test_pdfs_and_images_are_shown_inline(): void
    {
        $headers = FileServer::headers('informacion/proyectos/temp/Acta Año.pdf', 'application/pdf', 10, false);

        $this->assertSame('application/pdf', $headers['Content-Type']);
        $this->assertSame('inline; filename="Acta A_o.pdf"; filename*=UTF-8\'\'Acta%20A%C3%B1o.pdf', $headers['Content-Disposition']);
        $this->assertSame('nosniff', $headers['X-Content-Type-Options']);
        $this->assertArrayNotHasKey('Content-Security-Policy', $headers);

        $this->assertStringContainsString('sandbox', FileServer::headers('assets/img/perfil_a.png', 'image/png', 1, false)['Content-Security-Policy']);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: bool}>
     */
    public static function downloads(): array
    {
        return [
            'html' => ['informacion/x.html', 'text/html', false],
            'svg' => ['informacion/x.svg', 'image/svg+xml', false],
            'spreadsheet' => ['archivos/x.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', false],
            'pdf asked as download' => ['informacion/x.pdf', 'application/pdf', true],
        ];
    }

    #[DataProvider('downloads')]
    public function test_other_types_are_always_downloaded_as_opaque_bytes(string $path, string $mimeType, bool $download): void
    {
        $headers = FileServer::headers($path, $mimeType, 1, $download);

        $this->assertSame('application/octet-stream', $headers['Content-Type']);
        $this->assertStringStartsWith('attachment;', $headers['Content-Disposition']);
        $this->assertStringContainsString('sandbox', $headers['Content-Security-Policy']);
    }

    public function test_quotes_cannot_break_out_of_the_file_name(): void
    {
        $headers = FileServer::headers('archivos/a"b\\c.pdf', 'application/pdf', 1, false);

        $this->assertStringStartsWith('inline; filename="a_b_c.pdf";', $headers['Content-Disposition']);
    }

    /**
     * @return array<string, array{0: string|null, 1: array{0: int, 1: int}|false|null}>
     */
    public static function ranges(): array
    {
        return [
            'no header' => [null, null],
            'from an offset' => ['bytes=100-', [100, 999]],
            'closed range' => ['bytes=0-99', [0, 99]],
            'end past the file' => ['bytes=900-5000', [900, 999]],
            'suffix' => ['bytes=-200', [800, 999]],
            'suffix longer than the file' => ['bytes=-5000', [0, 999]],
            'start past the file' => ['bytes=1000-', false],
            'reversed' => ['bytes=50-10', false],
            'several ranges' => ['bytes=0-1,5-6', null],
            'other unit' => ['items=0-1', null],
            'empty' => ['bytes=-', null],
        ];
    }

    /**
     * @param  array{0: int, 1: int}|false|null  $expected
     */
    #[DataProvider('ranges')]
    public function test_range_requests_resolve_to_inclusive_byte_offsets(?string $header, array|false|null $expected): void
    {
        $this->assertSame($expected, FileServer::range($header, 1000));
    }

    public function test_only_safe_types_are_shown_inline_and_a_download_never_is(): void
    {
        $this->assertTrue(FileServer::isInline('application/pdf'));
        $this->assertFalse(FileServer::isInline('text/html'));
        $this->assertStringStartsWith('attachment', FileServer::headers('/acta.pdf', 'application/pdf', 10, true)['Content-Disposition']);
        $this->assertStringStartsWith('inline', FileServer::headers('/acta.pdf', 'application/pdf', 10, false)['Content-Disposition']);
    }
}
