<?php

namespace App\Http\Controllers\Contabilidad\Recursos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasEditor;
use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasFilters;
use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasRepository;
use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasSpreadsheet;
use Modules\Contabilidad\CatalogoCuentas\InvalidCuenta;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP: Buscar (with its Excel),
 * Crear and Ver (with its Anular / Eliminar actions). The logic lives in
 * Modules\Contabilidad\CatalogoCuentas; this controller only reads the request and
 * answers. Creating needs the write permission of the option, updating the
 * update one and Anular / Eliminar the delete one.
 */
class CatalogoCuentasController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'contabilidad/recursos/catalogo-cuentas/buscar';

    private const string SEARCH_URL = '/contabilidad/recursos/catalogo-cuentas/buscar';

    private const string CREATE_URL = '/contabilidad/recursos/catalogo-cuentas/crear';

    private const string VIEW_URL = '/contabilidad/recursos/catalogo-cuentas/ver/';

    private const string TITLE = 'Catálogo de cuentas NICSP';

    private const string SCRIPT = '/Contabilidad/Recursos/catalogo_cuentas.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/recursos/catalogo-cuentas/buscar');
        if (empty($_SESSION)) {
            header("location: " . URL);
            die();
        }
    }

    /* --------------------------
                    VISTAS
        --------------------------- */
    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            "guardar" => ["mostrar" => true, "funcion" => "save()"],
            "buscar" => ["mostrar" => true, "url" => URL . self::SEARCH_URL],
            "ventana" => ["mostrar" => true, "url" => URL . "/cont-principal"],
            "duplicar_ventana" => ["mostrar" => true, "url" => URL . self::CREATE_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = "Crear";
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, "Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-crear", $data, true);
    }

    /**
     * @param  string  $id  the account code
     */
    public function ver(string $id = ''): void
    {
        $code = trim($id);
        $data['botones'] = [
            "nuevo" => ["mostrar" => checkPermiso('w', self::OPTION), "url" => URL . self::CREATE_URL],
            "guardar" => ["mostrar" => checkPermiso('u', self::OPTION), "funcion" => "save()"],
            /* Only an auxiliary account has them, which the script knows once it is loaded. */
            "anular" => ["mostrar" => checkPermiso('d', self::OPTION), "evento" => "v-if=\"isAuxiliar && objGuardada.estado === 'S'\" @click", "funcion" => "anular()"],
            "eliminar" => ["mostrar" => checkPermiso('d', self::OPTION), "evento" => 'v-if="isAuxiliar" @click', "funcion" => "eliminar()"],
            "buscar" => ["mostrar" => true, "url" => URL . self::SEARCH_URL],
            "ventana" => ["mostrar" => true, "url" => URL . "/cont-principal"],
            "duplicar_ventana" => ["mostrar" => true, "url" => URL . self::VIEW_URL . rawurlencode($code)],
            "atras" => ["mostrar" => true, "url" => URL . self::SEARCH_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = "Ver";
        $data['tipo_pagina'] = 2;
        $data['editable'] = checkPermiso('u', self::OPTION);
        $data['vue'] = true;
        /* The template writes it into a hidden input as it is. */
        $data['consecutivo'] = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
        $data['cargando'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, "Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-ver", $data, true);
    }

    public function buscar()
    {
        if (!empty($_SESSION)) {
            $data['botones'] = [
                "nuevo" => ["mostrar" => checkPermiso('w', self::OPTION), "url" => URL . self::CREATE_URL],
                "ventana" => ["mostrar" => true, "url" => URL . "/cont-principal"],
                "duplicar_ventana" => ["mostrar" => true, "url" => URL . self::SEARCH_URL],
                "excel" => ["mostrar" => true, "funcion" => "exportExcel()"],
            ];
            $data['titulo_pagina'] = self::TITLE;
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['vue'] = true;
            $data['cargando'] = true;
            $data['js'] = "/Contabilidad/Recursos/catalogo_cuentas_buscar.js";
            $this->view->getView($this, "Contabilidad/Recursos/CatalogoCuentas/catalogo-cuentas-buscar", $data, true);
        } else {
            header("location: " . URL);
            die();
        }
    }

    /**
     * POST the Buscar filters (see CatalogoCuentasFilters::fromInput()):
     * every account they find, as an Excel file.
     */
    public function excelBuscar(): void
    {
        $connection = Database::mysqli();
        $filters = CatalogoCuentasFilters::fromInput($_POST);
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new CatalogoCuentasSpreadsheet(
            Issuer::current($connection),
            $filters,
            (new CatalogoCuentasRepository($connection))->search($filters),
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.CatalogoCuentasSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /* --------------------------
                    METODOS
        --------------------------- */
    /**
     * POST cuenta: the nature and type a new account with that code gets, or
     * why it cannot be created.
     */
    public function validaCuenta(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $this->respond(['status' => true, ...$this->editor()->check($this->input('cuenta'))]);
        } catch (InvalidCuenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
    }

    /**
     * POST cuenta, descripcion and naturaleza: creates the account, checking
     * its code again. Its type comes from the code.
     */
    public function save(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $account = $this->editor()->create($this->input('cuenta'), $this->input('descripcion'), $this->input('naturaleza'), $this->auditContext());
        } catch (InvalidCuenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Catálogo de cuentas: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error en el guardado de la cuenta contable']);
        }

        $this->respond(['status' => true, 'msg' => 'Guardado de cuenta contable se realizo con exito', 'cuenta' => $account['code']]);
    }

    /**
     * The options of the Naturaleza and Estado filters.
     */
    public function getInitialSearch(): void
    {
        $repository = new CatalogoCuentasRepository(Database::mysqli());
        $this->respond(['naturalezas' => $repository->natures(), 'estados' => $repository->statuses()]);
    }

    /**
     * POST the Buscar filters (see CatalogoCuentasFilters::fromInput()):
     * every account they find.
     */
    public function getDataSearch(): void
    {
        $this->respond(['data' => (new CatalogoCuentasRepository(Database::mysqli()))->search(CatalogoCuentasFilters::fromInput($_POST))]);
    }

    /**
     * POST cuenta and tipo: 0 deactivates the account (Anular), 1 deletes it
     * (Eliminar) unless a voucher or an accounting concept uses it. Both need
     * the delete permission of the option, as their buttons do.
     */
    public function cambioEstado(): void
    {
        $this->requirePermission('d', json: true);

        $code = $this->input('cuenta');
        $action = $this->input('tipo');
        if ($action !== '0' && $action !== '1') {
            $this->respond(['status' => false, 'msg' => 'Acción no válida']);
        }

        try {
            if ($action === '0') {
                $this->editor()->deactivate($code, $this->auditContext());
                $this->respond(['status' => true]);
            }
            $deleted = $this->editor()->delete($code, $this->auditContext());
        } catch (InvalidCuenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Catálogo de cuentas: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => $action === '0' ? 'Error al poder desactivar cuenta contable' : 'Error al eliminar la cuenta contable']);
        }

        $this->respond($deleted
            ? ['status' => true]
            : ['status' => false, 'msg' => 'La cuenta ha sido usada en comprobantes o en parametrizaciones']);
    }

    /**
     * POST cuenta: the account as Ver shows it.
     */
    public function getInitialView(): void
    {
        $account = (new CatalogoCuentasRepository(Database::mysqli()))->find($this->input('cuenta'));
        if ($account === null) {
            $this->respond(['status' => false, 'msg' => 'Información de cuenta contable no encontrada']);
        }

        $this->respond([
            'status' => true,
            'data' => ['nombre' => $account['name'], 'naturaleza' => $account['nature'], 'tipo' => $account['type'], 'estado' => $account['status']],
        ]);
    }

    /**
     * POST cuenta, descripcion and naturaleza: changes the name and the
     * nature of the account.
     */
    public function update(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $this->editor()->update($this->input('cuenta'), $this->input('descripcion'), $this->input('naturaleza'), $this->auditContext());
        } catch (InvalidCuenta $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            error_log('Catálogo de cuentas: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error en actualización de la cuenta contable']);
        }

        $this->respond(['status' => true, 'msg' => 'Actualización de cuenta contable se realizo con exito']);
    }

    /**
     * Who is acting, from where and when, for the audit log; null when the
     * menu option is not in the session.
     */
    private function auditContext(): ?AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        if (($option['modulo'] ?? '') === '') {
            return null;
        }

        return new AuditContext(
            (int) $option['modulo'],
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function editor(): CatalogoCuentasEditor
    {
        return new CatalogoCuentasEditor(new CatalogoCuentasRepository(Database::mysqli()));
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
            return;
        }

        if ($json) {
            $this->respond(['status' => false, 'msg' => 'No tiene permiso para esta acción.']);
        }

        header('location: ' . URL . self::SEARCH_URL);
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
