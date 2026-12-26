<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Database;
use App\Http\Controllers\Controller;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\CdpBasicoRecorder;
use Modules\Presupuesto\Cdp\CdpDesdeSolicitud;
use Modules\Presupuesto\Cdp\CdpDesdeSolicitudRecorder;
use Modules\Presupuesto\Cdp\FechaMinimaCdp;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\InvalidCdpDesdeSolicitud;
use Modules\Presupuesto\Cdp\LineaSolicitudCdp;
use Modules\Presupuesto\Cdp\ReversionCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use Modules\Presupuesto\Cdp\SolicitudCdpPendiente;
use Modules\Presupuesto\Cdp\SolicitudCdpPendienteQuery;

/**
 * Presupuesto > Gestión CDP > Certificado de disponibilidad presupuestal:
 * makes the CDP (201) of a pending CDP request and reverses a CDP in full
 * (401) or in part (402). Replaces ccp-solicitudcdp.php and its Vue file;
 * the logic lives in Modules\Presupuesto\Cdp. The screen reads the CDP to
 * reverse through CdpBasicoController (cdps-reversibles, cdp), and reverses
 * here. Every user with the write permission of the menu option may make the
 * three movements, as on the CDP básico: `permisos_movimientos`, which the
 * legacy page read, is not checked. This controller only reads the request
 * and answers.
 */
class CdpSolicitudController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option the legacy page checked, which carries the permissions. */
    private const string OPTION = 'presupuesto/procesos/cdp/menu';

    private const string CREATE_URL = '/presupuesto/procesos/cdp/solicitud/crear';

    private const string SCRIPT = 'Presupuesto/Procesos/Cdp/cdp_solicitud.js';

    /** The movements the screen offers, the same for every user. */
    private const array MOVEMENTS = [
        ['code' => '201', 'name' => 'Crear documento movimiento'],
        ['code' => '401', 'name' => 'Reversar documento total'],
        ['code' => '402', 'name' => 'Reversar documento parcial'],
    ];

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

        $canWrite = (bool) checkPermiso('w', self::OPTION);
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => $canWrite, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/menu'],
        ];
        $data['titulo_pagina'] = 'Certificado de disponibilidad presupuestal';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/Solicitud/crear', $data, true);
    }

    /**
     * POST fiscal_year: the movements the screen offers and the first date the
     * year's CDPs allow.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $input = $this->validate($_POST, ['fiscal_year' => 'required|digits:4']);

        $this->respond([
            'status' => true,
            'tipos_movimiento' => self::MOVEMENTS,
            'fecha_minima' => (new FechaMinimaCdp($this->connection()))->forRequest($input['fiscal_year']),
        ]);
    }

    /**
     * The pending CDP requests.
     */
    public function getSolicitudes(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (SolicitudCdpPendiente $request): array => $request->toArray(), $this->requests()->pending()),
        ]);
    }

    /**
     * POST request_id: a pending request with its lines.
     */
    public function getSolicitud(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['request_id' => 'required|integer|min:1']);

        $requests = $this->requests();
        $request = $requests->find((int) $input['request_id']);
        if ($request === null || ! $request->isPending()) {
            $this->respond(['status' => false, 'msg' => 'La solicitud no existe o ya no está pendiente.']);
        }

        $this->respond([
            'status' => true,
            'solicitud' => $request->toArray(),
            'lineas' => array_map(static fn (LineaSolicitudCdp $line): array => $line->toArray(), $requests->lines($request->id)),
        ]);
    }

    /**
     * POST request_id, date, requested_by, purpose (see CdpDesdeSolicitud::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $db = $this->connection();
            $recorder = new CdpDesdeSolicitudRecorder($db, $this->requests(), new SaldoRubroQuery($db));
            $number = $recorder->create(CdpDesdeSolicitud::fromInput($_POST), $this->userLogin(), $this->audit());
        } catch (InvalidCdpDesdeSolicitud $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El cdp se guardó con éxito.', 'consecutivo' => $number]);
    }

    /**
     * POST movement_type, date, cdp, description, values (see
     * ReversionCdp::fromInput()), as the CDP básico reverses.
     */
    public function reversar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $reversal = ReversionCdp::fromInput($_POST);
            $db = $this->connection();
            (new CdpBasicoRecorder($db, new SaldoRubroQuery($db), new SaldoCdpQuery($db), new CdpBasicoCatalog($db)))
                ->reverse($reversal, $this->userLogin(), $this->audit());
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El cdp se reversó con éxito.', 'consecutivo' => $reversal->cdpNumber]);
    }

    /**
     * The login the legacy screen saved as the CDP's user.
     */
    private function userLogin(): string
    {
        return (string) ($_SESSION['nickusu'] ?? '');
    }

    private function connection(): Connection
    {
        return Database::connection();
    }

    private function requests(): SolicitudCdpPendienteQuery
    {
        $db = $this->connection();

        return new SolicitudCdpPendienteQuery($db, new CdpBasicoCatalog($db));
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
