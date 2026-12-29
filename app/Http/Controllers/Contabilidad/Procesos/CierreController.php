<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Database;
use App\Http\Controllers\Controller;
use App\Stylebook\Toolbar;
use Closure;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\VigenciaUsuario;
use Throwable;

/**
 * What the closings of Contabilidad > Procesos share (Cierre de resultados,
 * de costos and predial y bomberil): the page, the permission, saving the
 * voucher and the answers. The balances and the lines come from the module of
 * each one, and saving always computes them again.
 */
abstract class CierreController extends Controller
{
    private const array AMOUNTS = ['debits', 'credits', 'balance'];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.$this->option());
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /** The menu option of the screen, which is also its path and carries its permissions. */
    abstract protected function option(): string;

    /** The permission the screen needs for everything, saving included. */
    abstract protected function permission(): string;

    /**
     * @param  array<string, mixed>  $screen  what the script needs from the server
     */
    protected function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->requirePermission();
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Contabilidad/Procesos/Cierre/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => $screen,
        ], true);
    }

    protected function toolbar(): Toolbar
    {
        return (new Toolbar(URL.'/'.$this->option()))->link('new', '');
    }

    protected function userFiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
    }

    /**
     * Saves the voucher; when it cannot be saved, answers why.
     *
     * @param  Closure(WriteGuard): int  $record
     * @return int the number of the voucher
     */
    protected function save(Closure $record): int
    {
        try {
            return $record(WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), (string) ($_SESSION['cedulausu'] ?? '')));
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log($this->option().': '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'No se pudo guardar el comprobante de cierre.']);
        }
    }

    /**
     * Answers a step: what it shows and, when it saved, the voucher.
     *
     * @param  array<string, mixed>  $report
     */
    protected function respondStep(array $report, ?int $number): never
    {
        $this->respond([
            'status' => true,
            ...$report,
            'number' => $number,
            'msg' => $number === null ? '' : "Se ha almacenado el comprobante de cierre {$number} con éxito.",
        ]);
    }

    /**
     * The row with its amounts in cents, rounded here because the browser
     * rounds the half cents another way.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected static function rounded(array $row): array
    {
        foreach (self::AMOUNTS as $key) {
            $row[$key] = round((float) $row[$key], 2) + 0.0; // + 0.0 turns -0.0 into 0
        }

        return $row;
    }

    protected function requirePermission(bool $json = false): void
    {
        if (checkPermiso($this->permission(), $this->option())) {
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
