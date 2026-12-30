<?php

namespace App\Http\Controllers\Almacen\Inventario;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pagination;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Almacen\Inventario\CatalogoRepository;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\ExportacionInventario;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Lo que comparten las pantallas del inventario permanente: los permisos de su
 * opción de menú, la página del stylebook, las respuestas y las exportaciones.
 */
abstract class PantallaInventarioController extends Controller
{
    /** Con qué empiezan sus rutas; su opción de menú es la de Buscar. */
    protected const string BASE = '';

    protected const string PAGINA = 'buscar';

    /** El módulo que abre el botón de ventana. */
    protected const string MODULO = '/inve-principal';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.static::option());
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    protected static function option(): string
    {
        return static::BASE.'/'.static::PAGINA;
    }

    /**
     * @param  array<string, mixed>  $screen  lo que lee el script de la pantalla
     */
    protected function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Almacen/Inventario/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => ['base' => static::BASE, 'hoy' => self::today()] + $screen,
            'menu_option' => static::option(),
        ], true);
    }

    protected function toolbar(): Toolbar
    {
        return new Toolbar(URL.'/'.static::BASE.'/');
    }

    /**
     * Guarda, y responde con el motivo si no se puede.
     *
     * @param  callable(): array<string, mixed>  $work
     */
    protected function save(callable $work): never
    {
        try {
            $this->respond(['status' => true] + $work());
        } catch (InvalidInventario|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * Una página de un <paged-lookup>.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function respondPicker(array $rows, Pagination $pagination): never
    {
        $this->respond(['status' => true, 'data' => $rows] + $pagination->toArray());
    }

    /**
     * @return array{string, int|null, int} el texto, las filas por página (null, todas) y la página
     */
    protected static function picker(): array
    {
        $perPage = (int) self::text('limite_pagina');

        return [self::text('search'), $perPage > 0 ? min($perPage, 1000) : null, max(1, (int) self::text('pagina_actual'))];
    }

    protected function export(ExportacionInventario $export, string $format): never
    {
        $issuer = Issuer::current(Database::mysqli());
        if ($format === 'pdf') {
            $export->pdf($issuer, Branding::logoPath(), (string) ($_SESSION['nickusu'] ?? ''), (string) getRealIP(), self::now()->format('d/m/Y H:i'))->render()->Output($export->archivo.'.pdf', 'I');
            die();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$export->archivo.'.xlsx"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($export->spreadsheet($issuer, Branding::logoPath(), self::now()->format('d/m/Y H:i')), 'Xlsx')->save('php://output');
        die();
    }

    protected function catalog(): CatalogoRepository
    {
        return new CatalogoRepository(Database::connection(), self::today());
    }

    protected static function control(): Control
    {
        return Control::tryFrom(self::text('control')) ?? Control::Contable;
    }

    /**
     * Quién actúa, desde dónde y cuándo, con la opción de menú de la pantalla.
     */
    protected function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][static::option()] ?? [];

        return new AuditContext((int) ($option['modulo'] ?? 0), (int) ($option['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), self::now()->format('Y-m-d H:i:s'));
    }

    protected static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    protected static function today(): string
    {
        return self::now()->format('Y-m-d');
    }

    protected static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    protected function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, static::option());
    }

    protected function requirePermission(string $permission, bool $json = false): void
    {
        if ($this->can($permission)) {
            return;
        }
        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }
        header('location: '.URL);
        die();
    }

    /**
     * @param  array<string, mixed>  $response
     */
    protected function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
