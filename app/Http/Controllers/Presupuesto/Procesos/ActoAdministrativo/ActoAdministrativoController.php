<?php

namespace App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativo;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial\ConRedPresupuestal;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use App\Storage\StorageException;
use App\TenantNetwork;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoPdf;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRecorder;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRepository;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoFilters;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoPdf;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoQuery;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoSpreadsheet;
use Modules\Presupuesto\ActoAdministrativo\InvalidActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ListadoActosAdministrativos;
use Modules\Presupuesto\ActoAdministrativo\ModificacionesActoQuery;
use Modules\Presupuesto\ActoAdministrativo\NuevoActoAdministrativo;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicial;
use Modules\Presupuesto\LiquidacionPresupuesto\CierrePresupuestoInicialRecorder;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use mysqli;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > Actos administrativos: crea un acto con su documento, busca
 * los actos y los exporta a Excel y PDF, y muestra uno para editarlo,
 * anularlo e imprimirlo. Reemplaza las pantallas de Presupuesto de
 * App\Http\Controllers\Presupuesto\Procesos\ActoAdministrativoController,
 * que sigue atendiendo los actos de Planeación (plan_acuerdos). La lógica
 * está en Modules\Presupuesto\ActoAdministrativo (ver
 * docs/es/presupuesto/acto-administrativo.md).
 */
class ActoAdministrativoController extends Controller
{
    use ConRedPresupuestal;

    /** La opción del menú, que lleva los permisos. */
    private const string OPTION = 'presupuesto/procesos/acto-administrativo/crear';

    private const string BASE_URL = '/presupuesto/procesos/acto-administrativo/';

    /** La opción de la captura de presupuesto inicial, cuyo permiso `w` deja quitar el finalizado (como en la liquidación). */
    private const string CAPTURE_OPTION = 'ccp-capturapresupuestoinicial';

