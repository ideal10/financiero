<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Illuminate\Routing\Router as BaseRouter;

/**
 * Illuminate's router with case-insensitive routes (see Route).
 */
final class Router extends BaseRouter
{
    public function newRoute($methods, $uri, $action)
    {
        return (new Route($methods, $uri, $action))
            ->setRouter($this)
            ->setContainer($this->container);
    }
}
