<?php

namespace App\Http\Controllers\Presupuesto\Procesos\SolicitudCdp;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\ReadsCdpAudit;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\SolicitudCdp\BusquedaRubroSolicitud;
use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpQuery;
use Modules\Presupuesto\SolicitudCdp\BusquedaSolicitudCdpSpreadsheet;
use Modules\Presupuesto\SolicitudCdp\CertificadoPaaParaSolicitud;
use Modules\Presupuesto\SolicitudCdp\CertificadoParaSolicitud;
use Modules\Presupuesto\SolicitudCdp\CertificadosPaaQuery;
use Modules\Presupuesto\SolicitudCdp\CertificadosProyectoQuery;
use Modules\Presupuesto\SolicitudCdp\EdicionSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\InvalidSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\NuevaSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\RubroCertificado;
use Modules\Presupuesto\SolicitudCdp\SaldoSolicitudQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpCatalog;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpEncontrada;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpQuery;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpRecorder;
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpSearch;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > Solicitud de CDP: creates a CDP request (replaces
 * plan-creaSolicitudCdp.php), searches the requests and exports them to
 * Excel (replaces plan-buscaSolicitudCdp.php and plan-solicitudCdpExcel.php),
 * and shows a request, lets users change its date, purpose and future years
 * (while it is pending, all of it), annul it and print it
 * (replaces plan-visualizarSolicitudCdp.php). The logic lives in
 * Modules\Presupuesto\SolicitudCdp; the PDF is still printed by
 * solicitudCdpPdf.php, which reads the fields the legacy form posted.
 */
