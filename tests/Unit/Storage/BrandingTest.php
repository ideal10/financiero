<?php

declare(strict_types=1);

namespace Tests\Unit\Storage;

use App\Storage;
use App\Storage\Branding;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Each case runs in its own process: they change the process environment
 * and the session. Tenancy is off, so the assets zone is the (faked) app
 * root, as on the legacy clones.
 */
final class BrandingTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        putenv('TENANCY_ENABLED=false');
        $_ENV['TENANCY_ENABLED'] = $_SERVER['TENANCY_ENABLED'] = 'false';
        $_SESSION = [];
        $this->root = Storage::fake();
        ini_set('error_log', '/dev/null');
    }

    #[RunInSeparateProcess]
    public function test_the_domain_code_logo_wins_over_the_plain_one(): void
    {
        Storage::assets()->put('imagenes/escudo.jpg', 'plain');
        Storage::assets()->put('assets/img/logos/escudo02.jpg', 'domain');
        $_SESSION['codigo_dominio'] = '02';

        $this->assertSame('domain', file_get_contents(Branding::logoPath()));
    }

    #[RunInSeparateProcess]
    public function test_the_plain_logo_is_used_without_a_domain_logo(): void
    {
        Storage::assets()->put('imagenes/escudo.jpg', 'plain');
        $_SESSION['codigo_dominio'] = '02';

        $this->assertSame('plain', file_get_contents(Branding::logoPath()));
    }

    #[RunInSeparateProcess]
    public function test_a_domain_code_cannot_leave_the_logo_folder(): void
    {
        Storage::assets()->put('imagenes/escudo.jpg', 'plain');
        $_SESSION['codigo_dominio'] = '../../.env';

        $this->assertSame('plain', file_get_contents(Branding::logoPath()));
    }

    #[RunInSeparateProcess]
    public function test_a_missing_image_falls_back_to_the_app_root_path(): void
    {
        $this->assertSame(Storage::repoPath('imagenes/eng.jpg'), Branding::path('imagenes/eng.jpg'));
    }

    #[RunInSeparateProcess]
    public function test_signatures_come_from_the_domain_folder_first(): void
    {
        Storage::assets()->put('imagenes/firma.png', 'plain');
        Storage::assets()->put('assets/img/firmas/02/firma.png', 'domain');

        $this->assertSame('plain', file_get_contents(Branding::signaturePath('firma.png')));

        $_SESSION['codigo_dominio'] = '02';
        $this->assertSame('domain', file_get_contents(Branding::signaturePath('../firma.png')));
    }

    #[RunInSeparateProcess]
    public function test_the_logo_url_points_at_the_stored_logo(): void
    {
        $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);
        Storage::assets()->put('assets/img/logos/escudo02.jpg', 'domain');
        $_SESSION['codigo_dominio'] = '02';

        $this->assertSame('/file.php?z=assets&p=assets%2Fimg%2Flogos%2Fescudo02.jpg', Branding::logoUrl());

        $_SESSION['codigo_dominio'] = '03';
        $this->assertSame('/file.php?z=assets&p=imagenes%2Fescudo.jpg', Branding::logoUrl());
    }
}
