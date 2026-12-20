<?php

namespace App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\ReadsCdpAudit;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\AnulacionRpRecorder;
use Modules\Presupuesto\Rp\BusquedaRpFilters;
use Modules\Presupuesto\Rp\BusquedaRpPdf;
use Modules\Presupuesto\Rp\BusquedaRpQuery;
use Modules\Presupuesto\Rp\BusquedaRpSpreadsheet;
use Modules\Presupuesto\Rp\EdicionRp;
use Modules\Presupuesto\Rp\EdicionRpRecorder;
use Modules\Presupuesto\Rp\InvalidRpBasico;
use Modules\Presupuesto\Rp\RpBasicoQuery;
use Modules\Presupuesto\Rp\RpEncontrado;
use Modules\Presupuesto\Rp\RpRepository;
use Modules\Presupuesto\Rp\SaldoRpQuery;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > Registro presupuestal: searches the RPs and exports them to
 * Excel and PDF (replaces ccp-rrp-buscar.php), and shows an RP movement (201, 401,
 * 402), lets users change its date, contract, supervisor, purpose, third
 * party and bank account, annul an unused RP, and prints it. Replaces ccp-rpVisualizar.php; the
 * logic lives in Modules\Presupuesto\Rp. The third party and its bank
 * accounts are read through RpBasicoController (terceros, tercero). The PDF
 * is still printed by rpPdf.php or ccp-rpPdf.php, which read the fields the
 * legacy form posted.
 */
class RpController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option of the RP screens, which carries the permissions. */
    private const string OPTION = 'presupuesto/procesos/registro-presupuestal/menu';

    private const string VIEW_URL = '/presupuesto/procesos/registro-presupuestal/ver/';

    private const string SEARCH_URL = '/presupuesto/procesos/registro-presupuestal/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/registro-presupuestal/menu'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'pdf' => ['mostrar' => true, 'funcion' => 'exportar(\'pdf\')'],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar(\'excel\')'],
        ];
        $data['titulo_pagina'] = 'Registros presupuestales';
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/RegistroPresupuestal/rp_buscar.js';
        $this->view->getView($this, 'Presupuesto/Procesos/RegistroPresupuestal/buscar', $data, true);
    }

    /**
     * POST the filters (see BusquedaRpFilters::fromInput()): one page of 201 RPs.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $filters = BusquedaRpFilters::fromInput($_POST);
        $result = (new BusquedaRpQuery(Database::connection()))->search($filters);

        $this->respond([
            'status' => true,
            'data' => array_map(fn (RpEncontrado $row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $filters->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $filters->perPage)),
        ]);
    }

    /**
     * POST the filters (see BusquedaRpFilters::fromInput()): the Excel of
     * every RP they find, not only the page on screen.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $filters = BusquedaRpFilters::fromInput([...$_POST, 'per_page' => '']);
        $rows = (new BusquedaRpQuery(Database::connection()))->search($filters)['rows'];
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $spreadsheet = (new BusquedaRpSpreadsheet(Issuer::current(Database::mysqli()), $filters, $rows, $generatedAt, Branding::logoPath()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BusquedaRpSpreadsheet::FILE_NAME.'"');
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

        $filters = BusquedaRpFilters::fromInput([...$_POST, 'per_page' => '']);
        $rows = (new BusquedaRpQuery(Database::connection()))->search($filters)['rows'];
        $printedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        (new BusquedaRpPdf(
            Issuer::current(Database::mysqli()),
            $filters,
            $rows,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $printedAt,
        ))->build()->render()->Output(BusquedaRpPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * POST fiscal_year, rp: annuls an active RP with nothing obliged.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, [
            'fiscal_year' => 'required|digits:4',
            'rp' => 'required|integer|min:1',
        ]);

        $db = Database::connection();
        try {
            (new AnulacionRpRecorder($db, new SaldoRpQuery($db)))->annul($input['fiscal_year'], (int) $input['rp'], $this->auditFor(self::OPTION));
        } catch (InvalidRpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló el RP Nº {$input['rp']} de la vigencia {$input['fiscal_year']}."]);
    }

    /**
     * GET ?vigencia=: the year, the user's one when none is given, as the
     * legacy ?vig= was.
     *
     * @param  string  $consecutivo  the RP number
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
            'nuevo' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/registro-presupuestal/basico/crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number.'?vigencia='.$fiscalYear],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'anular' => ['mostrar' => (bool) checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['titulo_pagina'] = 'Certificado de registro presupuestal';
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vigencia'] = $fiscalYear;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/RegistroPresupuestal/rp_ver.js';
        $this->view->getView($this, 'Presupuesto/Procesos/RegistroPresupuestal/ver', $data, true);
    }

    /**
     * POST fiscal_year, rp, movement_type: the movement as the screen shows
     * it, the movements the RP has and the last number of its type.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, [
            'fiscal_year' => 'required|digits:4',
            'rp' => 'required|integer|min:0',
            'movement_type' => 'required|in:201,401,402',
        ]);
        $repository = new RpRepository(Database::connection());
        $number = (int) $input['rp'];
        $movementTypes = array_values(array_unique($repository->movementTypes($input['fiscal_year'], $number)));
        $movementType = in_array($input['movement_type'], $movementTypes, true) ? $input['movement_type'] : '201';
        $rp = $repository->find($input['fiscal_year'], $number, $movementType);
        $last = $repository->lastNumber($input['fiscal_year'], $movementType);
        if ($rp === null) {
            $this->respond(['status' => false, 'msg' => "El RP {$number} no existe en la vigencia {$input['fiscal_year']}.", 'ultimo' => $last]);
        }

        $this->respond([
            'status' => true,
            'rp' => $rp,
            'movimientos' => $movementTypes,
            'ultimo' => $last,
            'letras' => convertir($rp['total']),
            'pdf' => $repository->printsCertificate() ? 'rpPdf.php' : 'ccp-rpPdf.php',
            'puede_guardar' => (bool) checkPermiso('w', self::OPTION),
            'anulacion' => $this->annulment($input['fiscal_year'], $number),
        ]);
    }

    /**
     * The staff members a supervisor is picked from.
     */
    public function getSupervisores(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new RpRepository(Database::connection()))->supervisors()]);
    }

    /**
     * POST the edit (see EdicionRp::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $edit = EdicionRp::fromInput($_POST);
            $db = Database::connection();
            $rps = new RpBasicoQuery($db, new SaldoCdpQuery($db), new SaldoRpQuery($db), new CdpBasicoCatalog($db));
            (new EdicionRpRecorder($db, $rps))->update($edit, $this->auditFor(self::OPTION));
        } catch (InvalidRpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se actualizó el Registro Presupuestal Nº {$edit->number} correctamente."]);
    }

    /**
     * For whoever may annul: whether the RP can be annulled and, if not, why.
     *
     * @return array{posible: bool, motivo: string}|null
     */
    private function annulment(string $fiscalYear, int $number): ?array
    {
        if (! checkPermiso('d', self::OPTION)) {
            return null;
        }
        $db = Database::connection();
        $refusal = (new AnulacionRpRecorder($db, new SaldoRpQuery($db)))->refusal($fiscalYear, $number);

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
