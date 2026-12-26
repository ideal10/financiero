<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Presupuesto\Cdp\AnulacionCdpRecorder;
use Modules\Presupuesto\Cdp\BusquedaCdpFilters;
use Modules\Presupuesto\Cdp\BusquedaCdpPdf;
use Modules\Presupuesto\Cdp\BusquedaCdpQuery;
use Modules\Presupuesto\Cdp\BusquedaCdpSpreadsheet;
use Modules\Presupuesto\Cdp\CdpCompletoRecorder;
use Modules\Presupuesto\Cdp\CdpEncontrado;
use Modules\Presupuesto\Cdp\CdpRepository;
use Modules\Presupuesto\Cdp\EdicionCdp;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use Modules\Presupuesto\Cdp\EdicionRubrosCdpRecorder;
use Modules\Presupuesto\Cdp\EdicionRubrosCdp;
use Modules\Presupuesto\Cdp\EdicionCdpRecorder;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\VigenciaFutura;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > CDP: searches the CDPs and exports them to Excel and PDF
 * (replaces ccp-cdp-buscar.php), and shows a CDP movement (201, 401, 402), lets users
 * change its date, requester and purpose and the CDP's future years, annul
 * it, and prints it (replaces ccp-cdpVisualizar.php). The logic lives in
 * Modules\Presupuesto\Cdp. The CDP itself is still printed by cdpPdf.php
 * or ccp-cdpPdf.php, which read the fields the legacy forms posted.
 */
class CdpController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option the legacy page checked, which carries the permissions. */
    private const string OPTION = 'presupuesto/procesos/cdp/menu';

    private const string VIEW_URL = '/presupuesto/procesos/cdp/ver/';

    private const string SEARCH_URL = '/presupuesto/procesos/cdp/buscar';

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
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/Cdp/cdp_buscar.js';
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/buscar', $data, true);
    }

    /**
     * POST the filters (see BusquedaCdpFilters::fromInput()): one page of
     * 201 CDPs with their balance. As the legacy search did, the listed
     * active CDPs with nothing left are marked complete (C), and complete
     * ones with a balance again go back to S (see CdpCompletoRecorder); the
     * rows keep the state they were read with.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $db = Database::connection();
        $filters = BusquedaCdpFilters::fromInput($_POST);
        $result = (new BusquedaCdpQuery($db))->search($filters);
        (new CdpCompletoRecorder($db))->syncStatus($result['rows']);

        $this->respond([
            'status' => true,
            'data' => array_map(fn (CdpEncontrado $row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $filters->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $filters->perPage)),
        ]);
    }

    /**
     * POST the filters (see BusquedaCdpFilters::fromInput()): the Excel of
     * every CDP they find, not only the page on screen.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $filters = BusquedaCdpFilters::fromInput([...$_POST, 'per_page' => '']);
        $rows = (new BusquedaCdpQuery(Database::connection()))->search($filters)['rows'];
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $spreadsheet = (new BusquedaCdpSpreadsheet(Issuer::current(Database::mysqli()), $filters, $rows, $generatedAt, Branding::logoPath()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BusquedaCdpSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters, as for the Excel: the PDF of every row they find.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $filters = BusquedaCdpFilters::fromInput([...$_POST, 'per_page' => '']);
        $rows = (new BusquedaCdpQuery(Database::connection()))->search($filters)['rows'];
        $printedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        (new BusquedaCdpPdf(
            Issuer::current(Database::mysqli()),
            $filters,
            $rows,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $printedAt,
        ))->build()->render()->Output(BusquedaCdpPdf::FILE_NAME, 'I');
        die();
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
            'anular' => ['mostrar' => (bool) checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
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
     * it, the movements the CDP has, the last number of its type and, for
     * whoever may annul, why the CDP cannot be annulled (null when it can).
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
            ...(new EdicionCdpRecorder(Database::connection()))->dateRange($input['fiscal_year'], $number, $movementType),
            'anulacion' => $this->annulment($input['fiscal_year'], $number),
            'rubros' => $this->lineEdit($input['fiscal_year'], $number, $movementType),
            'solicitud' => self::requestLink($repository->request($input['fiscal_year'], $number)),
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
            (new EdicionCdpRecorder(Database::connection()))->update($edit, $this->audit());
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizó con éxito el CDP Nº {$edit->number}"]);
    }

    /**
     * POST fiscal_year, cdp, lines (the lines kept: {id, value}) and
     * new_lines (see EdicionRubrosCdp::fromInput()): changes the CDP's budget lines.
     */
    public function guardarRubros(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $edit = EdicionRubrosCdp::fromInput($_POST);
            $this->lineRecorder()->update($edit, $this->audit());
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizaron los rubros del CDP Nº {$edit->number}"]);
    }

    /**
     * POST fiscal_year, cdp: the available balance of the budget line each
     * line of the CDP draws on, read when its lines start being edited.
     */
    public function getSaldosRubros(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => 'required|digits:4', 'cdp' => 'required|integer|min:1']);

        $this->respond(['status' => true, 'saldos' => (object) $this->lineRecorder()->balances($input['fiscal_year'], (int) $input['cdp'])]);
    }

    /**
     * For whoever may save, on the creation movement: whether the CDP's
     * lines may change and, if not, why.
     *
     * @return array{posible: bool, motivo: string, solicitud: string|null}|null  solicitud: the URL of the CDP request the CDP was made from
     */
    private function lineEdit(string $fiscalYear, int $number, string $movementType): ?array
    {
        if (! checkPermiso('w', self::OPTION) || $movementType !== '201') {
            return null;
        }
        $recorder = $this->lineRecorder();
        $refusal = $recorder->refusal($fiscalYear, $number);
        $request = $recorder->request($fiscalYear, $number);

        return [
            'posible' => $refusal === null,
            'motivo' => $refusal ?? '',
            'solicitud' => self::requestLink($request)['url'] ?? null,
        ];
    }

    /**
     * The CDP request a CDP was made from, with the URL of its view.
     *
     * @param  array{number: int, fiscalYear: string}|null  $request
     * @return array{number: int, fiscalYear: string, url: string}|null
     */
    private static function requestLink(?array $request): ?array
    {
        return $request === null ? null : [...$request, 'url' => URL.'/presupuesto/procesos/solicitud-cdp/ver/'.$request['number'].'?vigencia='.$request['fiscalYear']];
    }

    private function lineRecorder(): EdicionRubrosCdpRecorder
    {
        $db = Database::connection();

        return new EdicionRubrosCdpRecorder($db, new SaldoRubroQuery($db), new CdpBasicoCatalog($db));
    }

    /**
     * For whoever may annul: whether the CDP can be annulled and, if not, why.
     *
     * @return array{posible: bool, motivo: string}|null
     */
    private function annulment(string $fiscalYear, int $number): ?array
    {
        if (! checkPermiso('d', self::OPTION)) {
            return null;
        }
        $db = Database::connection();
        $refusal = (new AnulacionCdpRecorder($db, new BusquedaCdpQuery($db)))->refusal($fiscalYear, $number);

        return ['posible' => $refusal === null, 'motivo' => $refusal ?? ''];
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