    /** El `auditoria.nombre_funcion` que escribía la pantalla legacy. */
    private const string AUDIT_NAME = 'Acto administrativo';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/acto-administrativo/crear');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
        ];
        $this->page('Crear', 1, 'crear', 'acto_administrativo_crear.js', $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
        ];
        $this->page('Buscar', 3, 'buscar', 'acto_administrativo_buscar.js', $data);
    }

    /**
     * GET ver/{consecutivo}: el acto de ese id (`id_acuerdo`, como en la URL
     * legacy); sin id, o con uno que no existe, el más reciente.
     */
    public function ver(string $consecutivo = ''): void
    {
        $this->requirePermission('r');
        $repository = new ActoAdministrativoRepository($this->db());
        $id = (int) $consecutivo;
        if ($id < 1 || $repository->find($id) === null) {
            $last = $repository->lastId();
            header('location: '.URL.self::BASE_URL.($last === null ? 'crear' : 'ver/'.$last));
            die();
        }

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso('u', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$id],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'anular' => ['mostrar' => (bool) checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
        ];
        $data['id'] = $id;
        $this->page('Ver', 2, 'ver', 'acto_administrativo_ver.js', $data);
    }

    /**
     * POST id: el acto como lo muestra la vista, los actos anterior y
     * siguiente, si el usuario lo puede editar, a quien puede anular, por
     * qué no se puede anular y, si el acto finalizó un presupuesto inicial,
     * su vigencia y si el usuario puede quitar el finalizado.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $repository = new ActoAdministrativoRepository($this->db());
        $id = (int) ($_POST['id'] ?? 0);
        $act = $repository->find($id);
        if ($act === null) {
            $this->respond(['status' => false, 'msg' => "El acto administrativo {$id} no existe."]);
        }
        $canAnnul = (bool) checkPermiso('d', self::OPTION);
        $liquidatedYear = (new CierrePresupuestoInicial($this->db()))->vigenciaDelActo($id);

        $this->respond([
            'status' => true,
            'acto' => [...$act->toArray(), 'fileUrl' => $this->fileUrl($act->file)],
            'anterior' => $repository->previousId($id),
            'siguiente' => $repository->nextId($id),
            'puede_editar' => (bool) checkPermiso('u', self::OPTION) && $act->status !== ActoAdministrativo::ANNULLED && $liquidatedYear === null,
            'liquidacion' => $liquidatedYear === null ? null : ['vigencia' => $liquidatedYear, 'puede_quitar' => (bool) checkPermiso('w', self::CAPTURE_OPTION)],
            'anulacion' => $canAnnul ? ['posible' => ($refusal = $this->recorder()->annulRefusal($id)) === null, 'motivo' => $refusal ?? ''] : null,
        ]);
    }

    /**
     * POST los campos (ver NuevoActoAdministrativo::fromInput()) y, si hay,
     * el documento en `file`.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $id = $this->recorder()->create(NuevoActoAdministrativo::fromInput($_POST), $this->upload(), $this->audit());
        } catch (InvalidActoAdministrativo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'errores' => $e->errors]);
        }

        $this->respond(['status' => true, 'msg' => 'El acto administrativo se guardó con éxito.', 'id' => $id]);
    }

    /**
     * POST id, los campos y, si hay, un documento nuevo en `file`.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $this->recorder()->update((int) ($_POST['id'] ?? 0), NuevoActoAdministrativo::fromInput($_POST), $this->upload(), $this->audit());
        } catch (InvalidActoAdministrativo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'errores' => $e->errors]);
        }

        $this->respond(['status' => true, 'msg' => 'Los cambios se guardaron con éxito.']);
    }

    /**
     * POST id.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul((int) ($_POST['id'] ?? 0), $this->audit());
        } catch (InvalidActoAdministrativo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha anulado correctamente.']);
    }

    /**
     * POST id, motivo: quita el finalizado del presupuesto inicial que
     * liquidó el acto, como Liquidación del presupuesto inicial (el acto
     * vuelve a activo y las capturas de la vigencia se abren en toda la red).
     */
    public function quitarFinalizado(): void
    {
        $this->requirePermission('r', json: true);
        if (! checkPermiso('w', self::CAPTURE_OPTION)) {
            $this->respond(['status' => false, 'msg' => 'Necesita permiso de escritura en Captura de presupuesto inicial para quitar el finalizado.']);
        }
        $id = (int) ($_POST['id'] ?? 0);
        $motivo = is_scalar($_POST['motivo'] ?? null) ? mb_substr(trim((string) $_POST['motivo']), 0, 1000) : '';

        try {
            $vigencia = (new CierrePresupuestoInicial($this->db()))->vigenciaDelActo($id);
            if ($vigencia === null) {
                $this->respond(['status' => false, 'msg' => 'El acto no finalizó un presupuesto inicial.']);
            }
            (new CierrePresupuestoInicialRecorder($this->db(), $this->secciones()))->reabrir($vigencia, $motivo, $this->auditContext(), self::AUDIT_NAME);
        } catch (InvalidCapturaInicial $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'errores' => $e->errors]);
        }

        $this->respond(['status' => true, 'msg' => "Se quitó el finalizado: el acto quedó activo y las capturas de {$vigencia} se pueden cambiar."]);
    }

    /**
     * POST los filtros (ver BusquedaActoAdministrativoFilters::fromInput()): una página de actos.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $result = (new BusquedaActoAdministrativoQuery($this->db()))->search($this->filters($_POST));
        $this->respond([
            'status' => true,
            'data' => array_map(fn (ActoAdministrativo $act): array => [...$act->toArray(), 'fileUrl' => $this->fileUrl($act->file)], $result['rows']),
            'total' => $result['total'],
            'paginas' => $result['pages'],
        ]);
    }

    /**
     * POST los filtros: el Excel de todos los actos que encuentran.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $spreadsheet = (new BusquedaActoAdministrativoSpreadsheet(Issuer::current(Database::mysqli()), $this->listing(), $this->now('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BusquedaActoAdministrativoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST los filtros: el PDF de todos los actos que encuentran.
     */
    public function listadoPdf(): void
    {
        $this->requirePermission('r');

        date_default_timezone_set('America/Bogota');
        (new BusquedaActoAdministrativoPdf(
            Issuer::current(Database::mysqli()),
            $this->listing(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output(BusquedaActoAdministrativoPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * GET pdf/{id}: el PDF del acto.
     */
    public function pdf(string $id): void
    {
        $this->requirePermission('r');
        $act = (new ActoAdministrativoRepository($this->db()))->find((int) $id);
        if ($act === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new ActoAdministrativoPdf(
            Issuer::current(Database::mysqli()),
            $act,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $act->status === ActoAdministrativo::ANNULLED ? ['assets/img/anulado.png'] : [],
        ))->render()->Output('acto_administrativo_'.$act->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function filters(array $input): BusquedaActoAdministrativoFilters
    {
        return BusquedaActoAdministrativoFilters::fromInput($input, $this->now('Y-m-d'));
    }

    private function listing(): ListadoActosAdministrativos
    {
        $filters = $this->filters([...$_POST, 'per_page' => '']);

        return new ListadoActosAdministrativos($filters, (new BusquedaActoAdministrativoQuery($this->db()))->search($filters)['rows']);
    }

    /**
     * El documento cargado, o null si no se envió ninguno.
     *
     * @return array{name?: string, tmp_name?: string, error?: int, size?: int}|null
     */
    private function upload(): ?array
    {
        $file = $_FILES['file'] ?? null;
        if (! is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    /**
     * El enlace file.php del documento del acto, o '' si no tiene.
     */
    private function fileUrl(string $file): string
    {
        if ($file === '') {
            return '';
        }
        try {
            return Storage::uploads()->url(ActoAdministrativoRecorder::DIRECTORY.$file);
        } catch (StorageException) {
            return '';
        }
    }

    private function recorder(): ActoAdministrativoRecorder
    {
        $db = $this->db();

        return new ActoAdministrativoRecorder($db, Storage::uploads(), new ModificacionesActoQuery($this->modificationDatabases($db)));
    }

    /**
     * Las bases cuyas modificaciones presupuestales pueden usar un acto: la
     * propia y las de la red que entran al reporte CUIPO, como las listaba
     * getBases().
     *
     * @return array<string, \Closure(): mysqli>  nombre de la base => la abre
     */
    private function modificationDatabases(Connection $db): array
    {
        $own = $db->getDatabaseName();
        $databases = [$own => fn (): mysqli => Database::mysqli()];
        foreach (TenantNetwork::members(['in_cuipo_report' => true]) as $member) {
            if ($member['base'] === $own) {
                continue;
            }
            $databases[$member['nombre'] !== '' ? $member['nombre'] : $member['base']] = fn (): mysqli => Database::mysqli($member['base'], $member['usuario'], persistent: false);
        }

        return $databases;
    }

    /**
     * Quién actúa, desde dónde y cuándo, para las dos auditorías; el nombre
     * de la función es el que escribía la pantalla legacy.
     */
    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(
            $this->auditContext(),
            (string) ($_SESSION['cedulausu'] ?? ''),
            (string) ($_SESSION['usuario'] ?? ''),
            self::AUDIT_NAME,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $type, int $typeNumber, string $view, string $script, array $data): void
    {
        $data['titulo_pagina'] = 'Acto administrativo';
        $data['nombre_tipo_pagina'] = $type;
        $data['tipo_pagina'] = $typeNumber;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/ActoAdministrativo/'.$script;
        $this->view->getView($this, 'Presupuesto/Procesos/ActoAdministrativo/'.$view, $data, true);
    }

    private function auditContext(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now('Y-m-d H:i:s'),
        );
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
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
