<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Http\Controllers\Controller;
use App\Http\Kernel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The fallback route: URLs no route in routes/ matches, resolved by
 * LegacyFallback as the legacy router resolved them, so the automatic
 * `/<Folder>/<Class>/<method>/<params>` URLs the Vue and JS files call keep
 * working. Nothing found: 404 for a static asset, else the home page.
 */
final class FallbackAction
{
    public function __invoke(Request $request): Response
    {
        $url = (string) $request->attributes->get(Kernel::LEGACY_URL, '');
        $resolution = (new LegacyFallback(BASE_URL))->resolve($url);

        if ($resolution['outcome'] === 'asset404') {
            http_response_code(404);
            die();
        }
        if ($resolution['outcome'] === 'home') {
            header('location: '.URL.'/principal/inicio');
            die();
        }

        /** @var Controller $controller */
        $controller = new $resolution['class']();

        return $controller->dispatchLegacy($resolution['method'], $resolution['params'], $resolution['route']);
    }
}
