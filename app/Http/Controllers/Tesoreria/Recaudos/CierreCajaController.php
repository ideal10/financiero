<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Identity\Identity;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\CierreCaja\CierreCaja;
use Modules\Tesoreria\CierreCaja\CierreCajaDetail;
use Modules\Tesoreria\CierreCaja\CierreCajaPdf;
use Modules\Tesoreria\CierreCaja\CierreCajaRecibosSpreadsheet;
use Modules\Tesoreria\CierreCaja\CierreCajaRecorder;
use Modules\Tesoreria\CierreCaja\CierreCajaRepository;
use Modules\Tesoreria\CierreCaja\CierreCajaSearch;
use Modules\Tesoreria\CierreCaja\CierreCajaSpreadsheet;
use Modules\Tesoreria\CierreCaja\InvalidCierreCaja;
use Modules\Tesoreria\CierreCaja\RecaudoDiaReader;
use Modules\Tesoreria\DocumentoFirmado;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Tesorería > Recaudo > Cierre Diario: crear, buscar y ver (con Anular, el PDF y
 * el Excel). La lógica está en Modules\Tesoreria\CierreCaja; aquí solo se lee la
 * petición y se responde. Guía: docs/es/tesoreria/cierre-caja.md.
 */
class CierreCajaController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/recaudos/cierre-caja/crear';

    private const string BASE_URL = '/tesoreria/recaudos/cierre-caja/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/cierre-caja/crear');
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

        $this->render('buscar', 'Buscar', 3, ['botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    public function ver(string $consecutivo = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $closing = $this->repository()->find($number);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $closing?->isActive() === true && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $closing !== null, 'funcion' => 'pdf()'],
            'excel' => ['mostrar' => $closing !== null, 'funcion' => 'excelCierre()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST fecha: lo recaudado ese día y, si ya se cerró, con qué cierre. No
     * guarda nada.
     */
    public function getDia(): void
    {
        $this->requirePermission('r', json: true);

        try {
            $date = CierreCaja::day(is_string($_POST['fecha'] ?? null) ? $_POST['fecha'] : '', $this->now()->format('Y-m-d'));
        } catch (InvalidCierreCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'dia' => $this->reader()->read($date)->toArray(), 'cierre' => $this->recorder()->activeOn($date)]);
    }

    /**
     * POST el cierre (ver CierreCaja::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(
                CierreCaja::fromInput($_POST, $this->now()->format('Y-m-d')),
                (string) ($_SESSION['cedulausu'] ?? ''),
                $this->audit(),
            );
        } catch (InvalidCierreCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El cierre {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST cierre: lo anula y deja el día libre para cerrarlo otra vez.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->audit());
        } catch (InvalidCierreCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El cierre se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver CierreCajaSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = CierreCajaSearch::fromInput($_POST);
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

        $search = CierreCajaSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $this->download((new CierreCajaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), CierreCajaSpreadsheet::FILE_NAME);
    }

    /**
     * POST cierre: los recibos de su día, en Excel.
     */
    public function excelCierre(): void
    {
        $this->requirePermission('r');

        $closing = $this->findOrFail();
        $spreadsheet = new CierreCajaRecibosSpreadsheet(
            Issuer::current(Database::mysqli()),
            $closing,
            $this->reader()->read($closing->date),
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        );
        $this->download($spreadsheet->build(), $spreadsheet->fileName());
    }

    /**
     * POST cierre: el guardado, los recibos de su día como están hoy y sus
     * vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $closing = $repository->find($number);
        if ($closing === null) {
            $this->respond(['status' => false, 'msg' => "El cierre {$number} no existe."]);
        }
        $day = $this->reader()->read($closing->date);

        $this->respond([
            'status' => true,
            'documento' => $closing->toArray(),
            'dia' => $day->toArray(),
            'desactualizado' => $closing->isOutdatedBy($day),
            'letras' => '',
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST cierre.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $closing = $this->findOrFail();
        date_default_timezone_set('America/Bogota');
        (new CierreCajaPdf(
            Issuer::current(Database::mysqli()),
            $closing,
            $this->reader()->read($closing->date),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::CierreCaja, $closing->number, $closing->date),
        ))->render()->Output('cierre_de_caja_'.$closing->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Cierre de caja';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Recaudos/cierre_caja.js';
        $this->view->getView($this, 'Tesoreria/Recaudos/CierreCaja/'.$view, $data, true);
    }

    private function findOrFail(): CierreCajaDetail
    {
        $closing = $this->repository()->find($this->number());
        if ($closing === null) {
            http_response_code(404);
            die();
        }

        return $closing;
    }

    private function download(Spreadsheet $spreadsheet, string $fileName): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$fileName.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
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
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function number(): int
    {
        return (int) $this->validate($_POST, ['cierre' => 'required|integer|min:1'])['cierre'];
    }

    private function reader(): RecaudoDiaReader
    {
        return new RecaudoDiaReader(Database::mysqli());
    }

    private function recorder(): CierreCajaRecorder
    {
        return new CierreCajaRecorder(Database::mysqli(), $this->reader());
    }

    private function repository(): CierreCajaRepository
    {
        return new CierreCajaRepository(Database::connection(), Identity::users());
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
