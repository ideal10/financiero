<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `menu:<option>`: the request runs under the permissions of that menu option
 * (`opciones.ruta_opcion`), left in `$_SESSION['permisos']` for
 * checkPermiso('r') without a route, the audit log (modulo, id_opcion) and the
 * signed-PDF token (modulo).
 *
 * Controllers declare it in their constructor (`$this->middleware('menu:…')`,
 * with only() when they serve several options), so it applies to their named
 * routes and to their automatic URLs alike. Before, the legacy router matched
 * the URL against every option by prefix and kept the previous request's
 * value when nothing matched, which every AJAX endpoint did.
 *
 * Without the session's option map (not logged in) nothing is touched, as
 * before; an option the tenant's menu does not have leaves no permissions.
 */
final class MenuOption
{
    public function handle(Request $request, Closure $next, string $option): Response
    {
        if (isset($_SESSION['opciones_permisos']) && is_array($_SESSION['opciones_permisos'])) {
            $_SESSION['permisos'] = $_SESSION['opciones_permisos'][$option] ?? null;
        }

        return $next($request);
    }
}
