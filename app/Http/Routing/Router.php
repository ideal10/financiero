<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Illuminate\Routing\Router as BaseRouter;

/**
 * Illuminate's router with routes matched as the legacy router matched them
 * (see LegacyRoute).
 */
final class Router extends BaseRouter
{
    public function newRoute($methods, $uri, $action)
    {
        return (new LegacyRoute($methods, $uri, $action))
            ->setRouter($this)
            ->setContainer($this->container);
    }
}
