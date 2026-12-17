<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Foundation\Application;
use Illuminate\Container\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The helpers read $_SERVER, which each case sets and restores.
 */
final class HelpersTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        unset($_SERVER['HTTP_HOST'], $_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    #[RunInSeparateProcess]
    public function test_env_returns_the_value_or_the_default(): void
    {
        putenv('FINANCIERO_HELPERS_TEST=set');

        $this->assertSame('set', env('FINANCIERO_HELPERS_TEST'));
        $this->assertNull(env('FINANCIERO_HELPERS_TEST_MISSING'));
        $this->assertSame('fallback', env('FINANCIERO_HELPERS_TEST_MISSING', 'fallback'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function hosts(): array
    {
        return [
            'subdomain' => ['demo.example.com', 'demo'],
            'subdomain and port' => ['demo.localhost:8085', 'demo'],
            'bare host and port' => ['localhost:8085', 'localhost'],
            'bare host' => ['localhost', 'localhost'],
        ];
    }

    #[DataProvider('hosts')]
    public function test_current_subdomain_is_the_first_host_label(string $host, string $expected): void
    {
        $_SERVER['HTTP_HOST'] = $host;

        $this->assertSame($expected, current_subdomain());
    }

    public function test_current_subdomain_is_empty_without_a_request_host(): void
    {
        $this->assertSame('', current_subdomain());
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function schemes(): array
    {
        return [
            'apache, plain http' => [[], 'http'],
            'frankenphp, plain http' => [['HTTPS' => ''], 'http'],
            'iis, plain http' => [['HTTPS' => 'off'], 'http'],
            'tls' => [['HTTPS' => 'on'], 'https'],
            'tls ended at a proxy' => [['HTTP_X_FORWARDED_PROTO' => 'https'], 'https'],
            'proxy over http' => [['HTTP_X_FORWARDED_PROTO' => 'http'], 'http'],
        ];
    }

    /**
     * @param  array<string, string>  $server
     */
    #[DataProvider('schemes')]
    public function test_request_scheme(array $server, string $expected): void
    {
        $_SERVER = [...$_SERVER, ...$server];

        $this->assertSame($expected, request_scheme());
    }

    public function test_bearer_token_reads_the_authorization_header(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer abc123';

        $this->assertSame('abc123', bearer_token());
    }

    public function test_bearer_token_falls_back_to_the_apache_redirect_header(): void
    {
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] = 'Bearer abc123';

        $this->assertSame('abc123', bearer_token());
    }

    public function test_bearer_token_is_null_for_other_schemes_or_no_header(): void
    {
        $this->assertNull(bearer_token());

        $_SERVER['HTTP_AUTHORIZATION'] = 'Basic dXNlcjpwYXNz';
        $this->assertNull(bearer_token());
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function assetPaths(): array
    {
        return [
            'missing legacy image' => ['imagenes/reflejar.png', true],
            'upper-case extension' => ['imagenes/LOGO.PNG', true],
            'versioned script' => ['assets/js/inicio.js?v=123', true],
            'stylesheet' => ['css/style.css', true],
            'font' => ['assets/fonts/roboto.woff2', true],
            'legacy page' => ['cont-reflejardocsccpet.php', false],
            'legacy page without extension' => ['cont-reflejardocsccpet', false],
            'mvc route' => ['contabilidad/herramientas/reflejar/egreso-nomina/ver/7160', false],
            'empty path' => ['', false],
        ];
    }

    #[DataProvider('assetPaths')]
    public function test_is_static_asset_path_matches_only_file_paths(string $path, bool $expected): void
    {
        $this->assertSame($expected, is_static_asset_path($path));
    }

    public function test_abort_throws_the_http_exception_the_kernel_answers(): void
    {
        try {
            abort(403, 'Sin permiso', ['X-Reason' => 'menu']);
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertSame('Sin permiso', $e->getMessage());
            $this->assertSame(['X-Reason' => 'menu'], $e->getHeaders());
        }

        $this->expectException(NotFoundHttpException::class);
        abort(404);
    }

    public function test_app_and_base_path_read_the_global_container(): void
    {
        $app = new Application('/srv/app');

        $this->assertSame($app, app());
        $this->assertSame('/srv/app', base_path());
        $this->assertSame('/srv/app/lang/es', base_path('/lang/es'));
        $this->assertSame($app, app('app'));
        Container::setInstance(null);
    }
}
