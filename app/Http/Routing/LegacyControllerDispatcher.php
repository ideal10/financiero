<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\Http\Controllers\Controller;
use Illuminate\Routing\ControllerDispatcher;
use Illuminate\Routing\Route;

/**
 * Calls a legacy controller without resolving the action's parameters from
 * the container: its actions take the `$params` string only, which
 * Controller::callAction() builds. Other actions (the fallback) are dispatched
 * as Illuminate does.
 */
final class LegacyControllerDispatcher extends ControllerDispatcher
{
    public function dispatch(Route $route, $controller, $method)
    {
        if ($controller instanceof Controller) {
            return $controller->callAction($method, $route->parameters());
        }

        return parent::dispatch($route, $controller, $method);
    }
}
