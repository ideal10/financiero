<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Routing;

use App\Http\Controllers\Controller;
use App\Http\Kernel;
use App\Http\Routing\LegacyFallback;
use App\Http\Routing\LegacyRoute;
use App\Http\Routing\LegacyRouteAction;
use App\Http\Routing\MenuPermission;
use App\Http\Routing\Router;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Holds illuminate/routing (routes/ plus the fallback) to what the legacy
 * router did with every known URL: tests/fixtures/routing/legacy-resolution.php
 * was recorded from Librerias/core/Router.php before it was removed (the named
 * routes, every controller method as an automatic URL, the menu options and
 * the URLs written in assets/js). For each URL it checks the outcome, the
 * controller and method, the `$params` string, the permission route and the
 * menu option left in `$_SESSION['permisos']`. Nothing is dispatched.
 */
final class LegacyParityTest extends TestCase
{
    /**
     * Helper classes that lived in Controladores/ but are not controllers: the
     * legacy router instantiated them for a URL naming them and failed with a
     * fatal error; now such a URL finds no controller. URLs recorded as
     * `class-missing` (a file declaring another class, so `new` failed) are
     * skipped for the same reason.
     */
    private const array NOT_CONTROLLERS = [
        'Controladores/GestionHumana/Traits/LiquidacionTrait.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasFiltro.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasOrdenar.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasReporte.php',
        'Controladores/Presupuesto/Reportes/Ejecuciones/EjecucionCuentasUtiles.php',
    ];

    #[RunInSeparateProcess]
    public function test_every_recorded_url_resolves_as_under_the_legacy_router(): void
    {
        $root = dirname(__DIR__, 4);
        chdir($root);
        require_once $root.'/Librerias/core/Autoload.php';
        if (! defined('BASE_URL')) {
            define('BASE_URL', $root);
        }

        $fixture = require $root.'/tests/fixtures/routing/legacy-resolution.php';
        $permissions = [];
        foreach ($fixture['permissions'] as $key) {
            $permissions[$key] = ['ruta' => $key];
        }

        $router = Kernel::router($root);
        $fallback = new LegacyFallback($root);
        $mismatches = [];

        foreach ($fixture['urls'] as $url => $expected) {
            $url = (string) $url;
            if ($expected['outcome'] === 'class-missing'
                || (isset($expected['file']) && in_array($expected['file'], self::NOT_CONTROLLERS, true))) {
                continue;
            }

            $actual = $this->resolve($router, $fallback, $url, $permissions);
            $expected = $this->comparable($expected);
            if ($actual !== $expected) {
                $mismatches[$url] = ['expected' => $expected, 'actual' => $actual];
            }
        }

        $this->assertSame([], array_slice($mismatches, 0, 25, true), count($mismatches).' URLs resolve differently');
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<string, mixed>
     */
    private function comparable(array $entry): array
    {
        return match ($entry['outcome']) {
            'controller' => [
                'outcome' => 'controller',
                'class' => self::classOf($entry['file']),
                'method' => strtolower($entry['method']),
                'params' => $entry['params'],
                'route' => $entry['permission_route'],
                'permisos' => $entry['permisos'],
            ],
            'redirect', 'redirect-php' => ['outcome' => $entry['outcome'], 'redirect' => $entry['redirect']],
            'constructor' => ['outcome' => 'constructor'],
            default => ['outcome' => $entry['outcome']],
        };
    }

    /**
     * @param  array<string, array{ruta: string}>  $permissions
     * @return array<string, mixed>
     */
    private function resolve(Router $router, LegacyFallback $fallback, string $url, array $permissions): array
    {
        $route = $router->getRoutes()->match(Kernel::request($url));

        if ($route->isFallback) {
            $resolution = $fallback->resolve($url);
            if ($resolution['outcome'] !== 'controller') {
                return ['outcome' => $resolution['outcome']];
            }
            [$class, $method, $params, $permissionRoute] = [$resolution['class'], $resolution['method'], $resolution['params'], $resolution['route']];
        } else {
            $this->assertInstanceOf(LegacyRoute::class, $route);
            [$class, $method] = explode('@', $route->getAction('uses'));
            if ($class === LegacyRouteAction::class) {
                return $route->getAction('redirect') !== null
                    ? ['outcome' => 'redirect', 'redirect' => $route->getAction('redirect')]
                    : ['outcome' => 'error'.$route->getAction('error')];
            }
            $params = $route->legacyParams($url);
            $permissionRoute = $route->legacyName();
        }

        if (! is_subclass_of($class, Controller::class)) {
            return ['outcome' => 'constructor'];
        }
        if (! self::instanceHasMethod($class, $method) || in_array(strtolower($method), ['callaction', 'middleware', 'getmiddleware', 'dispatchlegacy', 'legacypath'], true)) {
            return file_exists($method.'.php')
                ? ['outcome' => 'redirect-php', 'redirect' => $method]
                : ['outcome' => 'error3'];
        }

        $_SESSION['opciones_permisos'] = $permissions;
        $_SESSION['permisos'] = null;
        MenuPermission::apply($permissionRoute);

        return [
            'outcome' => 'controller',
            'class' => $class,
            'method' => strtolower($method),
            'params' => $params,
            'route' => $permissionRoute,
            'permisos' => $_SESSION['permisos']['ruta'] ?? null,
        ];
    }

    /**
     * method_exists() on an instance, as the router calls it: a parent's
     * private method counts (calling it then fails, as it did before).
     */
    private static function instanceHasMethod(string $class, string $method): bool
    {
        for ($current = $class; $current !== false; $current = get_parent_class($current)) {
            if (method_exists($current, $method)) {
                return true;
            }
        }

        return false;
    }

    private static function classOf(string $legacyFile): string
    {
        $relative = substr($legacyFile, strlen('Controladores/'), -4);

        return 'App\\Http\\Controllers\\'.str_replace('/', '\\', $relative).'Controller';
    }
}
