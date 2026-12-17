<?php

// No strict_types: the actions are called from here and must get the same
// type coercion the legacy (non-strict) router gave them.

namespace App\Http\Controllers;

use App\Http\Kernel;
use App\Http\Routing\LegacyOutputResponse;
use App\Http\Routing\LegacyRoute;
use App\Http\Routing\MenuPermission;
use Illuminate\Container\Container;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Routing\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base of the controllers moved from `Controladores/`. It keeps what the legacy
 * `Controllers` class and `Librerias/core/Router.php` did for them, so their
 * bodies run unchanged under illuminate/routing:
 *
 * - `$this->view` (a `Views`) and `$this->model` (the `Modelos/` class named
 *   after the controller, when its file exists), set up by load();
 * - the call itself (dispatchLegacy()): load(), then a missing method forwards
 *   to `<method>.php` when that page exists, else getError(3); otherwise the
 *   menu permission of the route (`$_SESSION['permisos']`), then the method
 *   with the legacy `$params` (the URL segments after the route, joined by
 *   commas).
 *
 * Controllers write their own output and usually die(); whatever they print is
 * the response, so the Response returned here sends nothing more.
 *
 * It declares no `requirePermission`, `respond` or other name the controllers
 * declare privately.
 */
abstract class Controller extends BaseController
{
    /** Methods of this class and Illuminate's that the legacy router did not offer as actions. */
    private const array NOT_ACTIONS = ['callaction', 'middleware', 'getmiddleware', 'dispatchlegacy', 'legacypath'];

    protected $model;

    protected $view;

    private $modelFile;

    public function __construct()
    {
        $this->view = new \Views();
    }

    /**
     * Illuminate's entry point: the legacy `$params` and the permission route
     * come from the matched LegacyRoute and the URL `?url=` gave.
     *
     * @param  string  $method
     * @param  array<string, mixed>  $parameters
     */
    public function callAction($method, $parameters): Response
    {
        $container = Container::getInstance();
        /** @var LegacyRoute $route */
        $route = $container->make(Route::class);
        $url = (string) $container->make('router')->getCurrentRequest()->attributes->get(Kernel::LEGACY_URL, '');

        return $this->dispatchLegacy($method, $route->legacyParams($url), $route->legacyName());
    }

    /**
     * Runs $method as `Librerias/core/Router.php` dispatch() did once it had
     * built the controller: load(), then the method if it exists (else a
     * redirect to `<method>.php` when that page exists, else getError(3)),
     * after leaving the menu permission of the route in the session.
     *
     * @param  string|array{}  $params
     */
    public function dispatchLegacy(string $method, string|array $params, string $permissionRoute): Response
    {
        $this->load();
        if (! method_exists($this, $method) || in_array(strtolower($method), self::NOT_ACTIONS, true)) {
            if (file_exists($method.'.php')) {
                header('location: '.URL.'/'.$method);
                die();
            }
            getError(3);
        }

        MenuPermission::apply($permissionRoute);
        $this->{$method}($params);

        return new LegacyOutputResponse();
    }

    /**
     * Points the view and the model at the folders the controller's old path
     * gave: `Controladores/A/B/X.php` meant `Vistas/A/B` and
     * `Modelos/A/B/XModel.php`; one level deep, `Controladores/X.php` meant
     * `Vistas/X`.
     */
    public function load(): void
    {
        $controllerFile = static::legacyPath();
        $arrView = explode('/', $controllerFile);
        $arrView[0] = 'Vistas';
        if (count($arrView) > 2) {
            unset($arrView[count($arrView) - 1]);
        } else {
            $arrView[count($arrView) - 1] = explode('.', $arrView[count($arrView) - 1])[0];
        }
        $this->modelFile = str_replace('Controladores', 'Modelos', $controllerFile);
        $this->modelFile = str_replace('.php', 'Model.php', $this->modelFile);
        $strViewFile = implode('/', $arrView);
        $this->view->setViewFile($strViewFile);
        $model = basename($controllerFile, '.php').'Model';
        if (file_exists($this->modelFile)) {
            require_once $this->modelFile;
            $this->model = new $model();
        }
    }

    public function response(array $response)
    {
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }

    /**
     * The path the controller had under `Controladores/`, e.g.
     * `Controladores/Tesoreria/Pagos/PagoTerceros/PagoTerceros.php` for
     * `App\Http\Controllers\Tesoreria\Pagos\PagoTerceros\PagoTercerosController`.
     */
    public static function legacyPath(): string
    {
        $relative = substr(static::class, strlen(__NAMESPACE__) + 1);
        $relative = preg_replace('/Controller$/', '', $relative);

        return 'Controladores/'.str_replace('\\', '/', $relative).'.php';
    }
}
