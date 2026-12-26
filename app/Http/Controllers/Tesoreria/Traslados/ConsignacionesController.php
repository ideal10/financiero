<?php

namespace App\Http\Controllers\Tesoreria\Traslados;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\Consignacion\Consignacion;
use Modules\Tesoreria\Consignacion\ConsignacionCatalog;
use Modules\Tesoreria\Consignacion\ConsignacionPdf;
use Modules\Tesoreria\Consignacion\ConsignacionRecorder;
use Modules\Tesoreria\Consignacion\ConsignacionRepository;
use Modules\Tesoreria\Consignacion\ConsignacionSearch;
use Modules\Tesoreria\Consignacion\ConsignacionSpreadsheet;
use Modules\Tesoreria\Consignacion\InvalidConsignacion;
use Modules\Tesoreria\DocumentoFirmado;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Traslados > Consignaciones: crear, buscar y ver (con Guardar,
 * Anular, el PDF y el Excel). La lógica está en Modules\Tesoreria\Consignacion;
 * aquí solo se lee la petición y se responde. Guía:
 * docs/es/tesoreria/consignaciones.md.
 */
class ConsignacionesController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/traslados/consignaciones/crear';

    private const string BASE_URL = '/tesoreria/traslados/consignaciones/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/traslados/consignaciones/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * La abre el menú: quien solo puede consultar pasa a Buscar.
     */
    public function crear(): void
    {
        if (! checkPermiso('w', self::OPTION) && checkPermiso('r', self::OPTION)) {
            header('location: '.URL.self::BASE_URL.'buscar');
            die();
        }
        $this->requirePermission('w');

        $this->render('crear', 'Crear', 1, ['botones' => [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'crear'],
        ]]);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->render('buscar', 'Buscar', 3, ['cuentas' => $this->repository()->accounts(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * Guardar y Anular salen solo si está activa y con su fecha en un periodo
     * que el usuario tenga abierto.
     */
    public function ver(string $identificador = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $identificador;
        $consignment = $this->repository()->find($number);
        $isOpen = $consignment !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $consignment->date);
        $canChange = $isOpen && $consignment->isActive();
        $canSave = $canChange && checkPermiso('u', self::OPTION);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'periodo_abierto' => $isOpen, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $consignment !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST: los centros de costo y las cuentas bancarias activas.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond(['status' => true, 'centros' => $catalog->costCenters(), 'cuentas' => $catalog->bankAccounts()]);
    }

    /**
     * POST fecha, concepto y lineas (ver Consignacion::draft()): el comprobante
     * que quedaría, o por qué no se puede. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $voucherLines = [];
        $error = '';
        try {
            $draft = Consignacion::draft($_POST, $this->catalog());
        } catch (InvalidConsignacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        try {
            $voucherLines = $this->recorder()->voucherLines($draft);
        } catch (InvalidConsignacion $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords($draft->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucherLines),
            'error' => $error,
        ]);
    }

    /**
     * POST fecha, concepto y lineas (ver Consignacion::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(Consignacion::fromInput($_POST, $this->catalog()), $this->guard(), $this->audit());
        } catch (InvalidConsignacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La consignación {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST consignacion y lo mismo que guardar().
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            $this->recorder()->update($number, Consignacion::fromInput($_POST, $this->catalog()), $this->guard(), $this->audit());
        } catch (InvalidConsignacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "La consignación {$number} se actualizó con éxito."]);
    }

    /**
     * POST consignacion: la anula con su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidConsignacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'La consignación se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver ConsignacionSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = ConsignacionSearch::fromInput($_POST);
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
     * POST los filtros de la última búsqueda: todas las encontradas, en Excel.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = ConsignacionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new ConsignacionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ConsignacionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST consignacion: la guardada y sus vecinas, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $consignment = $repository->find($number);
        if ($consignment === null) {
            $this->respond(['status' => false, 'msg' => "La consignación {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $consignment->toArray(),
            'letras' => $this->inWords($consignment->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST consignacion.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $consignment = $this->repository()->find($this->number());
        if ($consignment === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new ConsignacionPdf(
            Issuer::current(Database::mysqli()),
            $consignment,
            $this->inWords($consignment->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::Consignacion, $consignment->number, $consignment->date),
        ))->render()->Output('comprobante_consignacion_'.$consignment->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Consignaciones';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Traslados/consignaciones.js';
        $this->view->getView($this, 'Tesoreria/Traslados/Consignaciones/'.$view, $data, true);
    }

    /**
     * convertir() (conversor.php) seguido de "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
     */
    private function audit(): AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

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

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['consignacion' => 'required|integer|min:1'])['consignacion'];
    }

    private function catalog(): ConsignacionCatalog
    {
        return new ConsignacionCatalog(Database::mysqli());
    }

    private function recorder(): ConsignacionRecorder
    {
        return new ConsignacionRecorder(Database::mysqli(), $this->catalog());
    }

    private function repository(): ConsignacionRepository
    {
        return new ConsignacionRepository(Database::connection(), new LegacyNames(Database::mysqli()));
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
