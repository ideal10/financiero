<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Routing\FallbackAction;
use App\Http\Routing\LegacyControllerDispatcher;
use App\Http\Routing\Router;
use Illuminate\Container\Container;
use Illuminate\Routing\Contracts\ControllerDispatcher;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;

/**
 * The front controller's router (index.php): illuminate/routing over the
 * route files in routes/, with a fallback that resolves the automatic URLs as
 * the legacy router did (Routing\LegacyFallback).
 *
 * The URL comes from `?url=`, which the rewrites in `.htaccess` and
 * `docker/Caddyfile` set to the path; `.php` is dropped from it before matching,
 * as the legacy router dropped it.
 */
final class Kernel
{
    /** Request attribute holding the URL as `?url=` gave it. */
    public const string LEGACY_URL = 'legacy_url';

    public static function handle(string $url): void
    {
        $router = self::router(BASE_URL);
        $request = self::request($url);
        Container::getInstance()->instance(Request::class, $request);
        Container::getInstance()->alias(Request::class, 'request');
        $router->dispatch($request)->send();
    }

    /**
     * A router with every route file of $basePath/routes and the fallback.
     */
    public static function router(string $basePath): Router
    {
        $container = new Container();
        Container::setInstance($container);
        $router = new Router(new Dispatcher($container), $container);
        $container->instance('router', $router);
        $container->singleton(ControllerDispatcher::class, fn ($c) => new LegacyControllerDispatcher($c));
        Facade::setFacadeApplication($container);
        Facade::clearResolvedInstances();

        foreach (glob($basePath.'/routes/*.php') ?: [] as $file) {
            require $file;
        }
        // Router::fallback() takes GET only; the legacy router took any method.
        $router->any('{fallbackPlaceholder}', FallbackAction::class)
            ->where('fallbackPlaceholder', '.*')
            ->fallback();

        return $router;
    }

    /**
     * The current request, with its path taken from the legacy `?url=` value.
     */
    public static function request(string $url): Request
    {
        $request = Request::capture();
        $path = str_replace('.php', '', $url);
        $request->server->set('REQUEST_URI', '/'.implode('/', array_map('rawurlencode', explode('/', $path))));
        $request->attributes->set(self::LEGACY_URL, $url);

        return $request;
    }
}
