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
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Tesoreria\RecaudoTransferenciaSgr\InvalidRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrCatalog;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrPdf;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRecorder;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRepository;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;

/**
 * Tesorería > Recaudo > Recaudo Transferencia SGR: crear, buscar and ver
 * (with Anular and the PDF). Replaces teso-recaudotransferenciasgr.php,
 * teso-buscarecaudotransferenciasgr.php and teso-editarecaudotransferenciasgr.php,
 * which were deleted. The logic lives in Modules\Tesoreria\RecaudoTransferenciaSgr;
 * this controller only reads the request and answers.
 */
class RecaudoTransferenciaSgrController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/transferencia-sgr/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-recaudotransferenciasgr';

    private const string CREATE_URL = '/tesoreria/recaudos/transferencia-sgr/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/transferencia-sgr/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/transferencia-sgr/ver/';

    private const string TITLE = 'Recaudo Transferencia SGR';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_transferencia_sgr.js';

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
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $consecutivo  the collection's number
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $collection = $this->repository()->find($number, $this->userFiscalYear());
        $canAnnul = $collection !== null && checkPermiso('w', $this->option())
            && $this->recorder()->canAnnul($collection->status, $collection->date, (string) ($_SESSION['cedulausu'] ?? ''));
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'anular' => ['mostrar' => $canAnnul, 'funcion' => 'anular()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * Today, the next number, the user's fiscal year and the cost centers.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'fecha' => $this->today(),
            'consecutivo' => $catalog->nextNumber(),
            'vigencia' => $this->userFiscalYear(),
            'centros' => $catalog->costCenters(),
        ]);
    }

    /**
     * POST destino: the withholdings the second tab offers.
     */
    public function getRetenciones(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'retenciones' => $this->catalog()->withholdings($this->text('destino'))]);
    }

    /**
     * POST buscar: the bank accounts of the picker.
     */
    public function getCuentasBancarias(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->bankAccounts($this->text('buscar'))]);
    }

    /**
     * POST buscar: the payment sources of the "Fuente de recurso" picker.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->sources($this->text('buscar'))]);
    }

    /**
     * POST buscar: the third parties of the picker.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->text('buscar'))]);
    }

    /**
     * POST documento: the name of the contributor typed on the screen.
     */
    public function getTercero(): void
    {
        $this->requirePermission('w', json: true);

        $name = $this->catalog()->thirdPartyName($this->text('documento'));
        if ($name === '') {
            $this->respond(['status' => false, 'msg' => 'Tercero Incorrecto o no Existe']);
        }

        $this->respond(['status' => true, 'nombre' => $name]);
    }

    /**
     * POST total: the value in words, as the "Son" of the screen.
     */
    public function getLetras(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'letras' => $this->inWords((float) $this->text('total'))]);
    }

    /**
     * POST the collection (see NuevoRecaudoSgr::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoRecaudoSgr::fromInput($_POST), $this->userFiscalYear(), $this->guard(), $this->audit());
        } catch (InvalidRecaudoSgr|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el recaudo transferencia SGR {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST the filters (see RecaudoSgrSearch::fromInput()): one page of collections.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = RecaudoSgrSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST recaudo: annuls an active collection.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['recaudo'], $this->guard(), $this->audit());
        } catch (InvalidRecaudoSgr|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulado el recaudo transferencia SGR {$input['recaudo']}."]);
    }

    /**
     * POST recaudo: the collection as Ver shows it, its value in words and its neighbors.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:0']);

        $number = (int) $input['recaudo'];
        $repository = $this->repository();
        $collection = $repository->find($number, $this->userFiscalYear());
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo transferencia SGR {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $this->respond([
            'status' => true,
            'recaudo' => $collection->toArray(),
            'letras' => $this->inWords($collection->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST recaudo.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $collection = $this->repository()->find((int) ($_POST['recaudo'] ?? 0), $this->userFiscalYear());
        if ($collection === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new RecaudoSgrPdf(
            Issuer::current(Database::mysqli()),
            $collection,
            $this->inWords($collection->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            [$collection->status === 'R' ? 'imagenes/reversado02.png' : 'assets/img/anulado.png'],
        ))->render()->Output('recaudo_transferencia_sgr_'.$collection->number.'.pdf', 'I');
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
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoTransferenciaSgr/'.$view, $data, true);
    }

    /**
     * The legacy convertir() (conversor.php) followed by "Pesos", as the
     * screen's "Son" showed it.
     */
    private function inWords(float $total): string
    {
        return trim(convertir($total)).' Pesos';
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
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function guard(): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado(Database::mysqli()), (string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function userFiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
    }

    private function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): RecaudoSgrCatalog
    {
        return new RecaudoSgrCatalog(Database::connection());
    }

    private function recorder(): RecaudoSgrRecorder
    {
        return new RecaudoSgrRecorder(Database::mysqli(), $this->catalog());
    }

    private function repository(): RecaudoSgrRepository
    {
        return new RecaudoSgrRepository(Database::connection());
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
