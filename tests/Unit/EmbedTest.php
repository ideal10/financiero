<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\Embed;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class EmbedTest extends TestCase
{
    public function test_error_content_shows_the_heading_message_and_retry_button(): void
    {
        $html = Embed::errorContent('No se pudo conectar con AMS', 'Intenta nuevamente.');

        $this->assertStringContainsString('<h2 class="text-danger m-0 mb-2">No se pudo conectar con AMS</h2>', $html);
        $this->assertStringContainsString('<p class="mb-3">Intenta nuevamente.</p>', $html);
        $this->assertStringContainsString('onclick="window.location.reload()">Reintentar</button>', $html);
    }

    public function test_error_content_is_a_content_box_fragment(): void
    {
        $html = Embed::errorContent('Error', 'Mensaje');

        $this->assertStringNotContainsString('<html', $html);
        $this->assertStringNotContainsString('<body', $html);
        $this->assertStringContainsString('shadow border-radius bg-white', $html);
    }

    public function test_error_content_escapes_the_heading_and_message(): void
    {
        $html = Embed::errorContent('<script>alert(1)</script>', 'Tom & "Jerry" \'s');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('Tom &amp; &quot;Jerry&quot; &#039;s', $html);
    }

    /**
     * The page takes its sidebar and header from the shared legacy templates
     * (stubbed here, since they read the session and the database), so
     * interface changes reach AMS pages without editing them.
     */
    #[RunInSeparateProcess]
    public function test_the_page_uses_the_shared_interface_templates(): void
    {
        eval('function getTemplateLegacy(string $name, $data = ""): void { echo "[{$name}:{$data["modulo"]}]"; }');

        ob_start();
        (new ReflectionMethod(Embed::class, 'renderPage'))->invoke(null, 'teso', 'Título', '<p id="content"></p>', '<script id="page-script"></script>');
        $html = (string) ob_get_clean();

        $sidebar = strpos($html, '[legacySidebar:teso]');
        $header = strpos($html, '[legacyHeader:teso]');
        $content = strpos($html, '<p id="content"></p>');
        $this->assertNotFalse($sidebar);
        $this->assertNotFalse($header);
        $this->assertNotFalse($content);
        $this->assertTrue($sidebar < $header && $header < $content);
        $this->assertStringContainsString('css/style.css', $html);
        // A phone draws the page, and the AMS screen in it, at its own width.
        $this->assertStringContainsString('<meta name="viewport" content="width=device-width, initial-scale=1">', $html);
        $this->assertStringContainsString('<script id="page-script"></script>', $html);
        $this->assertStringNotContainsString('barra_imagenes', $html);
        $this->assertStringNotContainsString('menu_desplegable', $html);
    }

    public function test_the_page_allows_the_images_the_styles_of_the_menu_draw(): void
    {
        $policy = (new ReflectionMethod(Embed::class, 'contentSecurityPolicy'))->invoke(null, 'https://tenant.ams.test');

        $this->assertSame("default-src 'self' 'unsafe-inline' 'unsafe-eval' https://tenant.ams.test; img-src 'self' data: https://tenant.ams.test", $policy);
    }

    public function test_the_host_script_is_configured_with_ams_origin_and_every_hosted_module(): void
    {
        $_SERVER['HTTP_HOST'] = 'demo.test';
        $_SERVER['SCRIPT_NAME'] = '/ams-treasury.php';
        $_SERVER['HTTPS'] = 'on';

        $script = (new ReflectionMethod(Embed::class, 'hostScript'))->invoke(null, 'teso', 'https://tenant.ams.test', 'treasury');

        $this->assertStringContainsString('"amsOrigin":"https://tenant.ams.test"', $script);
        $this->assertStringContainsString('"module":"treasury"', $script);
        $this->assertStringContainsString('"treasury":"https://demo.test/ams-treasury"', $script);
        $this->assertStringContainsString('"administration":"https://demo.test/ams-administration"', $script);
        $this->assertStringContainsString('"principal":"https://demo.test/teso-principal"', $script);
        $this->assertStringContainsString('src="ams/embed-host.js?', $script);
    }

    public function test_a_new_window_opens_the_cover_of_the_module_only_where_the_screens_are_menu_options(): void
    {
        $_SERVER['HTTP_HOST'] = 'demo.test';
        $_SERVER['SCRIPT_NAME'] = '/ams-treasury.php';
        $_SERVER['HTTPS'] = 'on';
        $script = new ReflectionMethod(Embed::class, 'hostScript');

        $this->assertStringContainsString('"newWindow":"https://demo.test/ams-treasury"', $script->invoke(null, 'teso', 'https://tenant.ams.test', 'treasury'));
        $this->assertStringContainsString('"newWindow":"https://demo.test/meci-principal"', $script->invoke(null, 'meci', 'https://tenant.ams.test', 'mipg'));
        $this->assertStringContainsString('"newWindow":"https://demo.test/para-principal"', $script->invoke(null, 'para', 'https://tenant.ams.test', 'mipg'));
        $this->assertStringContainsString('"newWindow":"https://demo.test/hum-principal"', $script->invoke(null, 'hum', 'https://tenant.ams.test', null));
    }

    public function test_a_page_that_keeps_its_own_url_has_no_module_in_the_host_script(): void
    {
        $_SERVER['HTTP_HOST'] = 'demo.test';
        $_SERVER['SCRIPT_NAME'] = '/hum-ams-raw_planillas.php';

        $script = (new ReflectionMethod(Embed::class, 'hostScript'))->invoke(null, 'hum', 'https://tenant.ams.test', null);

        $this->assertStringContainsString('"module":null', $script);
    }

    #[RunInSeparateProcess]
    public function test_the_page_resolves_relative_assets_against_the_app_root(): void
    {
        eval('function getTemplateLegacy(string $name, $data = ""): void {}');
        $_SERVER['HTTP_HOST'] = 'demo.test';
        $_SERVER['SCRIPT_NAME'] = '/financiero/ams-treasury.php';

        ob_start();
        (new ReflectionMethod(Embed::class, 'renderPage'))->invoke(null, 'teso', 'Título', '', '');
        $html = (string) ob_get_clean();

        $this->assertMatchesRegularExpression('~<base href="https?://demo\.test/financiero/">~', $html);
    }

    public function test_query_parameters_are_encoded_and_empty_ones_are_omitted(): void
    {
        $queryParams = new ReflectionMethod(Embed::class, 'queryParams');

        $this->assertSame('', $queryParams->invoke(null, []));
        $this->assertSame('?search=a+b&page=2', $queryParams->invoke(null, ['search' => 'a b', 'page' => 2]));
        $this->assertSame('?filter%5Bstatus%5D=open', $queryParams->invoke(null, ['filter' => ['status' => 'open']]));
    }
}
