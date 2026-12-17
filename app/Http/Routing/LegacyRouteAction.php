<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Illuminate\Container\Container;
use Illuminate\Routing\Route;

/**
 * The routes of routes/ that do not reach a controller, as the legacy router
 * handled them: a `redirect` action sends the browser to that path of the
 * application, an `error` action raises that legacy error (getError(2) for a
 * route whose controller does not exist).
 */
final class LegacyRouteAction
{
    public function __invoke(): never
    {
        $route = Container::getInstance()->make(Route::class);

        $redirect = $route->getAction('redirect');
        if (is_string($redirect) && $redirect !== '') {
            header('location: '.URL.'/'.$redirect);
            die();
        }

        getError((int) $route->getAction('error'));
        die();
    }
}
