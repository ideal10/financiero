<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Kernel;
use App\Http\Routing\Fallback;
use App\Http\Routing\Router;
use Illuminate\Contracts\Events\Dispatcher as DispatcherContract;
use Illuminate\Contracts\Routing\Registrar;
use Illuminate\Contracts\Routing\UrlGenerator as UrlGeneratorContract;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\CallableDispatcher;
use Illuminate\Routing\Contracts\CallableDispatcher as CallableDispatcherContract;
use Illuminate\Routing\Contracts\ControllerDispatcher as ControllerDispatcherContract;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Routing\Router as IlluminateRouter;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * The router, the URL generator and the routes: every file of routes/ is
 * loaded inside the `web` middleware group (route model binding), then the
 * fallback route that resolves the automatic `/<Folder>/<Class>/<method>`
 * URLs (App\Http\Routing\Fallback).
 */
final class RouteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('events', fn ($app) => new Dispatcher($app));
        $this->app->alias('events', DispatcherContract::class);

        $this->app->singleton('router', fn ($app) => new Router($app->make('events'), $app));
        $this->app->alias('router', Router::class);
        $this->app->alias('router', IlluminateRouter::class);
        $this->app->alias('router', Registrar::class);

        $this->app->singleton(CallableDispatcherContract::class, fn ($app) => new CallableDispatcher($app));
        $this->app->singleton(ControllerDispatcherContract::class, fn ($app) => new ControllerDispatcher($app));

        $this->app->singleton('url', function ($app): UrlGenerator {
            $request = $app->bound('request') ? $app->make('request') : Request::capture();
            $url = new UrlGenerator($app->make('router')->getRoutes(), $request);
            if (defined('URL')) {
                $url->forceRootUrl(URL);
            }

            return $url;
        });
        $this->app->alias('url', UrlGeneratorContract::class);
        $this->app->alias('url', UrlGenerator::class);
    }

    public function boot(): void
    {
        Facade::setFacadeApplication($this->app);
        Facade::clearResolvedInstances();

        /** @var Router $router */
        $router = $this->app->make('router');
        foreach (Kernel::MIDDLEWARE_ALIASES as $alias => $middleware) {
            $router->aliasMiddleware($alias, $middleware);
        }
        foreach (Kernel::MIDDLEWARE_GROUPS as $group => $middleware) {
            $router->middlewareGroup($group, $middleware);
        }

        Route::middleware('web')->group(function (): void {
            foreach (glob($this->app->basePath('routes/*.php')) ?: [] as $file) {
                require $file;
            }
        });

        // Router::fallback() takes GET only; the automatic URLs take any method.
        $router->any('{fallbackPlaceholder}', Fallback::class)
            ->where('fallbackPlaceholder', '.*')
            ->fallback();
        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }
}
