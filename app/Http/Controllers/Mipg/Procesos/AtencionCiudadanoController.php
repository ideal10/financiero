<?php

namespace App\Http\Controllers\Mipg\Procesos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\TerceroSearch;
use Modules\Mipg\AtencionCiudadano\ArchivosRadicacion;
use Modules\Mipg\AtencionCiudadano\InvalidRadicacion;
use Modules\Mipg\AtencionCiudadano\NuevaRadicacion;
use Modules\Mipg\AtencionCiudadano\Radicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\AtencionCiudadano\RadicacionListado;
use Modules\Mipg\AtencionCiudadano\RadicacionPdf;
use Modules\Mipg\AtencionCiudadano\RadicacionRecorder;
use Modules\Mipg\AtencionCiudadano\RadicacionRepository;
use Modules\Mipg\AtencionCiudadano\RadicacionSearch;
use Modules\Mipg\AtencionCiudadano\SelloRadicacionPdf;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Herramientas MIPG > Procesos > Atención al Ciudadano: buscar (with its
 * PDF and Excel), crear and ver, which also edits a filing nobody has seen
 * yet, annuls it and prints its report, receipt and stamp. Replaces
 * plan-acradicacionbuscar.php, plan-acradicacion.php,
 * plan-acradicacionmirar.php, plan-acradicacionmodificar.php and their PDF
 * pages, which were deleted. The logic lives in
 * Modules\Mipg\AtencionCiudadano; this controller only reads the request
 * and answers.
 */
class AtencionCiudadanoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'mipg/procesos/atencion-ciudadano/buscar';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'plan-acradicacionbuscar';

    /** The options that let the user create third parties: the current path and the former one. */
    private const array THIRD_PARTY_OPTIONS = ['parametrizacion/tesoreria/terceros/buscar', 'teso-buscaterceros'];

    private const string SEARCH_URL = '/mipg/procesos/atencion-ciudadano/buscar';

    private const string CREATE_URL = '/mipg/procesos/atencion-ciudadano/crear';

    private const string VIEW_URL = '/mipg/procesos/atencion-ciudadano/ver/';

    private const string MODULE_URL = '/principal/modulo/herramientas-mipg';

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
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdfListado()'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['puede_crear_tercero'] = $this->canCreateThirdParties();
        $this->render('crear', 'Crear', 1, $data);
    }

    /**
     * The filing, editable while nobody has seen, answered or annulled it
     * and the user may write; read-only otherwise.
     *
     * @param  string  $numero  the filing's number
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $filing = $this->repository()->find($number);
        $canWrite = (bool) checkPermiso('w', $this->option());
        $isEditable = $canWrite && $filing !== null && $filing->status->editable;
        $data['botones'] = [
            'nuevo' => ['mostrar' => $canWrite, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => $isEditable, 'funcion' => 'save()'],
            'anular' => ['mostrar' => $canWrite && $filing !== null && $filing->status->annullable, 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.self::MODULE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $filing !== null, 'funcion' => "imprimir('pdf')"],
            'otros_botones' => $filing === null ? [] : [
                ['titulo' => 'Constancia', 'evento' => '@click', 'funcion' => "imprimir('constancia')", 'icono' => ''],
                ['titulo' => 'Sello', 'evento' => '@click', 'funcion' => "imprimir('sello')", 'icono' => ''],
            ],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $isEditable;
        $data['puede_crear_tercero'] = $this->canCreateThirdParties();
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * The types and dependencies Buscar filters by.
     */
    public function getFiltros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'tipos' => $this->catalog()->types(),
            'dependencias' => $this->catalog()->dependencies(),
            'procesos' => RadicacionSearch::PROCESSES,
        ]);
    }

    /**
     * POST the filters (see RadicacionSearch::fromInput()): one page of filings.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = RadicacionSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * What the form of a new filing needs.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'fecha' => $this->now()->format('Y-m-d'), ...$this->formOptions()]);
    }

    /**
     * POST buscar: the third parties whose name or document has the text.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->text('buscar'))]);
    }

    /**
     * POST documento: the third party with their contact details.
     */
    public function getTercero(): void
    {
        $this->requirePermission('w', json: true);

        $sender = $this->catalog()->sender($this->text('documento'));
        $this->respond($sender === null ? ['status' => false, 'msg' => 'El documento del tercero no existe o no está activo.'] : ['status' => true, 'tercero' => $sender]);
    }

    /**
     * POST numero: the filing as Ver shows it, its neighbors and, when it
     * may be edited, what the form needs.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['numero' => 'required|integer|min:0']);

        $number = (int) $input['numero'];
        $repository = $this->repository();
        $filing = $repository->find($number);
        if ($filing === null) {
            $this->respond(['status' => false, 'msg' => "La radicación {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $canEdit = checkPermiso('w', $this->option()) && $filing->status->editable;
        $this->respond([
            'status' => true,
            'radicacion' => $this->withLinks($filing),
            'vecinos' => $repository->neighbors($number),
            'puede_cambiar' => $canEdit,
            ...($canEdit ? $this->formOptions($filing->type['code']) : []),
        ]);
    }

    /**
     * POST the form (see NuevaRadicacion::fromInput()) and archivos[]; with
     * numero it edits that filing.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $number = (int) $this->text('numero');
        $isNew = $number === 0;
        try {
            $filing = NuevaRadicacion::fromInput($_POST);
            $uploads = ArchivosRadicacion::fromUpload($_FILES['archivos'] ?? null);
            if ($isNew) {
                $number = $this->recorder()->create($filing, $uploads, $this->userDocument(), $this->now()->format('Y-m-d H:i:s'), $this->audit());
            } else {
                $this->recorder()->update($number, $filing, $uploads, $this->userDocument(), $this->now()->format('Y-m-d H:i:s'), $this->audit());
            }
        } catch (InvalidRadicacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $isNew ? "Guardada la radicación {$number}." : "Modificada la radicación {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST numero.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['numero' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['numero'], $this->audit());
        } catch (InvalidRadicacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulada la radicación {$input['numero']}."]);
    }

    /**
     * POST the filters: every filing found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $spreadsheet = $this->listing()->spreadsheet();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RadicacionListado::EXCEL_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters: every filing found, as a PDF.
     */
    public function pdfListado(): void
    {
        $this->requirePermission('r');

        $this->listing()->pdf((string) ($_SESSION['nickusu'] ?? ''), (string) getRealIP())->Output(RadicacionListado::PDF_NAME, 'I');
        die();
    }

    /**
     * POST numero: the filing with its responsibles, answer and files.
     */
    public function pdf(): void
    {
        $this->document()->report()->Output('radicacion_'.(int) $this->text('numero').'.pdf', 'I');
        die();
    }

    /**
     * POST numero: the citizen's copy and the entity's.
     */
    public function constancia(): void
    {
        $this->document()->receipt()->Output('constancia_'.(int) $this->text('numero').'.pdf', 'I');
        die();
    }

    /**
     * POST numero: the stamp for the filed document.
     */
    public function sello(): void
    {
        $filing = $this->requestedFiling();
        (new SelloRadicacionPdf(Issuer::current(Database::mysqli()), $filing))->render()->Output('sello_'.$filing->number.'.pdf', 'I');
        die();
    }

    private function document(): RadicacionPdf
    {
        return new RadicacionPdf(
            Issuer::current(Database::mysqli()),
            $this->requestedFiling(),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) getRealIP(),
            'assets/img/anulado.png',
        );
    }

    private function requestedFiling(): Radicacion
    {
        $this->requirePermission('r');

        $filing = $this->repository()->find((int) $this->text('numero'));
        if ($filing === null) {
            http_response_code(404);
            die();
        }

        return $filing;
    }

    private function listing(): RadicacionListado
    {
        $search = RadicacionSearch::fromInput($_POST)->all();
        $dependencies = array_column($this->catalog()->dependencies(), 'name', 'code');

        return new RadicacionListado(
            Issuer::current(Database::mysqli()),
            $search->labels($this->catalog()->typeOf((int) $search->type)['name'] ?? '', $dependencies[(int) $search->dependency] ?? ''),
            $this->repository()->search($search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
    }

    /**
     * The filing with the download URL of each file and whether each
     * responsible still has an active user.
     *
     * @return array<string, mixed>
     */
    private function withLinks(Radicacion $filing): array
    {
        $files = $this->files();
        $users = Identity::users()->manyByDocuments(array_column($filing->responsibles, 'document'));
        $responsible = fn (array $row): array => [
            ...$row,
            'user_active' => ($users[$row['document']] ?? null)?->active ?? false,
            'files' => array_map(fn (string $name): array => ['name' => $name, 'url' => $files->answerUrl($row['id'], $name)], $row['files']),
        ];
        $data = $filing->toArray();

        return [
            ...$data,
            'responsibles' => array_map($responsible, $data['responsibles']),
            'history' => array_map($responsible, $data['history']),
            'files' => array_map(fn (array $file): array => [...$file, 'url' => $files->attachmentUrl($filing->number, $file['name'])], $filing->files),
        ];
    }

    /**
     * @return array{tipos: list<array<string, mixed>>, recepciones: array<string, string>, funcionarios: list<array<string, mixed>>}
     */
    private function formOptions(?int $currentType = null): array
    {
        $employees = $this->catalog()->employees();
        $users = Identity::users()->manyByDocuments(array_column($employees, 'document'));

        return [
            'tipos' => $this->catalog()->types($currentType),
            'recepciones' => RadicacionCatalog::RECEPTIONS,
            'funcionarios' => array_map(fn (array $employee): array => [...$employee, 'user_active' => ($users[$employee['document']] ?? null)?->active ?? false], $employees),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Atención al Ciudadano';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['js'] = 'Mipg/Procesos/atencion_ciudadano.js';
        $this->view->getView($this, 'Mipg/Procesos/AtencionCiudadano/'.$view, $data, true);
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function catalog(): RadicacionCatalog
    {
        return new RadicacionCatalog(Database::connection());
    }

    private function files(): ArchivosRadicacion
    {
        return new ArchivosRadicacion(Storage::uploads());
    }

    private function recorder(): RadicacionRecorder
    {
        return new RadicacionRecorder(Database::mysqli(), $this->catalog(), $this->files());
    }

    private function repository(): RadicacionRepository
    {
        return new RadicacionRepository(Database::connection(), $this->now()->format('Y-m-d'));
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
    }

    /**
     * Whether to offer the shortcut to Terceros > Crear, which checks the
     * permission again. Read from the session, already loaded by
     * requirePermission(): checkPermiso() with another option would leave
     * that one as the current one.
     */
    private function canCreateThirdParties(): bool
    {
        foreach (self::THIRD_PARTY_OPTIONS as $option) {
            if (isset($_SESSION['opciones_permisos'][$option])) {
                return (bool) ($_SESSION['opciones_permisos'][$option]['w'] ?? false);
            }
        }

        return false;
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->option())) {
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
