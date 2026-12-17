<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * A route of routes/ matched the way the legacy router's getRoute() matched a
 * named route, against the URL `?url=` gave (Kernel::LEGACY_URL):
 *
 * - the URL is lower-cased and `.php` dropped; it must start with the route
 *   name (`tesoreria/pagos/terceros/crear/`);
 * - a route without `{params?}` matches only the name itself;
 * - a route with it takes the rest of the original URL as `$params`, joined by
 *   commas, and matches only when name + params rebuilt with slashes equals the
 *   lower-cased URL. Kept quirks: params with capitals or commas do not match,
 *   a bare trailing slash (`…/crear/`) does not match, nor does a `$params`
 *   that empty() rejects (`0`). Those URLs go to the fallback, as before.
 *
 * Without that attribute (or for the fallback route) Illuminate matches as usual.
 */
final class LegacyRoute extends Route
{
    public function matches(Request $request, $includingMethod = true)
    {
        $url = $request->attributes->get(Kernel::LEGACY_URL);
        if ($this->isFallback || ! is_string($url)) {
            return parent::matches($request, $includingMethod);
        }

        $normalized = str_replace('.php', '', strtolower($url)).'/';
        $name = $this->legacyName();
        if (! str_starts_with($normalized, $name)) {
            return false;
        }
        $params = $this->legacyParams($url);
        $route = $name.(! empty($params) ? implode('/', explode(',', $params)).'/' : '');

        return $route === $normalized;
    }

    /**
     * The route name as the legacy router keyed it: lower case, trailing
     * slash. It is also the route the menu permission is looked up with.
     */
    public function legacyName(): string
    {
        return strtolower(trim((string) preg_replace('#\{params\?\}$#', '', $this->uri()), '/')).'/';
    }

    public function takesParams(): bool
    {
        return str_ends_with($this->uri(), '{params?}');
    }

    /**
     * The `$params` the action gets: the URL segments after the route name,
     * joined by commas, or an empty array for a route without `{params?}`
     * (the legacy getParams() and setRoute()).
     *
     * @return string|array{}
     */
    public function legacyParams(string $url): string|array
    {
        if (! $this->takesParams()) {
            return [];
        }
        $nameSegments = array_filter(explode('/', $this->legacyName()), fn ($e) => $e != '');

        return implode(',', array_slice(explode('/', str_replace('.php', '', $url)), count($nameSegments)));
    }
}
