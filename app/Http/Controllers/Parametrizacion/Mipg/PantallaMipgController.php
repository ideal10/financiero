<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Audit\AuditContext;
use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The session, permissions, audit context and JSON answers of the screens of
 * Parametrización › MIPG.
 */
abstract class PantallaMipgController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions; also the URL of buscar. */
    protected const string OPTION = '';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    protected const string LEGACY_OPTION = '';

    protected const string MODULE_URL = '/principal/modulo/parametrizacion';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.static::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    protected function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
     */
    protected function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return isset($_SESSION['opciones_permisos'][static::OPTION]) ? static::OPTION : static::LEGACY_OPTION;
    }

    protected function can(string $permission): bool
    {
        return (bool) checkPermiso($permission, $this->option());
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
