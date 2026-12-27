<?php

namespace App\Http\Controllers\Presupuesto\Procesos\RegistroContrato;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use App\Identity\Identity;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Connection;
use Modules\Contabilidad\TerceroSearch;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Contratacion\PlantillaContrato;
use Modules\Contratacion\PlantillaContratoLibrary;
use Modules\Contratacion\RegistroContrato\BusquedaRegistroContratoQuery;
use Modules\Contratacion\RegistroContrato\BusquedaRegistroContratoSpreadsheet;
use Modules\Contratacion\RegistroContrato\DocumentoContrato;
use Modules\Contratacion\RegistroContrato\DocumentoContratoStore;
use Modules\Contratacion\RegistroContrato\InvalidRegistroContrato;
use Modules\Contratacion\RegistroContrato\PlantillaContratoFields;
use Modules\Contratacion\RegistroContrato\PlantillaInventarioReader;
use Modules\Contratacion\RegistroContrato\PlantillaInventarioSpreadsheet;
use Modules\Contratacion\RegistroContrato\RegistroContratoCatalog;
use Modules\Contratacion\RegistroContrato\RegistroContratoEncontrado;
use Modules\Contratacion\RegistroContrato\RegistroContratoForm;
use Modules\Contratacion\RegistroContrato\RegistroContratoPdf;
use Modules\Contratacion\RegistroContrato\RegistroContratoQuery;
use Modules\Contratacion\RegistroContrato\RegistroContratoRecorder;
use Modules\Contratacion\RegistroContrato\RegistroContratoRepository;
use Modules\Contratacion\RegistroContrato\RegistroContratoSearch;
use Modules\Contratacion\RegistroContrato\TipoContrato;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpWord\TemplateProcessor;
use Throwable;

/**
 * Presupuesto > Registro de contratos: creates a contract registration
 * (replaces ccp-registroContratoCrear.php), searches and annuls them
 * (replaces ccp-registroContratoBuscar.php), and edits one, with its files,
 * additions, PDF, minuta and start record (replaces
 * ccp-registroContratoEditar.php and presupuesto_ccpet/registroContrato/).
 * The logic lives in Modules\Contratacion\RegistroContrato; this controller
 * only reads the request and answers.
 */
class RegistroContratoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'presupuesto/procesos/registro-contrato/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'ccp-registroContratoCrear';

    private const string ROUTE = '/presupuesto/procesos/registro-contrato/';

    private const string TITLE = 'Registro de contratos';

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

    /**
     * The legacy page asked for the write permission to open it.
     */
    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::ROUTE.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::ROUTE.'crear'],
            'atras' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
        ];
        $data['id'] = 0;
        $this->page('Crear', 1, 'crear', 'registro_contrato_formulario.js', $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'url' => URL.self::ROUTE.'crear'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->page('Buscar', 3, 'buscar', 'registro_contrato_buscar.js', $data);
    }

    public function editar(string $id): void
    {
        $this->requirePermission('r');
        $id = preg_match('/^\d{1,10}$/', $id) === 1 ? (int) $id : 0;

        $data['botones'] = [
            'nuevo' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'url' => URL.self::ROUTE.'crear'],
            'guardar' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::ROUTE.'editar/'.$id],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'anular' => ['mostrar' => (bool) checkPermiso('d', $this->option()), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::ROUTE.'buscar?documento='.$id],
        ];
        $data['id'] = $id;
        $this->page('Editar', 2, 'editar', 'registro_contrato_formulario.js', $data);
    }

    /**
     * The lists the form picks from.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);
        $catalog = $this->catalog();

        $this->respond([
            'status' => true,
            'vigencia' => $this->fiscalYear(),
            'hoy' => $this->now()->format('Y-m-d'),
            'tipos_gobernacion' => $catalog->governmentTypes(),
            'tipos_secop' => $catalog->secopTypes(),
            'tipos_contrato' => TipoContrato::options(),
            'areas' => $catalog->areas(),
            'documentos' => array_map(static fn (DocumentoContrato $kind): array => ['key' => $kind->value, 'stage' => $kind->stage(), 'label' => $kind->label(), 'many' => $kind->takesMany()], DocumentoContrato::cases()),
        ]);
    }

    /**
     * POST date_from, date_to (Y-m-d), area, number, text, per_page ('' for all), page:
     * the CDPs a new registration may take.
     */
    public function getCdps(): void
    {
        $this->requirePermission('r', json: true);
        $date = static fn (string $key, string $default): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', self::text($key)) === 1 ? self::text($key) : $default;
        $perPage = self::perPage();
        $result = $this->catalog()->cdps(
            $date('date_from', $this->now()->format('Y').'-01-01'),
            $date('date_to', $this->now()->format('Y-m-d')),
            (int) self::text('area'),
            (int) self::text('number'),
            self::text('text'),
            $perPage,
            max(1, (int) self::text('page')),
        );

        $this->respond(['status' => true, 'data' => $result['rows'], 'total' => $result['total'], 'paginas' => self::pages($result['total'], $perPage)]);
    }

    /**
     * POST cdp, fiscal_year: what the CDP's request brings to the registration.
     */
    public function getSolicitud(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['cdp' => 'required|integer|min:1', 'fiscal_year' => 'required|digits:4']);

        $this->respond(['status' => true, 'solicitud' => $this->catalog()->request((int) $input['cdp'], $input['fiscal_year'])]);
    }

    /**
     * POST keyword and person (1 legal entity, 2 natural person, empty for
     * both): the active third parties with those words in their document or name.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...(new TerceroSearch($this->db()))->find(self::text('keyword'), self::text('person'))]);
    }

    /**
     * POST document: the third party's id (to open it in Terceros), name,
     * bank accounts and the post it holds (for a supervisor).
     */
    public function getTercero(): void
    {
        $this->requirePermission('r', json: true);
        $document = self::text('document');
        $catalog = $this->catalog();
        $name = $catalog->thirdPartyName($document);
        if ($name === null) {
            $this->respond(['status' => false, 'msg' => 'El tercero no existe. Este tercero no esta creado en el sistema.']);
        }

        $this->respond(['status' => true, 'id' => $catalog->thirdPartyId($document), 'nombre' => $name, 'cuentas' => $catalog->bankAccounts($document), 'cargo' => $catalog->supervisorPost($document)]);
    }

    /**
     * POST fiscal_year, text, per_page, page: the registrations an addition may extend.
     */
    public function getPrincipales(): void
    {
        $this->requirePermission('r', json: true);
        $fiscalYear = preg_match('/^\d{4}$/', self::text('fiscal_year')) === 1 ? self::text('fiscal_year') : $this->fiscalYear();
        $perPage = self::perPage();
        $result = $this->catalog()->principals($fiscalYear, self::text('text'), $perPage, max(1, (int) self::text('page')));

        $this->respond(['status' => true, 'vigencia' => $fiscalYear, 'data' => $result['rows'], 'total' => $result['total'], 'paginas' => self::pages($result['total'], $perPage)]);
    }

    /**
     * POST text, unspsc, per_page, page: warehouse articles.
     */
    public function getArticulos(): void
    {
        $this->requirePermission('r', json: true);
        $perPage = self::perPage();
        $result = $this->catalog()->articles(self::text('text'), self::text('unspsc'), $perPage, max(1, (int) self::text('page')));

        $this->respond(['status' => true, 'data' => $result['rows'], 'total' => $result['total'], 'paginas' => self::pages($result['total'], $perPage)]);
    }

    /**
     * The Excel template to load warehouse articles.
     */
    public function plantillaInventario(): void
    {
        $this->requirePermission('r');
        $spreadsheet = (new PlantillaInventarioSpreadsheet($this->catalog()->allArticles()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.PlantillaInventarioSpreadsheet::fileName($this->now()->format('Ymd_His')).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST file: the articles of a filled template, or its errors by row.
     */
    public function cargarInventario(): void
    {
        $this->requirePermission('r', json: true);
        $file = $_FILES['file'] ?? null;
        if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
            $this->respond(['status' => false, 'msg' => 'Suba la plantilla generada por el sistema (.xlsx).']);
        }

        try {
            $spreadsheet = IOFactory::load((string) $file['tmp_name']);
        } catch (Throwable) {
            $this->respond(['status' => false, 'msg' => 'No fue posible leer la plantilla. Verifique que corresponda al formato generado por el sistema.']);
        }
        $catalog = $this->catalog();
        $result = (new PlantillaInventarioReader(static fn (string $code): ?array => $catalog->article($code)))->read($spreadsheet);
        if ($result['errors'] !== []) {
            $this->respond(['status' => false, 'msg' => 'Se encontraron errores en la plantilla de inventario.', 'errores' => $result['errors']]);
        }

        $this->respond(['status' => true, 'msg' => 'Plantilla cargada correctamente.', 'data' => $result['items']]);
    }

    /**
     * POST the new registration (see RegistroContratoForm::fromInput()) and
     * its files, under the DocumentoContrato keys.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $created = $this->recorder()->create(RegistroContratoForm::fromInput($_POST), $this->audit());
        } catch (InvalidRegistroContrato $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $warnings = $this->attachFiles($created['id'], $created['number']);

        $this->respond([
            'status' => true,
            'msg' => "El registro de contrato {$created['number']} se guardó con éxito.",
            'avisos' => $warnings,
            'id' => $created['id'],
        ]);
    }

    /**
     * POST id and the edited registration (see RegistroContratoForm::fromInput()) with new files.
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $id = (int) self::text('id');

        try {
            $this->recorder()->update($id, RegistroContratoForm::fromInput($_POST), $this->audit());
        } catch (InvalidRegistroContrato $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $number = (int) ($this->query()->find($id)['number'] ?? 0);

        $this->respond(['status' => true, 'msg' => 'El registro de contrato se actualizó con éxito.', 'avisos' => $this->attachFiles($id, $number)]);
    }

    /**
     * POST los filtros (ver RegistroContratoSearch::fromInput()): una página de registros y cuántos hay en cada estado.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);
        $search = RegistroContratoSearch::fromInput($_POST);
        $query = new BusquedaRegistroContratoQuery($this->db());
        $result = $query->search($search);

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (RegistroContratoEncontrado $row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => self::pages($result['total'], $search->perPage),
            'estados' => $query->statusTotals($search),
        ]);
    }

    /**
     * POST los filtros: el Excel de todos los registros que encuentran.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $search = RegistroContratoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $rows = (new BusquedaRegistroContratoQuery($this->db()))->search($search)['rows'];
        $spreadsheet = (new BusquedaRegistroContratoSpreadsheet(Issuer::current(Database::mysqli()), $search, $rows, $this->now()->format('d/m/Y H:i'), Branding::logoPath()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BusquedaRegistroContratoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST id: annuls a pending registration.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul((int) self::text('id'), $this->audit());
        } catch (InvalidRegistroContrato $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El registro de contrato se anuló con éxito.']);
    }

    /**
     * POST id: the registration as the edit screen shows it, its files, the
     * registrations before and after it, and whether the user may save.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $id = (int) self::text('id');
        $registration = $this->query()->find($id);
        if ($registration === null) {
            $this->respond(['status' => false, 'msg' => 'El registro de contrato no existe.']);
        }

        $this->respond([
            'status' => true,
            'registro' => $registration,
            'documentos' => $this->documents()->files($id),
            'historial' => $this->documents()->history($id),
            'vecinos' => $this->query()->neighbors($id),
            'puede_guardar' => (bool) checkPermiso('w', $this->option()) && $registration['status'] !== RegistroContratoRecorder::ANNULLED,
        ]);
    }

    /**
     * POST id, file: marks one of the registration's files as deleted (it can be restored).
     */
    public function eliminarArchivo(): void
    {
        $this->changeFile(fn (DocumentoContratoStore $store, int $id, int $number, string $file) => $store->detach($id, $number, $file, $this->audit()), 'El archivo se eliminó. Puede restaurarlo desde el historial.');
    }

    /**
     * POST id, file: restores a deleted file of the registration.
     */
    public function restaurarArchivo(): void
    {
        $this->changeFile(fn (DocumentoContratoStore $store, int $id, int $number, string $file) => $store->restore($id, $number, $file, $this->audit()), 'El archivo se restauró.');
    }

    /**
     * Runs $change on a file of a registration that is not annulled and
     * answers the files and history left.
     *
     * @param  callable(DocumentoContratoStore, int, int, string): void  $change
     */
    private function changeFile(callable $change, string $message): never
    {
        $this->requirePermission('w', json: true);
        $id = (int) self::text('id');
        $registration = $this->query()->find($id);
        if ($registration === null || $registration['status'] === RegistroContratoRecorder::ANNULLED) {
            $this->respond(['status' => false, 'msg' => 'El registro de contrato no existe o está anulado.']);
        }

        $store = $this->documents();
        try {
            $change($store, $id, (int) $registration['number'], self::text('file'));
        } catch (InvalidRegistroContrato $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $message, 'documentos' => $store->files($id), 'historial' => $store->history($id)]);
    }

    /**
     * POST id: the PDF of the saved registration.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $registration = $this->query()->find((int) self::text('id'));
        if ($registration === null) {
            http_response_code(404);
            die();
        }

        $linkbd = Database::mysqli();
        $print = RegistroContratoQuery::printRequest($registration);
        $printedBy = Identity::users()->byDocument((string) ($_SESSION['cedulausu'] ?? ''))?->displayName ?? '';
        date_default_timezone_set('America/Bogota');
        (new RegistroContratoPdf(
            Issuer::current($linkbd),
            (new RegistroContratoRepository($this->db()))->registration($print, $printedBy),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $print->isVoided() ? ['assets/img/anulado.png'] : [],
        ))->render()->Output('registro_contrato_'.$print->number.'.pdf', 'I');
        die();
    }

    /**
     * POST id: the services contract (minuta) filled with the saved registration.
     */
    public function minuta(): void
    {
        $this->document(PlantillaContrato::ServicesContract);
    }

    /**
     * POST id: the start record filled with the saved registration.
     */
    public function actaInicio(): void
    {
        $this->document(PlantillaContrato::StartRecord);
    }

    /**
     * Streams the tenant's $template filled with the saved registration, or
     * answers 404 with the reason as JSON.
     */
    private function document(PlantillaContrato $template): never
    {
        $this->requirePermission('r', json: true);
        $registration = $this->query()->find((int) self::text('id'));
        $path = PlantillaContratoLibrary::current()->localPath($template);
        if ($registration === null || $path === null) {
            http_response_code(404);
            $this->respond(['status' => false, 'msg' => $registration === null ? 'El registro de contrato no existe.' : $template->missingMessage()]);
        }

        $words = convertir((string) $registration['value']);
        $processor = new TemplateProcessor($path);
        foreach (PlantillaContratoFields::for($template, $registration, $this->query()->printData($registration), $words) as $placeholder => $value) {
            $processor->setValue($placeholder, $value);
        }
        $file = (string) tempnam(sys_get_temp_dir(), 'contrato');
        $processor->saveAs($file);

        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="'.PlantillaContratoFields::fileName($template, (string) $registration['thirdPartyName']).'"');
        header('Content-Length: '.filesize($file));
        header('Cache-Control: must-revalidate');
        readfile($file);
        unlink($file);
        die();
    }

    /**
     * Stores the files posted under the DocumentoContrato keys: one file per
     * key, or for a kind that takes many a list of files (`<key>[]`) with
     * their names (`<key>_names[]`).
     *
     * @return list<string> the files that could not be stored, and why
     */
    private function attachFiles(int $id, int $number): array
    {
        $store = $this->documents();
        $audit = $this->audit();
        $warnings = [];
        foreach (DocumentoContrato::cases() as $kind) {
            $names = $_POST[$kind->value.'_names'] ?? [];
            foreach (self::uploads($_FILES[$kind->value] ?? null) as $index => $file) {
                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                try {
                    $store->attach($id, $number, $kind, $file, is_array($names) && is_scalar($names[$index] ?? null) ? (string) $names[$index] : '', $audit);
                } catch (InvalidRegistroContrato $e) {
                    $warnings[] = $e->getMessage();
                }
            }
        }

        return $warnings;
    }

    /**
     * One $_FILES entry as a list of files, whether it holds one file or,
     * posted as `name[]`, several.
     *
     * @return list<array{name: string, tmp_name: string, error: int, size: int}>
     */
    private static function uploads(mixed $entry): array
    {
        if (! is_array($entry) || ! isset($entry['name'])) {
            return [];
        }
        if (! is_array($entry['name'])) {
            return [$entry];
        }

        $files = [];
        foreach (array_keys($entry['name']) as $index) {
            $files[] = [
                'name' => (string) ($entry['name'][$index] ?? ''),
                'tmp_name' => (string) ($entry['tmp_name'][$index] ?? ''),
                'error' => (int) ($entry['error'][$index] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($entry['size'][$index] ?? 0),
            ];
        }

        return $files;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $type, int $typeNumber, string $view, string $script, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $type;
        $data['tipo_pagina'] = $typeNumber;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/RegistroContrato/'.$script;
        $this->view->getView($this, 'Presupuesto/Procesos/RegistroContrato/'.$view, $data, true);
    }

    /**
     * Who acts, for the two audit logs, from the session and the screen's menu option.
     */
    private function audit(): AuditoriaCdp
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditoriaCdp(
            new AuditContext((int) ($option['modulo'] ?? 0), (int) ($option['id_opcion'] ?? 0), (int) ($_SESSION['id'] ?? 0), (string) getRealIP(), $this->now()->format('Y-m-d H:i:s')),
            (string) ($_SESSION['cedulausu'] ?? ''),
            (string) ($_SESSION['usuario'] ?? ''),
            RegistroContratoRecorder::AUDIT_NAME,
        );
    }

    private function catalog(): RegistroContratoCatalog
    {
        return new RegistroContratoCatalog($this->db());
    }

    private function query(): RegistroContratoQuery
    {
        return new RegistroContratoQuery($this->db(), $this->catalog());
    }

    private function recorder(): RegistroContratoRecorder
    {
        return new RegistroContratoRecorder($this->db());
    }

    private function documents(): DocumentoContratoStore
    {
        return new DocumentoContratoStore($this->db(), Storage::uploads());
    }

    /**
     * The user's fiscal year, which the CDP and addition pickers start from.
     */
    private function fiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    private function db(): Connection
    {
        return Database::connection();
    }

    private static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    /**
     * The page size posted, null for every row.
     */
    private static function perPage(): ?int
    {
        $perPage = (int) self::text('per_page');

        return $perPage > 0 ? $perPage : null;
    }

    private static function pages(int $total, ?int $perPage): int
    {
        return $perPage === null ? 1 : max(1, (int) ceil($total / $perPage));
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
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
