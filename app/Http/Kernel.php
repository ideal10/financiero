<?php

declare(strict_types=1);

namespace App\Http;

use App\Foundation\Application;
use App\Http\Middleware\MenuOption;
use App\Http\Routing\Router;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * The HTTP kernel of the front controller (index.php), Laravel style: the
 * request goes through the global middleware, then the router (routes/ in the
 * `web` group, plus the fallback for the automatic URLs), and exceptions become
 * responses:
 *
 * - a validation failure answers 422 `{status: false, msg, errors}`, the shape
 *   the screens' Vue code already shows with Swal;
 * - a missing model or a 404 redirects to the home page, as every unknown URL
 *   always did (a static asset gets a plain 404);
 * - another HTTP exception (abort(403)) answers its status and message;
 * - anything else propagates, as before.
 *
 * The URL comes from `?url=`, which the rewrites in `.htaccess` and
 * `docker/Caddyfile` set to the path; `.php` is dropped from it.
 */
final class Kernel
{
    /** Request attribute holding the URL as `?url=` gave it. */
    public const string LEGACY_URL = 'legacy_url';

    /**
     * Middleware every request runs through.
     *
     * @var list<class-string>
     */
    public const array MIDDLEWARE = [];

    /**
     * @var array<string, list<class-string>>
     */
    public const array MIDDLEWARE_GROUPS = [
        'web' => [SubstituteBindings::class],
    ];

    /**
     * @var array<string, class-string>
     */
    public const array MIDDLEWARE_ALIASES = [
        'bindings' => SubstituteBindings::class,
        'menu' => MenuOption::class,
    ];

    public function __construct(private readonly Application $app)
    {
    }

    /**
     * Serves the current request of the front controller.
     */
    public static function handleLegacyUrl(string $url): void
    {
        $app = Application::configure(BASE_URL);
        $app->make(self::class)->handle(self::request($url))->send();
    }

    public function handle(Request $request): Response
    {
        $this->app->instance('request', $request);
        $this->app->alias('request', Request::class);

        try {
            return self::fromTheRoot((new Pipeline($this->app))
                ->send($request)
                ->through(self::MIDDLEWARE)
                ->then(fn (Request $request) => $this->app->make(Router::class)->dispatch($request)));
        } catch (Throwable $e) {
            return $this->render($request, $e);
        }
    }

    /**
     * Route::redirect() answers with the path as it is written in the routes, which the
     * browser would resolve against the folder of the old URL.
     */
    private static function fromTheRoot(Response $response): Response
    {
        if ($response instanceof RedirectResponse && preg_match('#^(/|[a-z][a-z0-9+.-]*:)#i', $response->getTargetUrl()) === 0) {
            $response->setTargetUrl(URL.'/'.$response->getTargetUrl());
        }

        return $response;
    }

    /**
     * @throws Throwable when the exception is not an HTTP one
     */
    public function render(Request $request, Throwable $e): Response
    {
        if ($e instanceof ValidationException) {
            return new JsonResponse([
                'status' => false,
                'msg' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }
        if ($e instanceof ModelNotFoundException || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 404)) {
            return self::notFound((string) $request->attributes->get(self::LEGACY_URL, $request->path()));
        }
        if ($e instanceof HttpExceptionInterface) {
            return new Response($e->getMessage(), $e->getStatusCode(), $e->getHeaders());
        }

        throw $e;
    }

    /**
     * What an unknown URL gets: 404 for a static asset (a redirect would send
     * the browser to the home page, whose controller resets the session's
     * module), else a redirect to the home page.
     */
    public static function notFound(string $url): Response
    {
        if (is_static_asset_path($url)) {
            return new Response('', 404);
        }

        return new RedirectResponse(URL.'/principal/inicio');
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
