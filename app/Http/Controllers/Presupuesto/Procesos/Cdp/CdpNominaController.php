<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Database;
use App\Http\Controllers\Controller;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\CdpNomina;
use Modules\Presupuesto\Cdp\CdpNominaRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpNomina;
use Modules\Presupuesto\Cdp\LineaNominaCdp;
use Modules\Presupuesto\Cdp\LineasNominaQuery;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use Modules\Presupuesto\Cdp\SolicitudNominaPendiente;
use Modules\Presupuesto\Cdp\SolicitudNominaPendienteQuery;

/**
 * Presupuesto > Gestión CDP > CDP nómina: hace el CDP (201) de una
 * solicitud de nómina pendiente. La lógica vive en Modules\Presupuesto\Cdp;
 * aquí solo se lee la petición y se responde. Los permisos son los de la
 * opción del menú de CDP, como en las demás pantallas de CDP (la versión
 * anterior no los revisaba).
 */
class CdpNominaController extends Controller
{
    use ReadsCdpAudit;

    private const string OPTION = 'presupuesto/procesos/cdp/menu';

    private const string CREATE_URL = '/presupuesto/procesos/cdp/nomina/crear';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/cdp/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/menu'],
        ];
        $data['titulo_pagina'] = 'CDP de nómina';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/Cdp/cdp_nomina.js';
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/Nomina/crear', $data, true);
    }

    /**
     * Las solicitudes de nómina que esperan su CDP.
     */
    public function getSolicitudes(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(
                static fn (SolicitudNominaPendiente $request): array => $request->toArray(),
                (new SolicitudNominaPendienteQuery($this->connection()))->pending(),
            ),
        ]);
    }

    /**
     * POST request_id: una solicitud pendiente con las líneas de su nómina,
     * los rubros con sus fuentes y saldos, y la primera fecha permitida.
     */
    public function getSolicitud(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['request_id' => 'required|integer|min:1']);

        $requests = new SolicitudNominaPendienteQuery($this->connection());
        $request = $requests->find((int) $input['request_id']);
        if ($request === null) {
            $this->respond(['status' => false, 'msg' => 'La solicitud no existe o ya no está pendiente.']);
        }

        $payroll = $this->payroll();
        $lines = $payroll->lines($request->payrollId);
        $this->respond([
            'status' => true,
            'solicitud' => $request->toArray(),
            'fecha_minima' => $requests->minimumDate($request),
            'lineas' => array_map(static fn (LineaNominaCdp $line): array => $line->toArray(), $lines),
            'rubros' => $payroll->rubros($lines, $request->fiscalYear),
        ]);
    }

    /**
     * POST request_id, line (LineaNominaCdp::$key): los rubros de otras
     * cuentas con saldo, para cubrir lo que no alcanza en el de esa línea.
     */
    public function getOtrosRubros(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['request_id' => 'required|integer|min:1', 'line' => 'required|string']);

        $request = (new SolicitudNominaPendienteQuery($this->connection()))->find((int) $input['request_id']);
        $payroll = $this->payroll();
        $line = $request === null ? null : array_find(
            $payroll->lines($request->payrollId),
            static fn (LineaNominaCdp $line): bool => $line->key === $input['line'],
        );
        if ($line === null) {
            $this->respond(['status' => false, 'msg' => 'La solicitud ya no está pendiente o su nómina cambió. Escójala otra vez.']);
        }

        $this->respond(['status' => true, 'rubros' => (object) $payroll->otherRubros($line, $request->fiscalYear)]);
    }

    /**
     * POST request_id, date, requested_by, purpose, sources, splits (ver CdpNomina::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $db = $this->connection();
            $recorder = new CdpNominaRecorder($db, new SolicitudNominaPendienteQuery($db), $this->payroll(), new SaldoRubroQuery($db));
            $number = $recorder->create(CdpNomina::fromInput($_POST), (string) ($_SESSION['nickusu'] ?? ''), $this->audit());
        } catch (InvalidCdpNomina $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El CDP se guardó con éxito.', 'consecutivo' => $number]);
    }

    private function connection(): Connection
    {
        return Database::connection();
    }

    private function payroll(): LineasNominaQuery
    {
        $db = $this->connection();

        return new LineasNominaQuery($db, new CdpBasicoCatalog($db), new SaldoRubroQuery($db));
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
