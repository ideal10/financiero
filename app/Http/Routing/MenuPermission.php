<?php

declare(strict_types=1);

namespace App\Http\Routing;

/**
 * Picks the menu option whose permissions a request runs under and leaves it
 * in `$_SESSION['permisos']`, as the block in the legacy router's dispatch()
 * and its validEqualRoute() did (kept as they were, quirks included: the last
 * character of the route is dropped only when it is a slash, every option is
 * cut to the route's length first, and a route matches an option that only
 * shares its parent path).
 */
final class MenuPermission
{
    /**
     * $route is the string the legacy router compared: the route name in lower
     * case with its trailing slash (`tesoreria/pagos/terceros/crear/`), or for
     * an automatic URL the URL followed by two slashes (LegacyFallback).
     */
    public static function apply(string $route): void
    {
        if (! isset($_SESSION['opciones_permisos'])) {
            return;
        }

        $arrPermits = $_SESSION['opciones_permisos'];
        $chars = str_split($route);
        $totalChars = count($chars);
        $chars[$totalChars - 1] = str_replace('/', '', $chars[$totalChars - 1]);
        $route = implode('', $chars);

        foreach (array_keys($arrPermits) as $option) {
            $arrOption = str_split((string) $option);
            $arrOption[$totalChars - 1] = str_replace('/', '', $arrOption[$totalChars - 1] ?? '');
            $option = implode('', $arrOption);
            if (self::validEqualRoute($route, $option, $arrPermits)) {
                break;
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $arrPermits
     */
    private static function validEqualRoute(string $route, string $option, mixed $arrPermits): bool
    {
        if ($route == $option) {
            $_SESSION['permisos'] = $arrPermits[$option] ?? null;

            return true;
        }

        $arrOption = explode('/', $option);
        unset($arrOption[count($arrOption) - 1]);
        $strOption = implode('/', $arrOption);

        $arrRoute = explode('/', $route);
        unset($arrRoute[count($arrRoute) - 1]);
        $strRoute = implode('/', $arrRoute);

        if ($strRoute == $strOption) {
            $_SESSION['permisos'] = array_first(is_array($arrPermits)
                ? array_filter($arrPermits, fn ($e) => str_contains((string) ($e['ruta'] ?? ''), $strRoute))
                : []);

            return true;
        }

        return false;
    }
}
