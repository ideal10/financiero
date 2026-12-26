<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\CambioBanco\CuentaBancaria;
use Modules\Tesoreria\DevolucionComision\AuditoriaDevolucion;
use Modules\Tesoreria\DevolucionComision\DevolucionComision;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionAnnulment;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionPdf;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionRecorder;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionRepository;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionSearch;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionSpreadsheet;
use Modules\Tesoreria\DevolucionComision\InvalidDevolucionComision;
use Modules\Tesoreria\DevolucionComision\ObligacionDisponible;
use Modules\Tesoreria\DocumentoFirmado;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Devolución de comisión: crear, buscar and ver, with the PDF
 * and the search's Excel. Replaces teso-devolucion-comision-crear.php,
 * -buscar.php, -visualizar.php and their backends under tesoreria/
 * (DevolucionComisionController, DevolucionComisionExportController,
 * DevolucionComisionModel, functions_devolucion_comision.js), which were
 * deleted. The logic lives in Modules\Tesoreria\DevolucionComision; this
 * controller only reads the request and answers.
 */
class DevolucionComisionController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/pagos/devolucion-comision/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-devolucion-comision-crear';

    private const string CREATE_URL = '/tesoreria/pagos/devolucion-comision/crear';

    private const string SEARCH_URL = '/tesoreria/pagos/devolucion-comision/buscar';

    private const string VIEW_URL = '/tesoreria/pagos/devolucion-comision/ver/';

    private const string TITLE = 'Devolución de comisión';

    private const string SCRIPT = 'Tesoreria/Pagos/devolucion_comision.js';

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
        $data['cuentas'] = $this->repository()->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $consecutivo  the refund's number
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            // Sale cuando la devolución cargada se puede anular, y se quita al anularla.
            'anular' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'evento' => 'v-if="objDocumento && objDocumento.can_annul" @click', 'funcion' => 'anular(objDocumento)'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * The active bank accounts.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond([
            'status' => true,
            'cuentas' => array_map(fn (CuentaBancaria $account): array => $account->toArray(), $this->catalog()->bankAccounts()),
        ]);
    }

    /**
     * POST buscar: the obligations a refund may be made against, for the picker.
     */
    public function getObligaciones(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(
                fn (ObligacionDisponible $obligation): array => $obligation->toArray(),
                $this->catalog()->obligations(is_scalar($_POST['buscar'] ?? null) ? trim((string) $_POST['buscar']) : ''),
            ),
        ]);
    }

    /**
     * POST obligacion: the obligation typed, if a refund may still be made against it.
     */
    public function getObligacion(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['obligacion' => 'required|integer|min:1']);

        $obligation = $this->catalog()->obligation((string) $input['obligacion']);
        if ($obligation === null) {
            $this->respond(['status' => false, 'msg' => DevolucionComisionRecorder::NOT_AVAILABLE]);
        }

        $this->respond(['status' => true, 'obligacion' => $obligation->toArray()]);
    }

    /**
     * POST fecha, obligacion, cuenta_bancaria, valor, detalle.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $input = $_POST;
        // The legacy controller cleaned the detail with strClean(replaceChar()) before saving it.
        $input['detalle'] = strClean(replaceChar(is_scalar($_POST['detalle'] ?? null) ? (string) $_POST['detalle'] : ''));
        $connection = Database::mysqli();
        try {
            $number = (new DevolucionComisionRecorder($connection, $this->catalog()))->record(
                DevolucionComision::fromInput($input),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidDevolucionComision $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se guardó la devolución de comisión: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Guardado exitoso de devolución de comisión!', 'consecutivo' => $number]);
    }

    /**
     * POST the filters (see DevolucionComisionSearch::fromInput()): one page
     * of refunds.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = DevolucionComisionSearch::fromInput($_POST);
        $result = $this->repository()->search($search);

        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'valor' => $result['amount'],
            'estados' => $this->repository()->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST devolucion: annuls an active refund and its voucher.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['devolucion' => 'required|integer|min:1']);

        $connection = Database::mysqli();
        try {
            (new DevolucionComisionAnnulment($connection))->annul(
                (int) $input['devolucion'],
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidDevolucionComision $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se anuló la devolución de comisión: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Anulada devolución de comisión {$input['devolucion']}!"]);
    }

    /**
     * POST the filters of the last search: every refund found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = DevolucionComisionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new DevolucionComisionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.DevolucionComisionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST devolucion: the refund as Ver shows it and its neighbors.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['devolucion' => 'required|integer|min:0']);

        $number = (int) $input['devolucion'];
        $repository = $this->repository();
        $refund = $repository->find($number);
        if ($refund === null) {
            $this->respond(['status' => false, 'msg' => "La devolución de comisión {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }

        $canAnnul = checkPermiso('w', $this->option()) && (new DevolucionComisionAnnulment(Database::mysqli()))->canAnnul($refund->status, $refund->date, $this->userDocument());
        $this->respond([
            'status' => true,
            'documento' => [...$refund->toArray(), 'can_annul' => $canAnnul],
            'letras' => $this->inWords($refund->value),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST devolucion.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $number = (int) ($_POST['devolucion'] ?? 0);
        $repository = $this->repository();
        $refund = $repository->find($number);
        if ($refund === null) {
            http_response_code(404);
            die();
        }

        // As the legacy PDF: who made it is the login of its audit entry, or the current user's name.
        $madeBy = $repository->createdBy($number);
        if ($madeBy === '') {
            $madeBy = $repository->userName($this->userDocument());
        }

        date_default_timezone_set('America/Bogota');
        (new DevolucionComisionPdf(
            Issuer::current(Database::mysqli()),
            $refund,
            $madeBy,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
            $this->inWords($refund->value),
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::DevolucionComision, $refund->number, $refund->date),
        ))->render()->Output('devolucion_comision_'.$refund->number.'.pdf', 'I');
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
        $data['cargando'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Pagos/DevolucionComision/'.$view, $data, true);
    }

    /**
     * Who acts, from where and when, for both audit logs, under this screen's menu option.
     */
    private function audit(): AuditoriaDevolucion
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditoriaDevolucion(
            new AuditContext(
                (int) ($option['modulo'] ?? 0),
                (int) ($option['id_opcion'] ?? 0),
                (int) ($_SESSION['id'] ?? 0),
                (string) getRealIP(),
                (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
            ),
            $this->userDocument(),
            (string) ($_SESSION['usuario'] ?? ''),
            (string) ($option['nombre'] ?? ''),
        );
    }

    /**
     * The legacy convertir() (conversor.php) followed by "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function catalog(): DevolucionComisionCatalog
    {
        return new DevolucionComisionCatalog(Database::connection());
    }

    private function repository(): DevolucionComisionRepository
    {
        return new DevolucionComisionRepository(Database::connection());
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
