<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Presupuesto\Cdp\AnulacionCdpRecorder;
use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use Modules\Presupuesto\Cdp\BusquedaCdpQuery;
use Modules\Presupuesto\Cdp\CdpCompletoRecorder;
use Modules\Presupuesto\Cdp\CdpEncontrado;
use Modules\Presupuesto\Cdp\CdpRepository;
use Modules\Presupuesto\Cdp\EdicionCdp;
use Modules\Presupuesto\Cdp\EdicionCdpRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\VigenciaFutura;

/**
 * Presupuesto > CDP: searches the CDPs and annuls one (replaces
 * ccp-cdp-buscar.php), and shows a CDP movement (201, 401, 402), lets users
 * change its date, requester and purpose and the CDP's future years, and
 * prints it (replaces ccp-cdpVisualizar.php). The logic lives in
 * Modules\Presupuesto\Cdp. The PDF is still printed by cdpPdf.php or
 * ccp-cdpPdf.php, and the search export by
 * presupuesto_ccpet/controllers/CertificadoDisponiblePresupuestalExportController.php,
 * which read the fields the legacy forms posted.
 */
class CdpController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option the legacy page checked, which carries the permissions. */
    private const string OPTION = 'ccp-gestioncdp';

    private const string VIEW_URL = '/presupuesto/procesos/cdp/ver/';

    private const string SEARCH_URL = '/presupuesto/procesos/cdp/buscar';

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

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/menu'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'pdf' => ['mostrar' => true, 'funcion' => 'exportar(\'pdf\')'],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar(\'excel\')'],
        ];
        $data['titulo_pagina'] = 'Certificados de disponibilidad presupuestal';
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['puede_anular'] = (bool) checkPermiso('d', self::OPTION);
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/Cdp/cdp_buscar.js';
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/buscar', $data, true);
    }

    /**
     * POST the filters (see BusquedaCdpFilters::fromInput()): one page of
     * 201 CDPs with their balance. As the legacy search did, the listed
     * active CDPs with nothing left are marked complete (C); the rows keep
     * the state they were read with.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $db = Database::connection();
        $filters = BusquedaCdpFilters::fromInput($_POST);
        $result = (new BusquedaCdpQuery($db))->search($filters);
        (new CdpCompletoRecorder($db))->markSpent($result['rows']);

        $this->respond([
            'status' => true,
            'data' => array_map(fn (CdpEncontrado $row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $filters->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $filters->perPage)),
        ]);
    }

    /**
     * POST fiscal_year, cdp: annuls an active CDP with nothing used.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, [
            'fiscal_year' => 'required|digits:4',
            'cdp' => 'required|integer|min:1',
        ]);

        $db = Database::connection();
        try {
            (new AnulacionCdpRecorder($db, new BusquedaCdpQuery($db)))->annul($input['fiscal_year'], (int) $input['cdp'], $this->audit());
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló el CDP Nº {$input['cdp']} de la vigencia {$input['fiscal_year']}."]);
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
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number.'?vigencia='.$fiscalYear],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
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
