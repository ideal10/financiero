<?php

namespace App\Http\Controllers\Parametrizacion\Tesoreria;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\TerceroSearch;
use App\Audit\AuditContext;
use App\Database;
use Modules\Tesoreria\Parametros\InvalidParametrosTesoreria;
use Modules\Tesoreria\Parametros\ParametrosTesoreria;
use Modules\Tesoreria\Parametros\ParametrosTesoreriaRepository;

/**
 * Parametrización > Parámetros Tesorería: the treasurer, where withholdings are posted, the
 * transfer, thousands-rounding and bridge accounts, what a cash receipt does
 * with a payment for more or less than the settlement, and the cash boxes.
 * Replaces teso-parametrosteso.php, without its property tax and industry
 * and commerce tabs; the logic lives in Modules\Tesoreria\Parametros. This
 * controller only reads the request and answers.
 */
class ParametrosTesoreriaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'parametrizacion/tesoreria/parametros';

    private const string PAGE_URL = '/parametrizacion/tesoreria/parametros';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:parametrizacion/tesoreria/parametros');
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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::PAGE_URL],
        ];
        $data['titulo_pagina'] = 'Parámetros de tesorería';
        $data['nombre_tipo_pagina'] = '';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Parametrizacion/Tesoreria/parametros_tesoreria.js';
        $this->view->getView($this, 'Parametrizacion/Tesoreria/ParametrosTesoreria/editar', $data, true);
    }

    /**
     * The stored settings, with the names of their accounts.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $this->respond([
            'status' => true,
            ...$this->settingsResponse($repository, $repository->load()),
            'ingresos' => $repository->incomes(),
            'puede_guardar' => checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST buscar: the auxiliary accounts of the picker.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new CuentaSearch(Database::connection()))->search($this->input('buscar'), auxiliaryOnly: true)]);
    }

    /**
     * POST buscar: the third parties of the treasurer picker.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->input('buscar'))]);
    }

    /**
     * POST the settings (see Modules\Tesoreria\Parametros\ParametrosTesoreria::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $repository = $this->repository();
        try {
            $saved = $repository->save(ParametrosTesoreria::fromInput($_POST), $this->auditContext());
        } catch (InvalidParametrosTesoreria $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se guardaron los parámetros de tesorería.', ...$this->settingsResponse($repository, $saved)]);
    }

    /**
     * @return array{parametros: array<string, mixed>, nombres_cuentas: array<string, string>}
     */
    private function settingsResponse(ParametrosTesoreriaRepository $repository, ParametrosTesoreria $settings): array
    {
        $names = [];
        foreach ([$settings->transferAccount, $settings->thousandsAccount, $settings->bridgeAccount, $settings->receiptAdjustments->shortAccount, $settings->receiptAdjustments->creditAccount] as $account) {
            $names[$account] = $repository->accountName($account);
        }

        return ['parametros' => $settings->toArray(), 'nombres_cuentas' => $names];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function repository(): ParametrosTesoreriaRepository
    {
        return new ParametrosTesoreriaRepository(Database::mysqli());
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
