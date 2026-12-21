<?php

namespace App\Http\Controllers\Presupuesto\Herramientas;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\TerceroSearch;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesCatalog;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesPdf;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesRecorder;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesRepository;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesSearch;
use Modules\Presupuesto\DistribucionConpes\DistribucionConpesSpreadsheet;
use Modules\Presupuesto\DistribucionConpes\InvalidDistribucionConpes;
use Modules\Presupuesto\DistribucionConpes\NuevaDistribucionConpes;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > Herramientas > Distribución CONPES: crear, buscar (con el
 * Excel) y ver, que también edita un documento activo y tiene Anular y el
 * PDF. Reemplaza ccp-distribucionconpes.php, ccp-buscadistribucionconpes.php
 * y ccp-editadistribucionconpes.php, que se borraron. La lógica está en
 * Modules\Presupuesto\DistribucionConpes; este controlador solo lee la
 * petición y responde.
 */
class DistribucionConpesController extends Controller
{
    /** La opción del menú de la que cuelga la pantalla, con sus permisos. */
    private const string OPTION = 'presupuesto/herramientas/distribucion-conpes/crear';

    /**
     * La ruta anterior de la opción, bajo la que siguen los permisos en las
     * bases cuyo menú aún no se ha sincronizado.
     */
    private const string LEGACY_OPTION = 'ccp-distribucionconpes';

    private const string CREATE_URL = '/presupuesto/herramientas/distribucion-conpes/crear';

    private const string SEARCH_URL = '/presupuesto/herramientas/distribucion-conpes/buscar';

    private const string VIEW_URL = '/presupuesto/herramientas/distribucion-conpes/ver/';

    private const string TITLE = 'Distribución CONPES';

    private const string SCRIPT = 'Presupuesto/Herramientas/distribucion_conpes.js';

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
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * El documento, editable (fecha, detalle y líneas) mientras esté activo,
     * su fecha abierta y el usuario pueda escribir; de solo lectura si no.
     *
     * @param  string  $numero  el número del documento
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $document = $this->repository()->find($number);
        $canWrite = (bool) checkPermiso('w', $this->option());
        $isEditable = $canWrite && $document !== null && $this->recorder()->canChange($document->status, $document->date, $this->userDocument());
        $data['botones'] = [
            'nuevo' => ['mostrar' => $canWrite, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => $isEditable, 'funcion' => 'saveEdit()'],
            'anular' => ['mostrar' => $isEditable, 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $document !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $isEditable;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * Hoy, los ingresos SGP y los centros de costo.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'fecha' => $this->today(), ...$this->choices()]);
    }

    /**
     * POST buscar: los terceros cuyo documento o nombre lo contienen.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->text('buscar'))]);
    }

    /**
     * POST fecha, concepto, lineas (JSON).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevaDistribucionConpes::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidDistribucionConpes|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se ha almacenado el documento CONPES {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST documento, fecha, concepto, lineas (JSON).
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['documento' => 'required|integer|min:1']);

        $number = (int) $input['documento'];
        try {
            $this->recorder()->update($number, NuevaDistribucionConpes::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidDistribucionConpes|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizado el documento CONPES {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST documento, razon: anula un documento activo.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['documento' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['documento'], $this->text('razon'), $this->guard(), $this->audit());
        } catch (InvalidDistribucionConpes|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulado el documento CONPES {$input['documento']}."]);
    }

    /**
     * POST los filtros (ver DistribucionConpesSearch::fromInput()): una página de documentos.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = DistribucionConpesSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST los filtros de la última búsqueda: todos los documentos, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = DistribucionConpesSearch::fromInput($_POST)->all();
        $spreadsheet = (new DistribucionConpesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.DistribucionConpesSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST documento: el documento como lo muestra Ver, sus vecinos y si se
     * puede cambiar; si se puede, también los ingresos y centros de costo
     * con que se editan las líneas.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['documento' => 'required|integer|min:0']);

        $number = (int) $input['documento'];
        $repository = $this->repository();
        $document = $repository->find($number);
        if ($document === null) {
            $this->respond(['status' => false, 'msg' => "La distribución CONPES {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $canChange = checkPermiso('w', $this->option()) && $this->recorder()->canChange($document->status, $document->date, $this->userDocument());
        $this->respond([
            'status' => true,
            'documento' => $document->toArray(),
            'vecinos' => $repository->neighbors($number),
            'puede_cambiar' => $canChange,
            ...($canChange ? $this->choices() : []),
        ]);
    }

    /**
     * POST documento.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $document = $this->repository()->find((int) ($_POST['documento'] ?? 0));
        if ($document === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new DistribucionConpesPdf(
            Issuer::current(Database::mysqli()),
            $document,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
        ))->render()->Output('distribucion_conpes_'.$document->number.'.pdf', 'I');
        die();
    }

    /**
     * Los ingresos SGP y los centros de costo con que se arman las líneas.
     *
     * @return array{ingresos: list<array{code: string, name: string, label: string}>, centros: list<array{code: string, name: string}>}
     */
    private function choices(): array
    {
        $catalog = $this->catalog();

        return ['ingresos' => $catalog->incomes(), 'centros' => $catalog->costCenters()];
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
        $this->view->getView($this, 'Presupuesto/Herramientas/DistribucionConpes/'.$view, $data, true);
    }

    /**
     * Quién actúa, desde dónde y cuándo, bajo la opción del menú de esta pantalla.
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

    private function guard(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), $this->userDocument());
    }

    private function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function catalog(): DistribucionConpesCatalog
    {
        return new DistribucionConpesCatalog(Database::connection());
    }

    private function recorder(): DistribucionConpesRecorder
    {
        return new DistribucionConpesRecorder(Database::mysqli(), $this->catalog());
    }

    private function repository(): DistribucionConpesRepository
    {
        return new DistribucionConpesRepository(Database::connection());
    }

    /**
     * La ruta bajo la que están los permisos de la sesión para esta pantalla.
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
