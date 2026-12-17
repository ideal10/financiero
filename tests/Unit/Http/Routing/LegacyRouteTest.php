<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Http\Kernel;
use App\Http\Routing\LegacyRoute;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LegacyRouteTest extends TestCase
{
    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function urlsForARouteWithParams(): iterable
    {
        yield 'the name alone' => ['tesoreria/pagos/terceros/crear', true];
        yield 'with params' => ['tesoreria/pagos/terceros/crear/15/abc', true];
        yield 'the name in capitals' => ['TESORERIA/Pagos/terceros/crear/15', true];
        yield 'with .php in a segment' => ['tesoreria/pagos/terceros/crear.php/15', true];
        yield 'params with a trailing slash' => ['tesoreria/pagos/terceros/crear/15/', true];
        yield 'a bare trailing slash' => ['tesoreria/pagos/terceros/crear/', false];
        yield 'params in capitals' => ['tesoreria/pagos/terceros/crear/15/ABC', false];
        yield 'params with a comma' => ['tesoreria/pagos/terceros/crear/1,2', false];
        yield 'params that empty() rejects' => ['tesoreria/pagos/terceros/crear/0', false];
        yield 'another route' => ['tesoreria/pagos/terceros/buscar', false];
        yield 'a longer first segment' => ['tesoreria/pagos/terceros/crearx', false];
    }

    #[DataProvider('urlsForARouteWithParams')]
    public function test_a_route_with_params_matches_as_the_legacy_router_did(string $url, bool $matches): void
    {
        $route = new LegacyRoute(['GET', 'POST'], 'tesoreria/pagos/terceros/crear/{params?}', []);

        $this->assertSame($matches, $route->matches($this->request($url)));
    }

    public function test_a_route_without_params_matches_only_its_name(): void
    {
        $route = new LegacyRoute(['GET'], 'auth/login', []);

        $this->assertTrue($route->matches($this->request('auth/login')));
        $this->assertTrue($route->matches($this->request('AUTH/Login')));
        $this->assertFalse($route->matches($this->request('auth/login/')));
        $this->assertFalse($route->matches($this->request('auth/login/15')));
    }

    public function test_the_params_are_the_url_segments_after_the_name_joined_by_commas(): void
    {
        $route = new LegacyRoute(['GET'], 'tesoreria/pagos/terceros/crear/{params?}', []);

        $this->assertSame('15,abc', $route->legacyParams('Tesoreria/Pagos/Terceros/Crear/15/abc'));
        $this->assertSame('15,', $route->legacyParams('tesoreria/pagos/terceros/crear/15/'));
        $this->assertSame('', $route->legacyParams('tesoreria/pagos/terceros/crear'));
        $this->assertSame('tesoreria/pagos/terceros/crear/', $route->legacyName());
    }

    public function test_a_route_without_params_passes_an_empty_array(): void
    {
        $route = new LegacyRoute(['GET'], 'auth/login', []);

        $this->assertSame([], $route->legacyParams('auth/login'));
        $this->assertSame('auth/login/', $route->legacyName());
    }

    private function request(string $url): Request
    {
        $request = Request::create('/');
        $request->attributes->set(Kernel::LEGACY_URL, $url);

        return $request;
    }
}
