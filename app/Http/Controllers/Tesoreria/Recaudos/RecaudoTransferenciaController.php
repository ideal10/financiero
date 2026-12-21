<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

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
use Modules\Tesoreria\RecaudoTransferencia\CambioRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\InvalidRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\NuevoRecaudoTransferencia;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaCatalog;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaFilters;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaPdf;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaRecorder;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaRepository;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSearch;
use Modules\Tesoreria\RecaudoTransferencia\RecaudoTransferenciaSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Recaudo de transferencia: crear, buscar and ver (with
 * Guardar, Anular, the PDF and the Excel). Replaces the transfer pages of
 * RecaudosController, whose shared code is now only the ingresos internos'.
 * The logic lives in Modules\Tesoreria\RecaudoTransferencia; this controller
 * only reads the request and answers.
 */
class RecaudoTransferenciaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/transferencia/crear';

    private const string CREATE_URL = '/tesoreria/recaudos/transferencia/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/transferencia/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/transferencia/ver/';

    private const string TITLE = 'Recaudo de transferencia';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_transferencia.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/transferencia/crear');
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
            'buscar' => ['mostrar' => checkPermiso('r', self::OPTION), 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $id  the collection's number; blank opens the last one
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = (int) ($id !== '' ? $id : ($repository->latest() ?? 0));
        $collection = $number > 0 ? $repository->find($number) : null;
        $canChange = $collection !== null
            && $this->recorder()->canChange($collection->status, $collection->date, (string) ($_SESSION['cedulausu'] ?? ''));
        $canSave = $canChange && checkPermiso('u', self::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST the filters (see RecaudoTransferenciaSearch::fromInput()): one page of collections.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = RecaudoTransferenciaSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => array_map(fn ($row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST the filters of the last search: every collection found, not only
     * the page on screen, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $filters = RecaudoTransferenciaFilters::fromInput($_POST);
        $found = $this->repository()->search(RecaudoTransferenciaSearch::all($filters));

        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new RecaudoTransferenciaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $filters,
            $found['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RecaudoTransferenciaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST buscar, pagina: the settlements pending collection, a page at a time.
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('r', json: true);

        $page = max(1, (int) $this->text('pagina'));
        $result = $this->repository()->pending($this->text('buscar'), $page, RecaudoTransferenciaSearch::PER_PAGE);
        $this->respond([
            'status' => true,
            'data' => array_map(fn ($settlement): array => $settlement->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => max(1, (int) ceil($result['total'] / RecaudoTransferenciaSearch::PER_PAGE)),
        ]);
    }

    /**
     * POST buscar: the bank accounts of the picker (settlements with financing).
     */
    public function getCuentasBancarias(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => array_map(fn ($account): array => $account->toArray(), $this->catalog()->bankAccounts($this->text('buscar')))]);
    }

    /**
     * POST buscar: the payment media of the picker (settlements without financing).
     */
    public function getMediosPago(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => array_map(fn ($medium): array => $medium->toArray(), $this->catalog()->paymentMediums($this->text('buscar')))]);
    }

    /**
     * POST recaudo: the collection as Ver shows it, with its neighbors and
     * whether the user may change it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:0']);

        $number = (int) $input['recaudo'];
        $repository = $this->repository();
        $collection = $repository->find($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo de transferencia {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $this->respond([
            'status' => true,
            'recaudo' => $collection->toArray(),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST fecha, liquidacion, cuenta (see NuevoRecaudoTransferencia::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoRecaudoTransferencia::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidRecaudoTransferencia|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $this->refusal('No se guardó el recaudo', $e)]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el recaudo de transferencia {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST recaudo, fecha, cuenta (see CambioRecaudoTransferencia::fromInput()).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $change = CambioRecaudoTransferencia::fromInput($_POST);
            $this->recorder()->update($change, $this->guard(), $this->audit());
        } catch (InvalidRecaudoTransferencia|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $this->refusal('No se guardó el recaudo', $e)]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el recaudo de transferencia {$change->number}."]);
    }

    /**
     * POST recaudo: annuls an active collection.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['recaudo'], $this->guard(), $this->audit());
        } catch (InvalidRecaudoTransferencia|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $this->refusal('No se anuló el recaudo', $e)]);
        }

        $this->respond(['status' => true, 'msg' => "Anulado el recaudo de transferencia {$input['recaudo']}."]);
    }

    /**
     * @param  string  $id  the collection's number
     */
    public function pdf(string $id = ''): void
    {
        $this->requirePermission('r');

        $collection = $this->repository()->find((int) $id);
        if ($collection === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new RecaudoTransferenciaPdf(
            Issuer::current(Database::mysqli()),
            $collection,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [$collection->status === 'R' ? 'assets/img/reversado.png' : 'assets/img/anulado.png'],
        ))->render()->Output('transferencia_'.$collection->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['modo'] = '';
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoTransferencia/'.$view, $data, true);
    }

    /**
     * A refusal of the store reads "<what was not done>: <why>"; the closed
     * date keeps the legacy text as it is.
     */
    private function refusal(string $prefix, InvalidRecaudoTransferencia|InvalidComprobanteWrite $e): string
    {
        return $e instanceof InvalidComprobanteWrite ? $prefix.': '.$e->getMessage() : $e->getMessage();
    }

    /**
     * Who acts, from where and when, under this screen's menu option.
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
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), (string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): RecaudoTransferenciaCatalog
    {
        return new RecaudoTransferenciaCatalog(Database::connection());
    }

    private function repository(): RecaudoTransferenciaRepository
    {
        return new RecaudoTransferenciaRepository(Database::connection());
    }

    private function recorder(): RecaudoTransferenciaRecorder
    {
        return new RecaudoTransferenciaRecorder(Database::mysqli(), $this->catalog(), $this->repository());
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
