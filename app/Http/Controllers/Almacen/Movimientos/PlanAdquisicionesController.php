<?php

namespace App\Http\Controllers\Almacen\Movimientos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Almacen\Adquisiciones\ConstanciaPaaPdf;
use Modules\Almacen\Adquisiciones\DatosPaa;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\LineaPaa;
use Modules\Almacen\Adquisiciones\ListadoPaaPdf;
use Modules\Almacen\Adquisiciones\ListadoPaaSpreadsheet;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\PaaCatalog;
use Modules\Almacen\Adquisiciones\PaaRepository;
use Modules\Almacen\Adquisiciones\PaaSearch;
use Modules\Almacen\Adquisiciones\RegistroPaaRecorder;
use Modules\Almacen\Adquisiciones\UsoPaa;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Almacén > Movimientos > Plan anual de adquisiciones: buscar (with its PDF
 * and Excel), crear and ver, which also edits and annuls an entry nothing
 * uses yet and prints its registration statement. Replaces
 * plan-plancomprasbuscar.php, plan-planAnualCompras.php and
 * plan-planAnualComprasEditar.php, which were deleted. The logic lives in
 * Modules\Almacen\Adquisiciones; this controller only reads the request and
 * answers.
 */
class PlanAdquisicionesController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'almacen/movimientos/plan-adquisiciones/buscar';

    /**
     * The option the former screens were opened from: a role that was granted
     * it keeps its access until the new option is granted to it.
     */
    private const string LEGACY_OPTION = 'plan-menuPlanAnualAdquisiciones';

    private const string BASE_URL = '/almacen/movimientos/plan-adquisiciones/';

    private const int PRODUCTS_SHOWN = 50;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION['cedulausu'])) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $catalog = $this->catalog();
        $current = (string) (getVigenciaUsuario((string) $_SESSION['cedulausu']) ?: $this->now()->format('Y'));
        $years = array_values(array_unique([...$this->repository()->fiscalYears(), ...$catalog->fiscalYears(), $current]));
        rsort($years);
        $this->page('Buscar PAA', 'buscar.js', $this->toolbar()
            ->link('new', 'crear', $this->canWrite())
            ->windows(URL.'/inve-principal')
            ->menu('export', ['pdf', 'excel']), [
                'vigencia' => $current,
                'vigencias' => $years,
                'modalidades' => $catalog->methods(),
                'fuentes' => $catalog->sources(),
            ]);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->page('Crear PAA', 'crear.js', $this->toolbar()
            ->link('new', 'crear')
            ->action('save')
            ->link('search', 'buscar')
            ->windows(URL.'/inve-principal')
            ->link('back', 'buscar'));
    }

    /**
     * The entry, editable while nothing uses it and the user may write;
     * read-only otherwise.
     */
    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $entry = $this->repository()->find((int) $id);
        $canWrite = $this->canWrite();
        $isEditable = $canWrite && $entry !== null && $this->lockReason($entry) === '';
        $this->page($isEditable ? 'Editar PAA' : 'Ver PAA', 'ver.js', $this->toolbar()
            ->link('new', 'crear', $canWrite)
            ->action('save', $isEditable)
            ->link('search', 'buscar')
            ->windows(URL.'/inve-principal')
            ->action('void', $isEditable)
            ->custom('pdf', 'Imprimir constancia', 'pdf', $entry !== null)
            ->link('back', 'buscar?documento='.(int) $id), ['id' => (int) $id]);
    }

    /**
     * POST the filters (see PaaSearch::fromInput()): one page of entries.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = PaaSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'estados' => $this->repository()->statusTotals($search),
            'estimado' => $result['estimated'],
            'vigente' => $result['current_year'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * What the form of a new entry needs.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'fecha' => $this->now()->format('Y-m-d'), 'vigencias' => $this->catalog()->fiscalYears(), ...$this->formOptions()]);
    }

    /**
     * POST buscar: the UNSPSC classes and products with that code or name.
     */
    public function getProductos(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->searchProducts($this->text('buscar'), self::PRODUCTS_SHOWN)]);
    }

    /**
     * POST id: the entry with its codes, its neighbors, what uses it and,
     * when it may be edited, what the form needs.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $entry = $repository->find((int) $this->text('id'));
        if ($entry === null) {
            $this->respond(['status' => false, 'msg' => 'El PAA no existe.']);
        }

        $reason = $this->lockReason($entry);
        $canEdit = $reason === '' && $this->canWrite();
        $this->respond([
            'status' => true,
            'paa' => [...$entry->toArray(), 'codes' => $this->catalog()->products($entry->codes)],
            'uso' => $this->usage($entry),
            'motivo' => $reason,
            'vecinos' => $repository->neighbors($entry),
            'puede_cambiar' => $canEdit,
            ...($canEdit ? $this->formOptions() : []),
        ]);
    }

    /**
     * POST vigencia and numero: the id that number has in that year.
     */
    public function getNumero(): void
    {
        $this->requirePermission('r', json: true);

        $id = $this->repository()->idOf($this->text('vigencia'), $this->text('numero'));
        $this->respond($id === null ? ['status' => false, 'msg' => "El PAA {$this->text('numero')} no existe en la vigencia {$this->text('vigencia')}."] : ['status' => true, 'id' => $id]);
    }

    /**
     * POST the form (see DatosPaa::fromInput()) with vigencia, or with id and
     * edit_reason to edit that entry. `repetido` in the answer means it is
     * saved when the user confirms it (accepts_existing).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $id = (int) $this->text('id');
        try {
            if ($id === 0) {
                $saved = $this->recorder()->create(DatosPaa::fromInput($_POST), $this->text('vigencia'), (string) $_SESSION['cedulausu'], $this->audit());
                $this->respond(['status' => true, 'msg' => "Creado el PAA {$saved['number']}.", 'id' => $saved['id']]);
            }
            $this->recorder()->update($id, DatosPaa::fromInput($_POST), $this->text('edit_reason'), $this->audit());
        } catch (InvalidPaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'repetido' => $e->isRepeated]);
        }

        $this->respond(['status' => true, 'msg' => 'Cambios guardados.', 'id' => $id]);
    }

    /**
     * POST id.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $entry = $this->recorder()->annul((int) $this->text('id'), $this->audit());
        } catch (InvalidPaa $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulado el PAA {$entry->number}."]);
    }

    /**
     * POST the filters: every entry found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = PaaSearch::fromInput($_POST)->all();
        $spreadsheet = (new ListadoPaaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $this->repository()->listing($search),
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
            $this->scope($search),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ListadoPaaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters: every entry found, as a PDF.
     */
    public function pdfListado(): void
    {
        $this->requirePermission('r');

        $search = PaaSearch::fromInput($_POST)->all();
        (new ListadoPaaPdf(
            Issuer::current(Database::mysqli()),
            $this->repository()->listing($search),
            $this->now()->format('d/m/Y'),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) getRealIP(),
            $this->now()->format('d/m/Y H:i'),
            $this->scope($search),
        ))->build()->render()->Output(ListadoPaaPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * POST id: the statement that the entry is registered in the system.
     */
    public function constancia(): void
    {
        $this->requirePermission('r');

        $entry = $this->repository()->find((int) $this->text('id'));
        if ($entry === null) {
            http_response_code(404);
            die();
        }

        (new ConstanciaPaaPdf(
            Issuer::current(Database::mysqli()),
            $entry,
            $this->now()->format('d/m/Y'),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) getRealIP(),
            'assets/img/anulado.png',
            $this->repository()->signatories($this->now()->format('Y-m-d')),
        ))->render()->Output("constancia_paa_{$entry->number}_{$entry->fiscalYear}.pdf", 'I');
        die();
    }

    private function scope(PaaSearch $search): string
    {
        return "vigencia {$search->fiscalYear}".($search->isAnnulled() ? ' - anulados' : '');
    }

    private function lockReason(Paa $entry): string
    {
        return $entry->lockReason($this->usage($entry), $this->catalog()->fiscalYears());
    }

    /**
     * @return array{certificates: list<array<string, mixed>>, requests: list<array<string, mixed>>}
     */
    private function usage(Paa $entry): array
    {
        return (new UsoPaa(Database::mysqli()))->of($entry);
    }

    /**
     * @return array{modalidades: list<array<string, string>>, fuentes: list<array<string, string>>, estados: list<string>}
     */
    private function formOptions(): array
    {
        return ['modalidades' => $this->catalog()->methods(), 'fuentes' => $this->catalog()->sources(), 'estados' => LineaPaa::FUTURE_STATUSES];
    }

    /**
     * @param  array<string, mixed>  $screen  what the script needs from the server
     */
    private function page(string $title, string $script, Toolbar $toolbar, array $screen = []): void
    {
        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => $title,
            'js' => 'Almacen/Movimientos/PlanAdquisiciones/'.$script,
            'acciones' => $toolbar->toArray(),
            'pantalla' => $screen,
            'menu_option' => self::OPTION,
        ], true);
    }

    private function toolbar(): Toolbar
    {
        return new Toolbar(URL.self::BASE_URL);
    }

    private function catalog(): PaaCatalog
    {
        return new PaaCatalog(Database::mysqli());
    }

    private function repository(): PaaRepository
    {
        return new PaaRepository(Database::connection());
    }

    private function recorder(): RegistroPaaRecorder
    {
        return new RegistroPaaRecorder(Database::mysqli(), $this->catalog());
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

    /**
     * The option these screens' permissions are read from.
     */
    private function option(): string
    {
        $permissions = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

        return empty($permissions['r']) && empty($permissions['w']) ? self::LEGACY_OPTION : self::OPTION;
    }

    private function canWrite(): bool
    {
        return (bool) checkPermiso('w', $this->option());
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
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        die();
    }
}
