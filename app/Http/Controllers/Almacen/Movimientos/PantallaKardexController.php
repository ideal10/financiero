<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pagination;
use App\Search\SearchInput;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Almacen\Kardex\CatalogoRepository;
use Modules\Almacen\Kardex\InvalidKardex;
use Modules\Almacen\Kardex\Registro;
use Modules\Contabilidad\PeriodoCerrado;

/**
 * Lo que comparten las pantallas del kardex de prueba
 * (docs/es/almacen/kardex.md). Todas cuelgan de una sola opción de menú.
 */
abstract class PantallaKardexController extends Controller
{
    protected const string OPTION = 'almacen/movimientos/kardex/menu';

    protected const string BASE = 'almacen/movimientos/kardex/';

    private const string SCRIPTS = 'Almacen/Movimientos/Kardex/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:almacen/movimientos/kardex/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * @param  string  $base  la ruta de la pantalla, debajo de BASE
     * @param  array<string, mixed>  $data  lo que el script lee en page.screen
     */
    protected function page(string $title, string $script, string $base, Toolbar $toolbar, array $data = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => self::SCRIPTS.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => ['base' => self::BASE.$base, 'hoy' => self::now()->format('Y-m-d')] + $data,
            'menu_option' => self::OPTION,
        ], true);
    }

    protected function toolbar(string $base): Toolbar
    {
        return new Toolbar(URL.'/'.self::BASE.$base);
    }

    /** A dónde abre Nueva ventana. */
    protected static function module(): string
    {
        return URL.'/inve-principal';
    }

    /**
     * Los botones de ventana y Atrás, hacia el menú del kardex.
     */
    protected function closing(Toolbar $toolbar): Toolbar
    {
        return new Toolbar(URL.'/'.self::BASE, [...$toolbar->windows(self::module())->toArray(), ['key' => 'back', 'href' => URL.'/'.self::OPTION]]);
    }

    protected function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, self::OPTION);
    }

    protected function authorizePage(string $permission): void
    {
        if (! $this->can($permission)) {
            header('location: '.URL);
            die();
        }
    }

    protected function authorizeJson(string $permission): void
    {
        if (! $this->can($permission)) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
    }

    protected function notFound(): never
    {
        header('location: '.URL.'/'.self::OPTION);
        die();
    }

    /**
     * Guarda, y responde con el motivo si no se puede. `aviso` dice cuál se
     * puede aceptar.
     *
     * @param  callable(): array<string, mixed>  $work
     */
    protected function attempt(callable $work): never
    {
        try {
            $this->respond(['status' => true] + $work());
        } catch (InvalidKardex $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'aviso' => $e->warning]);
        }
    }

    /**
     * @param  array<string, mixed>  $response
     */
    protected function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        die();
    }

    /**
     * Lo que envía <paged-lookup>.
     *
     * @return array{string, int|null, int} texto, filas por página y página
     */
    protected static function picker(): array
    {
        $read = new SearchInput($_POST + ['pagina' => $_POST['pagina_actual'] ?? '', 'por_pagina' => $_POST['limite_pagina'] ?? '']);

        return [$read->text('search'), $read->perPage(), $read->page()];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    protected function respondPicker(array $rows, Pagination $pagination): never
    {
        $this->respond(['status' => true, 'data' => $rows] + $pagination->toArray());
    }

    protected function registro(): Registro
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        $periodo = new PeriodoCerrado(Database::mysqli());
        $documento = (string) ($_SESSION['cedulausu'] ?? '');

        return new Registro(
            Database::connection(),
            new AuditContext((int) ($option['modulo'] ?? 0), (int) ($option['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), self::now()->format('Y-m-d H:i:s')),
            (string) ($_SESSION['nickusu'] ?? ''),
            static fn (string $fecha): bool => $periodo->isOpenFor($documento, $fecha),
        );
    }

    protected function catalogos(): CatalogoRepository
    {
        return new CatalogoRepository(Database::connection());
    }

    protected static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }
}
