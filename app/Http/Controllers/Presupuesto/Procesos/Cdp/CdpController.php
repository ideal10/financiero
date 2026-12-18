<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Presupuesto\Cdp\CdpRepository;
use Modules\Presupuesto\Cdp\EdicionCdp;
use Modules\Presupuesto\Cdp\EdicionCdpRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\VigenciaFutura;

/**
 * Presupuesto > CDP: shows a CDP movement (201, 401, 402), lets users change
 * its date, requester and purpose and the CDP's future years, and prints it.
 * Replaces ccp-cdpVisualizar.php; the logic lives in Modules\Presupuesto\Cdp
 * (CdpRepository, EdicionCdpRecorder). The PDF is still printed by
 * cdpPdf.php or ccp-cdpPdf.php, which read the fields the legacy form posted.
 */
class CdpController extends Controller
{
    /** The menu option the legacy page checked, which carries the permissions. */
    private const string OPTION = 'ccp-gestioncdp';

    private const string VIEW_URL = '/presupuesto/procesos/cdp/ver/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-gestioncdp');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET ?vigencia=: the year, the user's one when none is given, as the
     * legacy ?vig= was.
     *
     * @param  string  $consecutivo  the CDP number
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $fiscalYear = (string) ($_GET['vigencia'] ?? '');
        if (preg_match('/^\d{4}$/', $fiscalYear) !== 1) {
            $fiscalYear = (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
        }

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/menu'],
            'guardar' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/ccp-cdp-buscar.php'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number.'?vigencia='.$fiscalYear],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-cdp-buscar.php'],
        ];
        $data['titulo_pagina'] = 'Certificado de disponibilidad presupuestal';
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vigencia'] = $fiscalYear;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/Cdp/cdp_ver.js';
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/ver', $data, true);
    }

    /**
     * POST fiscal_year, cdp, movement_type: the movement as the screen shows
     * it, the movements the CDP has and the last number of its type.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, [
            'fiscal_year' => 'required|digits:4',
            'cdp' => 'required|integer|min:0',
            'movement_type' => 'required|in:201,401,402',
        ]);

        $repository = new CdpRepository(Database::connection());
        $number = (int) $input['cdp'];
        $movementTypes = array_values(array_unique($repository->movementTypes($input['fiscal_year'], $number)));
        $movementType = in_array($input['movement_type'], $movementTypes, true) ? $input['movement_type'] : '201';
        $cdp = $repository->find($input['fiscal_year'], $number, $movementType);
        $last = $repository->lastNumber($input['fiscal_year'], $movementType);
        if ($cdp === null) {
            $this->respond(['status' => false, 'msg' => "El CDP {$number} no existe en la vigencia {$input['fiscal_year']}.", 'ultimo' => $last]);
        }
        if ($cdp['futureYears'] !== null) {
            $cdp['futureYears']['lines'] = array_map(fn (VigenciaFutura $line): array => $line->toArray(), $cdp['futureYears']['lines']);
        }

        $this->respond([
            'status' => true,
            'cdp' => $cdp,
            'movimientos' => $movementTypes,
            'ultimo' => $last,
            'letras' => convertir($cdp['total']),
            'pdf' => $repository->printsCertificate() ? 'cdpPdf.php' : 'ccp-cdpPdf.php',
            'puede_guardar' => (bool) checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST the edit (see EdicionCdp::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $edit = EdicionCdp::fromInput($_POST);
            (new EdicionCdpRecorder(Database::connection()))->update($edit);
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizó con éxito el CDP Nº {$edit->number}"]);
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
