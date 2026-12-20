<?php

namespace App\Http\Controllers\Contabilidad\Herramientas;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\CatalogoCuentas\NivelCuenta;
use Modules\Contabilidad\CatalogoCuentas\NivelCuentaRepository;
use Modules\Contabilidad\CatalogoCuentas\NivelesCuenta;
use Modules\Contabilidad\CatalogoCuentas\InvalidNivelesCuenta;
use App\Audit\AuditContext;
use App\Database;

/**
 * Contabilidad > Herramientas > Nivel de cuentas: the levels of the NICSP
 * chart (`nivelesctasing`), the digits each one adds to the account codes.
 * Replaces cont-nivelcuentas.php, which now forwards here; the logic lives
 * in Modules\Contabilidad\CatalogoCuentas. This controller only reads the request
 * and answers.
 */
class NivelCuentasController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/nivel-cuentas';

    private const string PAGE_URL = '/contabilidad/herramientas/nivel-cuentas';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/herramientas/nivel-cuentas');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function editar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'guardar' => ['mostrar' => checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::PAGE_URL],
        ];
        $data['titulo_pagina'] = 'Nivel de cuentas';
        $data['nombre_tipo_pagina'] = '';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/nivel_cuentas.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/NivelCuentas/editar', $data, true);
    }

    /**
     * The stored levels and whether the user may change them.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'niveles' => $this->storedLevels(),
            'puede_guardar' => checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST niveles (see Modules\Contabilidad\CatalogoCuentas\NivelesCuenta::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $levels = NivelesCuenta::fromInput($_POST);
        } catch (InvalidNivelesCuenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        (new NivelCuentaRepository(Database::mysqli()))->save($levels, $this->auditContext());

        $this->respond(['status' => true, 'msg' => 'Se han actualizado los niveles de cuentas.', 'niveles' => $this->storedLevels()]);
    }

    /**
     * @return list<array{level: int, digits: int, positions: int}>
     */
    private function storedLevels(): array
    {
        return array_map(
            fn (NivelCuenta $level): array => ['level' => $level->level, 'digits' => $level->digits, 'positions' => $level->positions],
            (new NivelCuentaRepository(Database::mysqli()))->all(),
        );
    }

    /**
     * Who is acting, from where and when, for the audit log.
     */
    private function auditContext(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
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
    private function respond(array $response): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
