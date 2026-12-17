<?php

// No strict_types: the actions are called from here and must get the same
// type coercion the legacy (non-strict) router gave them.

namespace App\Http\Controllers;

use App\Http\Kernel;
use App\Http\Routing\LegacyOutputResponse;
use App\Http\Routing\MenuPermission;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Routing\Route;
use Illuminate\Validation\Factory as ValidationFactory;

/**
 * Base of every controller. Illuminate's router dispatches to it: route
 * parameters arrive as method arguments by name, class-typed parameters of the
 * constructor and of the action are injected from the container, route model
 * binding fills Eloquent models, and controller middleware is declared with
 * middleware().
 *
 * It also keeps what the legacy `Controllers` class gave the controllers moved
 * from `Controladores/`: `$this->view` (a `Views`) and `$this->model` (the
 * `Modelos/` class named after the controller, when its file exists), set up
 * by load() before each action.
 *
 * An action may return a Response, an array or model (JSON), or nothing: the
 * legacy actions echo their output and usually die(), and their null becomes a
 * response that sends nothing more, so the headers they set stay as they are.
 */
abstract class Controller extends BaseController
{
    protected $model;

    protected $view;

    private $modelFile;

    public function __construct()
    {
        $this->view = new \Views();
    }

    /**
     * @param  string  $method
     * @param  array<array-key, mixed>  $parameters
     */
    public function callAction($method, $parameters)
    {
        $this->load();
        $permissionRoute = self::permissionRoute();
        if ($permissionRoute !== '') {
            MenuPermission::apply($permissionRoute);
        }

        return parent::callAction($method, $parameters) ?? new LegacyOutputResponse();
    }

    /**
     * Validates the request (or $data) and returns the validated values; a
     * failure throws a ValidationException, which the kernel answers 422.
     *
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @param  array<string, string>  $attributes
     * @return array<string, mixed>
     */
    protected function validate(Request|array $data, array $rules, array $messages = [], array $attributes = []): array
    {
        $values = $data instanceof Request ? $data->all() : $data;

        return Container::getInstance()->make(ValidationFactory::class)
            ->make($values, $rules, $messages, $attributes)
            ->validate();
    }

    /**
     * The route string the legacy menu-permission match compares: the matched
     * route's fixed part in lower case with a trailing slash, or for the
     * fallback the URL followed by two slashes (see MenuPermission).
     */
    public static function permissionRouteFor(Route $route, string $legacyUrl): string
    {
        if ($route->isFallback) {
            return str_replace('.php', '', strtolower($legacyUrl)).'//';
        }
        $fixed = preg_replace('#/?\{[^}]+\}#', '', $route->uri());

        return strtolower(trim((string) $fixed, '/')).'/';
    }

    private static function permissionRoute(): string
    {
        $container = Container::getInstance();
        if (! $container->bound(Route::class)) {
            return '';
        }

        return self::permissionRouteFor(
            $container->make(Route::class),
            (string) $container->make('request')->attributes->get(Kernel::LEGACY_URL, ''),
        );
    }

    /**
     * Points the view and the model at the folders the controller's old path
     * gave: `Controladores/A/B/X.php` meant `Vistas/A/B` and
     * `Modelos/A/B/XModel.php`; one level deep, `Controladores/X.php` meant
     * `Vistas/X`. A controller that does not call parent::__construct() (a
     * new one, with its dependencies injected) has no legacy view to point.
     */
    public function load(): void
    {
        if (! $this->view instanceof \Views) {
            return;
        }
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
