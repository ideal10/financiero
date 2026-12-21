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
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\IngresosInternos\LiquidacionDetail;
use Modules\Tesoreria\IngresosInternos\LiquidacionPdf;
use Modules\Tesoreria\LiquidacionTransferencia\CambioLiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\InvalidLiquidacionTransferencia;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaFilters;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaRecorder;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaRepository;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaSearch;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaSpreadsheet;
use Modules\Tesoreria\LiquidacionTransferencia\NuevaLiquidacionTransferencia;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Liquidaciones > Liquidación recaudo transferencia: crear,
 * buscar and ver (with Guardar, Anular, the PDF and the Excel). Replaces the
 * transfer pages of LiquidacionesController, whose shared code is now only
 * the ingresos internos'. The logic lives in
 * Modules\Tesoreria\LiquidacionTransferencia; this controller only reads the
 * request and answers.
 */
class LiquidacionTransferenciaController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/liquidaciones/transferencia/crear';

    private const string CREATE_URL = '/tesoreria/liquidaciones/transferencia/crear';

    private const string SEARCH_URL = '/tesoreria/liquidaciones/transferencia/buscar';

    private const string VIEW_URL = '/tesoreria/liquidaciones/transferencia/ver/';

    private const string TITLE = 'Liquidación recaudo transferencia';

    private const string SCRIPT = 'Tesoreria/Recaudos/liquidacion_transferencia.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/transferencia/crear');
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
     * @param  string  $id  the settlement's number; blank opens the last one
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = (int) ($id !== '' ? $id : ($repository->latest() ?? 0));
        $settlement = $number > 0 ? $repository->find($number) : null;
        $canChange = $settlement !== null && $this->recorder()->canChange($settlement, (string) ($_SESSION['cedulausu'] ?? ''));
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
     * POST the filters (see LiquidacionTransferenciaSearch::fromInput()): one page of settlements.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = LiquidacionTransferenciaSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => array_map(fn ($row): array => $row->toArray(), $result['rows']),
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST the filters of the last search: every settlement found, not only
     * the page on screen, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $filters = LiquidacionTransferenciaFilters::fromInput($_POST);
        $found = $this->repository()->search(LiquidacionTransferenciaSearch::all($filters));

        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new LiquidacionTransferenciaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $filters,
            $found['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.LiquidacionTransferenciaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST: the incomes and budget sections the detail picks from.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond(['status' => true, 'ingresos' => $catalog->incomes(), 'secciones' => $catalog->sections()]);
    }

    /**
     * POST buscar: the active third parties whose document or name has it.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->text('buscar'))]);
    }

    /**
     * POST liquidacion: the settlement as Ver shows it, with its neighbors.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['liquidacion' => 'required|integer|min:0']);

        $number = (int) $input['liquidacion'];
        $repository = $this->repository();
        $settlement = $repository->find($number);
        if ($settlement === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $this->respond(['status' => true, 'liquidacion' => $settlement->toArray(), 'vecinos' => $repository->neighbors($number)]);
    }

    /**
     * POST fecha, tercero, causacion, mediopago, concepto, detalle (see
     * NuevaLiquidacionTransferencia::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevaLiquidacionTransferencia::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidLiquidacionTransferencia|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $this->refusal('No se guardó la liquidación', $e)]);
        }

        $this->respond(['status' => true, 'msg' => 'Datos guardados.', 'consecutivo' => $number]);
    }

    /**
     * POST consecutivo, fecha, tercero, causacion, mediopago, detalle (see
     * CambioLiquidacionTransferencia::fromInput()).
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $this->recorder()->update(CambioLiquidacionTransferencia::fromInput($_POST), $this->guard(), $this->audit());
        } catch (InvalidLiquidacionTransferencia|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $this->refusal('No se guardó la liquidación', $e)]);
        }

        $this->respond(['status' => true, 'msg' => 'Datos actualizados.']);
    }

    /**
     * POST liquidacion: annuls an active settlement that no collection collects.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, ['liquidacion' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['liquidacion'], $this->guard(), $this->audit());
        } catch (InvalidLiquidacionTransferencia|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $this->refusal('No se anuló la liquidación', $e)]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha anulado correctamente.']);
    }

    /**
     * @param  string  $id  the settlement's number
     * @param  string  $tipo  not used: the links of the shared legacy route carried it
     */
    public function pdf(string $id = '', string $tipo = ''): void
    {
        $this->requirePermission('r');

        $settlement = $this->repository()->find((int) $id);
        if ($settlement === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new LiquidacionPdf(
            Issuer::current(Database::mysqli()),
            $settlement->toPdfDetail(),
            'Liquidación de transferencia',
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [LiquidacionDetail::ANNULLED => 'assets/img/anulado.png', LiquidacionDetail::REVERSED => 'assets/img/reversado.png'],
        ))->render()->Output('liquidacion_transferencia_'.$settlement->number.'.pdf', 'I');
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
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionTransferencia/'.$view, $data, true);
    }

    /**
     * A refusal of the voucher store reads "<what was not done>: <why>"; the
     * module's own messages (the closed date among them) are shown as they are.
     */
    private function refusal(string $prefix, InvalidLiquidacionTransferencia|InvalidComprobanteWrite $e): string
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

    private function catalog(): LiquidacionTransferenciaCatalog
    {
        return new LiquidacionTransferenciaCatalog(Database::connection());
    }

    private function repository(): LiquidacionTransferenciaRepository
    {
        return new LiquidacionTransferenciaRepository(Database::connection());
    }

    private function recorder(): LiquidacionTransferenciaRecorder
    {
        return new LiquidacionTransferenciaRecorder(Database::mysqli(), $this->catalog(), $this->repository());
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
