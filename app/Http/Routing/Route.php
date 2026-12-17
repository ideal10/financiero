<?php

declare(strict_types=1);

namespace App\Http\Routing;

use Illuminate\Routing\Route as IlluminateRoute;
use Symfony\Component\Routing\CompiledRoute;

/**
 * A route whose fixed segments match in any letter case: menu options stored
 * in every tenant's `opciones` table and old links write the same URL in
 * different cases. Parameter values keep the case of the URL.
 */
final class Route extends IlluminateRoute
{
    protected function compileRoute()
    {
        if (! $this->compiled) {
            $compiled = $this->toSymfonyRoute()->compile();
            $this->compiled = new CompiledRoute(
                $compiled->getStaticPrefix(),
                $compiled->getRegex().'i',
                $compiled->getTokens(),
                $compiled->getPathVariables(),
                $compiled->getHostRegex(),
                $compiled->getHostTokens(),
                $compiled->getHostVariables(),
                $compiled->getVariables(),
            );
        }

        return $this->compiled;
    }
}
