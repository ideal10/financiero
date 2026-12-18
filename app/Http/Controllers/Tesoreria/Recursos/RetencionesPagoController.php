<?php

namespace App\Http\Controllers\Tesoreria\Recursos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Tesoreria\RetencionPago\AuditoriaRetencion;
use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPagoCatalog;
use Modules\Tesoreria\RetencionPago\RetencionPagoPdf;
use Modules\Tesoreria\RetencionPago\RetencionPagoRecorder;
use Modules\Tesoreria\RetencionPago\RetencionPagoRepository;
use Modules\Tesoreria\RetencionPago\RetencionPagoSearch;
use Modules\Tesoreria\RetencionPago\RetencionPagoSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recursos > Retenciones Pagos: buscar, crear, ver and editar,
 * with the PDF and the search's Excel. Replaces teso-retencionesPagoBuscar.php,
 * teso-retencionesPagoCrear.php, teso-retencionesPagoEditar.php and
 * tesoreria/retenciones_pagos/, which were deleted. The logic lives in
 * Modules\Tesoreria\RetencionPago; this controller only reads the request
 * and answers.
 */
class RetencionesPagoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recursos/retenciones-pagos/buscar';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-retencionesPagoBuscar';

    private const string CREATE_URL = '/tesoreria/recursos/retenciones-pagos/crear';

    private const string SEARCH_URL = '/tesoreria/recursos/retenciones-pagos/buscar';

    private const string VIEW_URL = '/tesoreria/recursos/retenciones-pagos/ver/';

    private const string EDIT_URL = '/tesoreria/recursos/retenciones-pagos/editar/';

    private const string TITLE = 'Retenciones pagos';

    private const string SCRIPT = 'Tesoreria/Recursos/retenciones_pago.js';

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

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['codigo'] = '';
        $this->render('crear', 'Crear', 1, $data);
    }

    /**
     * @param  string  $codigo  the withholding's code
     */
    public function ver(string $codigo): void
    {
        $this->requirePermission('r');

        $code = self::code($codigo);
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$code],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $code;
        $data['puede_editar'] = (bool) checkPermiso('w', $this->option());
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * @param  string  $codigo  the withholding's code
     */
    public function editar(string $codigo): void
    {
        $this->requirePermission('w');

        $code = self::code($codigo);
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::EDIT_URL.$code],
            'atras' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$code],
        ];
        $data['codigo'] = $code;
        $this->render('editar', 'Editar', 4, $data);
    }

    /**
     * POST texto, estado: every withholding that matches.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond([
            'status' => true,
            'data' => $this->repository()->search(RetencionPagoSearch::fromInput($_POST)),
            'puede_escribir' => (bool) checkPermiso('w', $this->option()),
        ]);
    }

    /**
     * POST codigo, estado (S or N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|string|max:10', 'estado' => 'required|in:S,N']);

        try {
            (new RetencionPagoRecorder(Database::mysqli()))->setStatus((string) $input['codigo'], (string) $input['estado'], $this->audit());
        } catch (InvalidRetencionPago $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Estado actualizado.']);
    }

    /**
     * The concepts and budget sections the form chooses from.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'conceptos' => $catalog->concepts(),
            'secciones' => $catalog->sections(),
            'clasificadores' => RetencionPagoCatalog::CLASSIFIERS,
        ]);
    }

    /**
     * POST buscar: the income accounts whose code or name starts with it.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->incomeAccounts(self::text('buscar'))]);
    }

    /**
     * POST codigo: the income account typed, with its classifier.
     */
    public function getCuenta(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $account = $catalog->incomeAccount(self::text('codigo'));
        if ($account === null) {
            $this->respond(['status' => false, 'msg' => 'La cuenta presupuestal no existe o no está seleccionada.']);
        }
        $this->respond(['status' => true, 'cuenta' => $account, 'clasificador' => $catalog->classifierOf($account['code']) ?? '']);
    }

    /**
     * POST buscar, or codigo for the source typed.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        if (isset($_POST['codigo'])) {
            $source = $catalog->source(self::text('codigo'));
            $this->respond($source === null ? ['status' => false, 'msg' => 'La fuente no existe.'] : ['status' => true, 'fuente' => $source]);
        }
        $this->respond(['status' => true, 'data' => $catalog->sources(self::text('buscar'))]);
    }

    /**
     * POST clasificador, buscar, or codigo for the account typed.
     */
    public function getClasificadoras(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $classifier = self::text('clasificador');
        if (isset($_POST['codigo'])) {
            $account = $catalog->classifierAccount($classifier, self::text('codigo'));
            $this->respond($account === null ? ['status' => false, 'msg' => 'La cuenta clasificadora no existe.'] : ['status' => true, 'cuenta' => $account]);
        }
        $this->respond(['status' => true, 'data' => $catalog->classifierAccounts($classifier, self::text('buscar'))]);
    }

    /**
     * POST the form (see RetencionPago::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $code = (new RetencionPagoRecorder(Database::mysqli()))->create(RetencionPago::fromInput($_POST), $this->audit());
        } catch (InvalidRetencionPago $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardada la retención {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo and the form.
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $code = self::text('codigo');

        try {
            (new RetencionPagoRecorder(Database::mysqli()))->update($code, RetencionPago::fromInput($_POST), $this->audit());
        } catch (InvalidRetencionPago $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizada la retención {$code}.", 'codigo' => $code]);
    }

    /**
     * POST codigo: the withholding as Ver and Editar show it, and its neighbors.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $code = self::text('codigo');
        $repository = $this->repository();
        $withholding = $repository->find($code);
        if ($withholding === null) {
            $this->respond(['status' => false, 'msg' => "La retención {$code} no existe.", 'vecinos' => $repository->neighbors($code)]);
        }

        $this->respond(['status' => true, 'retencion' => $withholding->toArray(), 'vecinos' => $repository->neighbors($code)]);
    }

    /**
     * POST codigo.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $withholding = $repository->find(self::text('codigo'));
        if ($withholding === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new RetencionPagoPdf(
            Issuer::current(Database::mysqli()),
            $withholding,
            $repository->createdBy($withholding->code),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ))->render()->Output('retencion_pago_'.$withholding->code.'.pdf', 'I');
        die();
    }

    /**
     * POST the filters of the last search: every withholding found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = RetencionPagoSearch::fromInput($_POST);
        $spreadsheet = (new RetencionPagoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RetencionPagoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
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
        $this->view->getView($this, 'Tesoreria/Recursos/RetencionesPago/'.$view, $data, true);
    }

    /**
     * Who acts, from where and when, for both audit logs, under this screen's menu option.
     */
    private function audit(): AuditoriaRetencion
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditoriaRetencion(
            new AuditContext(
                (int) ($option['modulo'] ?? 0),
                (int) ($option['id_opcion'] ?? 0),
                (int) ($_SESSION['id'] ?? 0),
                (string) getRealIP(),
                (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
            ),
            (string) ($_SESSION['cedulausu'] ?? ''),
            (string) ($_SESSION['usuario'] ?? ''),
            (string) ($option['nombre'] ?? ''),
        );
    }

    private function catalog(): RetencionPagoCatalog
    {
        return new RetencionPagoCatalog(Database::connection());
    }

    private function repository(): RetencionPagoRepository
    {
        return new RetencionPagoRepository(Database::connection(), $this->catalog());
    }

    /**
     * A code from the URL: digits only, as the codes are.
     */
    private static function code(string $code): string
    {
        return preg_match('/^\d{1,10}$/', $code) === 1 ? $code : '0';
    }

    private static function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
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