class SolicitudCdpController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option the legacy pages checked, which carries the permissions. */
    private const string OPTION = 'presupuesto/procesos/solicitud-cdp/crear';

    private const string BASE_URL = '/presupuesto/procesos/solicitud-cdp/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/solicitud-cdp/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('r');
        // ?certificado=: el id del certificado de proyecto del que sale, desde Planeación.
        $data['certificado'] = max(0, (int) ($_GET['certificado'] ?? 0));
        // ?certificado_paa=: el id del certificado del plan de adquisiciones con que se soporta, desde Almacén.
        $data['certificado_paa'] = max(0, (int) ($_GET['certificado_paa'] ?? 0));

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ];
        $this->page('Crear', 1, 'crear', 'solicitud_cdp.js', $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['vigencia'] = $this->fiscalYear();
        $data['areas'] = (new SolicitudCdpCatalog($this->db()))->areas();
        $this->page('Buscar', 3, 'buscar', 'solicitud_cdp_buscar.js', $data);
    }

    /**
     * GET ver/{consecutivo}?vigencia=: the request of that number, of the
     * user's fiscal year when none is given.
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');
        $fiscalYear = preg_match('/^\d{4}$/', (string) ($_GET['vigencia'] ?? '')) === 1 ? (string) $_GET['vigencia'] : $this->fiscalYear();
        $number = (int) $consecutivo;

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso('u', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number.'?vigencia='.$fiscalYear],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'anular' => ['mostrar' => (bool) checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
        ];
        $data['consecutivo'] = $number;
        $data['vigencia'] = $fiscalYear;
        $this->page('Ver', 2, 'ver', 'solicitud_cdp.js', $data);
    }

    /**
     * The lists the screens pick from.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);
        $catalog = new SolicitudCdpCatalog($this->db());
        $fiscalYear = $this->fiscalYear();

        $this->respond([
            'status' => true,
            'vigencia' => $fiscalYear,
            'fecha_minima' => $catalog->latestPendingDate(),
            'areas' => $catalog->areas(),
            'dependencias' => $catalog->budgetSections(),
            'vigencias_gasto' => $catalog->expenseValidities(),
            'detalles_sectoriales' => $catalog->sectoralDetails(),
            'sectoriales_gasto' => $catalog->sectoralExpenses(),
            'politicas_publicas' => $catalog->publicPolicies(),
            'entidad' => $catalog->entity(),
        ]);
    }

    /**
     * POST budget_type: the expense types of an operating budget type.
     */
    public function getTiposGasto(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new SolicitudCdpCatalog($this->db()))->expenseTypes((string) ($_POST['budget_type'] ?? ''))]);
    }

    /**
     * POST line_type (1 operating, 2 investment), expense_type: the accounts a line may take.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new SolicitudCdpCatalog($this->db()))->accounts((string) ($_POST['line_type'] ?? ''), (string) ($_POST['expense_type'] ?? ''))]);
    }

    /**
     * POST account: its CPC codes, empty when it takes none.
     */
    public function getCpc(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new SolicitudCdpCatalog($this->db()))->cpc((string) ($_POST['account'] ?? ''))]);
    }

    /**
     * POST budget_type (1 funcionamiento, 2 inversión, 4 deuda, 5 gastos de
     * operación), expense_type (comienzo de la cuenta, 2.1.2), texto, rubro
     * (escrito completo), page, per_page, los filtros
     * (FiltrosRubro::fromInput()), con_filtros y request_id al editar: una
     * página de rubros con el saldo que valida la solicitud
     * (BusquedaRubroSolicitud); con con_filtros, también las opciones de los
     * filtros.
     */
    public function getRubros(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['budget_type' => 'required|in:1,2,4,5', 'expense_type' => 'nullable|string']);

        $db = $this->db();
        $busqueda = new BusquedaRubroSolicitud($db, new CatalogoRubros($db), $this->fiscalYear(), $this->requestId());
        $resultado = $busqueda->buscar(
            $input['budget_type'],
            trim((string) ($input['expense_type'] ?? '')),
            mb_substr(trim((string) ($_POST['texto'] ?? '')), 0, 100),
            mb_substr(trim((string) ($_POST['rubro'] ?? '')), 0, 120),
            max(1, (int) ($_POST['page'] ?? 1)),
            min(100, max(1, (int) ($_POST['per_page'] ?? 25))),
            FiltrosRubro::fromInput($_POST),
        );

        $this->respond([
            'status' => true,
            'data' => $resultado['filas'],
            'total' => $resultado['total'],
            'paginas' => $resultado['paginas'],
            'filtros' => ($_POST['con_filtros'] ?? '') === '1' ? $busqueda->opcionesFiltro($input['budget_type']) : null,
        ]);
    }

    /**
     * POST request_id al editar: los certificados de proyecto vigentes de la
     * vigencia del usuario, con lo que a cada uno le queda por solicitar.
     */
    public function getCertificados(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(
                static fn (CertificadoParaSolicitud $certificado): array => $certificado->toArray(),
                (new CertificadosProyectoQuery($this->db()))->deVigencia($this->fiscalYear(), $this->requestId()),
            ),
        ]);
    }

    /**
     * POST request_id al editar: los certificados del plan de adquisiciones
     * vigentes de la vigencia del usuario, con lo que queda por solicitar.
     */
    public function getCertificadosPaa(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(
                static fn (CertificadoPaaParaSolicitud $certificado): array => $certificado->toArray(),
                (new CertificadosPaaQuery($this->db()))->deVigencia($this->fiscalYear(), $this->requestId()),
            ),
        ]);
    }

    /**
     * POST ids (JSON) y request_id al editar: esos certificados, con el saldo
     * de Presupuesto de cada rubro.
     */
    public function getRubrosCertificados(): void
    {
        $this->requirePermission('r', json: true);
        $ids = json_decode((string) ($_POST['ids'] ?? ''), true);
        $db = $this->db();
        $saldos = new SaldoSolicitudQuery($db);

        $data = [];
        foreach ((new CertificadosProyectoQuery($db))->deIds(array_map(intval(...), is_array($ids) ? $ids : []), $this->requestId()) as $certificado) {
            if (! $certificado->vigente || $certificado->vigencia !== $this->fiscalYear()) {
                $this->respond(['status' => false, 'msg' => "El certificado de proyecto {$certificado->consecutivo} de {$certificado->vigencia} no se puede usar en una solicitud de {$this->fiscalYear()}."]);
            }
            $data[] = $certificado->toArray(array_map(fn (RubroCertificado $rubro): float => $saldos->balance($rubro->linea, $certificado->vigencia, $this->requestId()), $certificado->rubros));
        }

        $this->respond(['status' => $data !== [], 'msg' => $data === [] ? 'El certificado de proyecto no existe.' : '', 'data' => $data]);
    }

    /**
     * POST the new request (see NuevaSolicitudCdp::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $created = $this->recorder()->create(NuevaSolicitudCdp::fromInput($_POST), $this->fiscalYear(), $this->requestAudit());
        } catch (InvalidSolicitudCdp $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La solicitud {$created['number']} se guardó con éxito.", 'consecutivo' => $created['number'], 'vigencia' => $this->fiscalYear()]);
    }

    /**
     * POST los filtros de SolicitudCdpSearch: una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = SolicitudCdpSearch::fromInput($this->fiscalYear(), $_POST);
        $query = new BusquedaSolicitudCdpQuery($this->db());
        $result = $query->search($search);

        $this->respond([
            'status' => true,
            'data' => array_map(fn (SolicitudCdpEncontrada $row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
            'estados' => $query->statusTotals($search),
        ]);
    }

    /**
     * POST the filters: the Excel of every request they find.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = SolicitudCdpSearch::fromInput($this->fiscalYear(), [...$_POST, 'por_pagina' => '']);
        $rows = (new BusquedaSolicitudCdpQuery($this->db()))->search($search)['rows'];
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $spreadsheet = (new BusquedaSolicitudCdpSpreadsheet(Issuer::current(Database::mysqli()), $search, $rows, $generatedAt, Branding::logoPath()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BusquedaSolicitudCdpSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST fiscal_year, number: the request as the screen shows it, whether
     * its lines may change and, for whoever may annul, why it cannot be.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => 'required|digits:4', 'number' => 'required|integer|min:1']);

        $db = $this->db();
        $query = new SolicitudCdpQuery($db, new SolicitudCdpCatalog($db));
        $id = $query->idOf($input['fiscal_year'], (int) $input['number']);
        $request = $id === null ? null : $query->find($id);
        if ($request === null) {
            $this->respond(['status' => false, 'msg' => "La solicitud {$input['number']} no existe en la vigencia {$input['fiscal_year']}."]);
        }
        $refusal = $this->recorder()->refusal($id);
        $canEdit = (bool) checkPermiso('u', self::OPTION) && $request['status'] !== SolicitudCdpRecorder::ANNULLED;

        $this->respond([
            'status' => true,
            'solicitud' => $request,
            'puede_guardar' => $canEdit,
            ...$this->recorder()->dateRange($input['fiscal_year'], (int) $input['number']),
            'puede_editar_rubros' => $canEdit && $refusal === null,
            'motivo_rubros' => $refusal ?? '',
            'anulacion' => checkPermiso('d', self::OPTION) ? ['posible' => $refusal === null, 'motivo' => $refusal ?? ''] : null,
        ]);
    }

    /**
     * POST the edit (see EdicionSolicitudCdp::fromInput()).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $this->recorder()->update(EdicionSolicitudCdp::fromInput($_POST), $this->requestAudit());
        } catch (InvalidSolicitudCdp $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'La solicitud se actualizó con éxito.']);
    }

    /**
     * POST id: annuls a pending request without a CDP.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, ['id' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['id'], $this->requestAudit());
        } catch (InvalidSolicitudCdp $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'La solicitud se anuló con éxito.']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $type, int $typeNumber, string $view, string $script, array $data): void
    {
        $data['titulo_pagina'] = 'Solicitud de CDP';
        $data['nombre_tipo_pagina'] = $type;
        $data['tipo_pagina'] = $typeNumber;
        $data['vue'] = true;
        // Piloto de la librería de estilos (docs/es/presupuesto/solicitud-cdp.md, "Piloto del stylebook").
        $data['stylebook'] = true;
        $data['js'] = 'Presupuesto/Procesos/SolicitudCdp/'.$script;
        $this->view->getView($this, 'Presupuesto/Procesos/SolicitudCdp/'.$view, $data, true);
    }

    private function recorder(): SolicitudCdpRecorder
    {
        $db = $this->db();

        return new SolicitudCdpRecorder($db, new SaldoSolicitudQuery($db), new SolicitudCdpCatalog($db));
    }

    private function requestAudit(): \Modules\Presupuesto\Cdp\AuditoriaCdp
    {
        return $this->auditFor(self::OPTION);
    }

    /**
     * The user's fiscal year, which a new request takes and the search lists.
     */
    private function fiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
    }

    /** La solicitud que se edita, cuyos rubros no cuentan como pedidos; null al crear. */
    private function requestId(): ?int
    {
        $id = (int) ($_POST['request_id'] ?? 0);

        return $id > 0 ? $id : null;
    }

    private function db(): Connection
    {
        return Database::connection();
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
