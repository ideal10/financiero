<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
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
 * An option the tenant's menu does not have leaves no permissions.
 *
 * Without a logged-in user (the session expired, or a deployment removed it,
 * while the page stayed open) the request stops here: a page goes to the
 * login and a call of the screen's script is told the session ended. It used
 * to reach the controller, which answered that the user had no permission.
 */
final class MenuOption
{
    public const string SESSION_ENDED = 'Su sesión se cerró. Recargue la página e inicie sesión de nuevo; lo que no haya guardado se pierde.';

    public function handle(Request $request, Closure $next, string $option): Response
    {
        if (empty($_SESSION['login']) && ! isset($_SESSION['opciones_permisos'])) {
            return self::opensPage($request)
                ? new RedirectResponse(URL)
                : new JsonResponse(['status' => false, 'msg' => self::SESSION_ENDED], 401, [], JSON_UNESCAPED_UNICODE);
        }

        if (isset($_SESSION['opciones_permisos']) && is_array($_SESSION['opciones_permisos'])) {
            $_SESSION['permisos'] = $_SESSION['opciones_permisos'][$option] ?? null;
        }

        return $next($request);
    }

    /**
     * Whether the browser is opening a page (a link, or a form sent to a new
     * window for a PDF) and not a script asking for data. Browsers without
     * the header are told apart by the method.
     */
    private static function opensPage(Request $request): bool
    {
        $destination = $request->headers->get('Sec-Fetch-Dest');

        return $destination === null ? $request->isMethod('GET') : $destination !== 'empty';
    }
}
