<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\Superavit\ActoAdicion;
use Modules\Tesoreria\Superavit\AdicionIngreso;
use Modules\Tesoreria\Superavit\FechaSuperavit;
use Modules\Tesoreria\Superavit\InvalidSuperavit;
use Modules\Tesoreria\Superavit\Superavit;
use Modules\Tesoreria\Superavit\SuperavitAnnulment;
use Modules\Tesoreria\Superavit\SuperavitCatalog;
use Modules\Tesoreria\Superavit\SuperavitEdicion;
use Modules\Tesoreria\Superavit\SuperavitEditor;
use Modules\Tesoreria\Superavit\SuperavitPdf;
use Modules\Tesoreria\Superavit\SuperavitRecorder;
use Modules\Tesoreria\Superavit\SuperavitRepository;
use Modules\Tesoreria\Superavit\SuperavitSearch;
use Modules\Tesoreria\Superavit\SuperavitSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Superávit fiscal: crear, buscar y ver (con Guardar,
 * Anular, el PDF y el Excel). La lógica está en Modules\Tesoreria\Superavit;
 * aquí solo se lee la petición y se responde.
 */
class SuperavitController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/recaudos/superavit/crear';

    /**
     * La ruta anterior de la opción: una base sin el menú sincronizado todavía
     * guarda los permisos con ella.
     */
    private const string LEGACY_OPTION = 'teso-superavit-ccpet';

    private const string CREATE_URL = '/tesoreria/recaudos/superavit/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/superavit/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/superavit/ver/';

    private const string TITLE = 'Superávit fiscal';

    private const string SCRIPT = 'Tesoreria/Recaudos/superavit.js';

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

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->option()), 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['fuentes'] = $this->repository()->sources();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * Guardar y Anular salen solo si está activo y con su fecha en un periodo
     * que el usuario tenga abierto.
     *
     * @param  string  $consecutivo  el número del superávit
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $surplus = $this->repository()->find($number);
        $isOpen = $surplus !== null && $this->dates()->isOpen($surplus->date);
        $canChange = $isOpen && $surplus->isActive();
        $canSave = $canChange && checkPermiso('u', $this->option());
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', $this->option()), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $surplus !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $data['periodo_abierto'] = $isOpen;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST: los actos administrativos con ingresos por recaudar.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond([
            'status' => true,
            'actos' => array_map(static fn (ActoAdicion $agreement): array => $agreement->toArray(), $this->catalog()->pendingAgreements()),
        ]);
    }

    /**
     * POST acuerdo: los ingresos que adicionó, con su rubro y lo que falta por recaudar.
     */
    public function getIngresos(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['acuerdo' => 'required|integer|min:1']);

        $agreement = $this->catalog()->agreement((int) $input['acuerdo']);
        if ($agreement === null) {
            $this->respond(['status' => false, 'msg' => SuperavitRecorder::NO_AGREEMENT]);
        }

        $this->respond([
            'status' => true,
            'ingresos' => $this->withRubro(array_map(static fn (AdicionIngreso $line): array => $line->toArray(), $this->catalog()->incomeLines($agreement)), 'budget_section'),
        ]);
    }

    /**
     * POST fecha, acuerdo y, al editar, superavit: por qué la fecha no sirve, o vacío.
     */
    public function revisarFecha(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fecha' => 'required|date_format:Y-m-d', 'acuerdo' => 'required|integer|min:1', 'superavit' => 'nullable|integer|min:0']);

        $number = (int) ($input['superavit'] ?? 0);
        $stored = $number === 0 ? null : $this->repository()->find($number);
        $this->respond([
            'status' => true,
            'error' => $this->dates()->refusal((string) $input['fecha'], $this->catalog()->agreement((int) $input['acuerdo']), $number, $stored->date ?? ''),
        ]);
    }

    /**
     * POST fecha, acuerdo, concepto y valores (ver Superavit::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = (new SuperavitRecorder(Database::mysqli(), $this->catalog(), $this->dates()))->record(Superavit::fromInput($_POST), $this->audit());
        } catch (InvalidSuperavit $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El superávit {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST superavit, fecha, concepto y valores (ver SuperavitEdicion::fromInput()).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $edit = SuperavitEdicion::fromInput($_POST);
            $this->editor()->edit($edit, $this->audit());
        } catch (InvalidSuperavit $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El superávit {$edit->number} se actualizó con éxito."]);
    }

    /**
     * POST superavit: lo anula; sus ingresos quedan otra vez por recaudar.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            (new SuperavitAnnulment(Database::mysqli(), $this->dates()))->annul($this->number(), $this->audit());
        } catch (InvalidSuperavit $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El superávit se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver SuperavitSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = SuperavitSearch::fromInput($_POST);
        $repository = $this->repository();
        $found = $repository->search($search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'estados' => $repository->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($found['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todos los encontrados, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = SuperavitSearch::fromInput($_POST, allPages: true);
        $spreadsheet = (new SuperavitSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.SuperavitSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST superavit: el superávit, hasta dónde puede subir cada línea y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $surplus = $repository->find($number);
        if ($surplus === null) {
            $this->respond(['status' => false, 'msg' => "El superávit {$number} no existe."]);
        }
        $document = $surplus->toArray();
        $ceilings = $this->editor()->ceilings($number);
        $document['lines'] = array_map(static fn (array $line): array => $line + ['ceiling' => $ceilings[$line['id']] ?? $line['value']], $this->withRubro($document['lines'], 'section'));

        $this->respond([
            'status' => true,
            'documento' => $document,
            'vecinos' => $repository->neighbors($number),
            'letras' => convertir($surplus->total).' PESOS M/CTE',
        ]);
    }

    /**
     * POST superavit.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $number = (int) ($_POST['superavit'] ?? 0);
        $repository = $this->repository();
        $surplus = $repository->find($number);
        if ($surplus === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new SuperavitPdf(
            Issuer::current(Database::mysqli()),
            $surplus,
            $repository->createdBy($number),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::Superavit, $surplus->number, $surplus->date),
        ))->render()->Output('superavit_'.$surplus->number.'.pdf', 'I');
        die();
    }

    /**
     * Las líneas con el código y el nombre de su rubro, como los arma
     * Parametrización > Presupuesto > Parámetros, y el nombre de su fuente.
     *
     * @param  list<array<string, mixed>>  $lines
     * @param  string  $section  el campo de la sección presupuestal
     * @return list<array<string, mixed>>
     */
    private function withRubro(array $lines, string $section): array
    {
        $rubros = (new RubroLiquidacion(Database::connection()))->budget(array_map(static fn (array $line): array => [
            'account' => $line['account'], 'source' => $line['source'], 'section' => $line[$section], 'medium' => $line['payment_method'], 'expenseValidity' => $line['expense_validity'], 'value' => $line['value'],
        ], $lines));

        return array_map(static fn (array $line, array $rubro): array => $line + $rubro, $lines, $rubros);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $data['cargando'] = true;
        $this->view->getView($this, 'Tesoreria/Recaudos/Superavit/'.$view, $data, true);
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function catalog(): SuperavitCatalog
    {
        return new SuperavitCatalog(Database::connection());
    }

    private function dates(): FechaSuperavit
    {
        return new FechaSuperavit(Database::mysqli(), (string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function editor(): SuperavitEditor
    {
        return new SuperavitEditor(Database::mysqli(), $this->catalog(), $this->dates());
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['superavit' => 'required|integer|min:1'])['superavit'];
    }

    private function repository(): SuperavitRepository
    {
        return new SuperavitRepository(Database::connection());
    }

    /**
     * La ruta con que la sesión guarda los permisos de esta pantalla.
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
