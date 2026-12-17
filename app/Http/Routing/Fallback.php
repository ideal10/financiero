<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Foundation\Application;
use App\Http\Controllers\Controller;
use App\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\MiddlewareNameResolver;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\HttpFoundation\Response;

/**
 * The fallback route: a URL no route of routes/ matches is resolved segment by
 * segment under app/Http/Controllers, so the automatic
 * `/<Folder>/<Class>/<method>/<arg>/<arg>` URLs the Vue and JS files call keep
 * working. The first segment naming a `<Segment>Controller.php` (first letter
 * upper-cased, `.php` dropped, any case for the folders) picks the controller,
 * the next one the method, and the rest are the method's arguments in order;
 * class-typed parameters are resolved from the container.
 *
 * Only public methods the concrete controller declares can be called (not the
 * base Controller's, Illuminate's, magic or static ones). The controller's own
 * middleware runs as for a named route. Nothing found: Kernel::notFound().
 */
final class Fallback
{
    public function __construct(private readonly Application $app)
    {
    }

    public function __invoke(Request $request): Response
    {
        $url = (string) $request->attributes->get(Kernel::LEGACY_URL, $request->path());
        $target = $this->resolve($url);
        if ($target === null) {
            return Kernel::notFound($url);
        }

        [$class, $method, $segments] = $target;
        /** @var Controller $controller */
        $controller = $this->app->make($class);
        $arguments = $this->arguments(new ReflectionMethod($controller, $method), $segments);
        if ($arguments === null) {
            return Kernel::notFound($url);
        }

        /** @var Router $router */
        $router = $this->app->make('router');

        return (new Pipeline($this->app))
            ->send($request)
            ->through($this->middleware($controller, $method, $router))
            ->then(fn (Request $request) => $router->prepareResponse($request, $controller->callAction($method, $arguments)));
    }

    /**
     * @return array{class-string<Controller>, string, list<string>}|null
     */
    public function resolve(string $url): ?array
    {
        $segments = array_values(array_filter(
            explode('/', str_replace('.php', '', $url)),
            fn (string $segment): bool => $segment !== '',
        ));
        $folder = 'app/Http/Controllers/';
        $namespace = 'App\\Http\\Controllers\\';

        foreach ($segments as $i => $segment) {
            $name = ucwords($segment);
            if (is_file($this->app->basePath($folder.$name.'Controller.php'))) {
                $class = $namespace.$name.'Controller';
                $method = isset($segments[$i + 1]) ? $this->callableMethod($class, $segments[$i + 1]) : null;

                return $method === null ? null : [$class, $method, array_slice($segments, $i + 2)];
            }
            $folder .= $name.'/';
            $namespace .= $name.'\\';
        }

        return null;
    }

    /**
     * The method's real name when a URL may call it.
     */
    private function callableMethod(string $class, string $method): ?string
    {
        if (! is_subclass_of($class, Controller::class) || ! method_exists($class, $method) || str_starts_with($method, '__')) {
            return null;
        }
        $reflection = new ReflectionMethod($class, $method);
        $declaring = $reflection->getDeclaringClass()->getName();
        if (! $reflection->isPublic() || $reflection->isStatic() || ! is_subclass_of($declaring, Controller::class)) {
            return null;
        }

        return $reflection->getName();
    }

    /**
     * The URL segments mapped onto the method's parameters in order; a
     * class-typed parameter comes from the container. A missing segment takes
     * the default, else `''` when the parameter accepts a string. Null when a
     * required parameter cannot be filled.
     *
     * @param  list<string>  $segments
     * @return list<mixed>|null
     */
    private function arguments(ReflectionMethod $method, array $segments): ?array
    {
        $arguments = [];
        foreach ($method->getParameters() as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
                $arguments[] = $this->app->make($type->getName());

                continue;
            }
            if ($segments !== []) {
                $arguments[] = array_shift($segments);

                continue;
            }
            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();

                continue;
            }
            if ($type === null || ($type instanceof ReflectionNamedType && in_array($type->getName(), ['string', 'mixed'], true))) {
                $arguments[] = '';

                continue;
            }

            return null;
        }

        return $arguments;
    }

    /**
     * @return list<mixed>
     */
    private function middleware(Controller $controller, string $method, Router $router): array
    {
        $middleware = [];
        foreach ($controller->getMiddleware() as $entry) {
            $options = $entry['options'] ?? [];
            if ((isset($options['only']) && ! in_array($method, (array) $options['only'], true))
                || (isset($options['except']) && in_array($method, (array) $options['except'], true))) {
                continue;
            }
            $resolved = MiddlewareNameResolver::resolve($entry['middleware'], $router->getMiddleware(), $router->getMiddlewareGroups());
            foreach ((array) $resolved as $name) {
                $middleware[] = $name;
            }
        }

        return $middleware;
    }
}
