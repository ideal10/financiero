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
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identificacion;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionPdf;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRepository;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSearch;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionSpreadsheet;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\InvalidIdentificacion;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Identificar recaudo por clasificar: crear, buscar and ver.
 * Replaces teso-identificar.php, teso-sinidentificar-ventana.php,
 * teso-buscaidentificar.php, teso-editaidentificar.php,
 * teso-pdfidentificar.php, teso-ingresosidentificarexcel.php and
 * reversar-identificar.php; the logic lives in
 * Modules\Tesoreria\RecaudoPorClasificar\Identificacion, which reproduces the
 * legacy pages. This controller only reads the request and answers.
 */
class IdentificarRecaudoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/identificar/crear';


    private const string CREATE_URL = '/tesoreria/recaudos/identificar/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/identificar/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/identificar/ver/';

    private const string TITLE = 'Identificar recaudo por clasificar';

    private const string SCRIPT = 'Tesoreria/Recaudos/identificar_recaudo.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/identificar/crear');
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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['cuentas'] = (new IdentificacionRepository(Database::mysqli()))->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $id  the identification number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            // Sale cuando el ingreso cargado se puede anular, y se quita al anularlo.
            'anular' => ['mostrar' => (bool) checkPermiso('w', $this->option()), 'evento' => 'v-if="objDocumento && objDocumento.can_annul" @click', 'funcion' => 'anular(objDocumento)'],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['consecutivo'] = $number;
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST buscar: the collections waiting to be identified, for the picker.
     */
    public function getRecaudosPendientes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->pending($this->input('buscar'))]);
    }

    /**
     * POST recaudo: the collection picked, with what it identifies.
     */
    public function getRecaudo(): void
    {
        $this->requirePermission('w', json: true);

        $collection = $this->repository()->collection($this->input('recaudo'));
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => IdentificacionRecorder::COLLECTION_MISSING]);
        }

        $this->respond(['status' => true, 'recaudo' => $collection->toArray(), 'letras' => $this->inWords((float) $collection->total())]);
    }

    /**
     * POST recaudo y fecha: el asiento que quedaría y si el periodo está
     * abierto, o por qué no se puede guardar. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $draft = Identificacion::draft($_POST);
            $voucherLines = (new IdentificacionRecorder($connection, new IdentificacionRepository($connection)))->preview($draft);
        } catch (InvalidIdentificacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'comprobante' => array_map(static fn (ComprobanteLine $line): array => [
                'account' => $line->account,
                'name' => $names->account($line->account),
                'cost_center' => $line->costCenter,
                'detail' => $line->detail,
                'debit' => (float) $line->debit,
                'credit' => (float) $line->credit,
            ], $voucherLines),
        ]);
    }

    /**
     * POST recaudo, fecha and concepto (see Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identificacion).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $number = (new IdentificacionRecorder($connection, new IdentificacionRepository($connection)))->record(
                Identificacion::fromInput($_POST),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidIdentificacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardado el ingreso identificado {$number}.", 'consecutivo' => $number]);
    }

    /**
     * POST the filters (see IdentificacionSearch::fromInput()): one page of
     * identifications.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $search = IdentificacionSearch::fromInput($_POST);
        $repository = new IdentificacionRepository($connection);
        $result = $repository->search($search);

        $this->respond([
            'status' => true,
            'data' => $result['rows'],
            'total' => $result['total'],
            'valor' => $result['amount'],
            'estados' => $repository->statusTotals($search),
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST ingreso: annuls an active identification.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            (new IdentificacionAnnulment($connection))->annul(
                $this->input('ingreso'),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidIdentificacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se anuló el ingreso identificado con éxito.']);
    }

    /**
     * POST the filters of the last search: every identification found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = IdentificacionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new IdentificacionSpreadsheet(
            Issuer::current($connection),
            $search,
            (new IdentificacionRepository($connection))->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IdentificacionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST ingreso: the identification as Ver shows it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('ingreso');
        $repository = $this->repository();
        $identification = $repository->find($number);
        if ($identification === null) {
            $this->respond(['status' => false, 'msg' => "El ingreso identificado {$number} no existe."]);
        }

        $canAnnul = checkPermiso('w', $this->option()) && (new IdentificacionAnnulment(Database::mysqli()))->canAnnul($identification->status, $identification->date, $this->userDocument());
        $this->respond([
            'status' => true,
            'documento' => [...$identification->toArray(), 'can_annul' => $canAnnul],
            'letras' => $this->inWords((float) $identification->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST ingreso.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $identification = (new IdentificacionRepository($connection))->find($this->input('ingreso'));
        if ($identification === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new IdentificacionPdf(
            Issuer::current($connection),
            $identification,
            $this->inWords((float) $identification->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::IngresoIdentificado, $identification->number, $identification->date),
        );
        $pdf->render()->Output('ingreso_identificado_'.$identification->number.'.pdf', 'I');
        die();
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

    /**
     * Who acts, from where and when, or null when the session carries no module.
     */
    private function audit(): ?AuditContext
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];
        $module = (int) ($option['modulo'] ?? 0);

        return $module === 0 ? null : new AuditContext(
            $module,
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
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
        $this->view->getView($this, 'Tesoreria/Recaudos/IdentificarRecaudo/'.$view, $data, true);
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function repository(): IdentificacionRepository
    {
        return new IdentificacionRepository(Database::mysqli());
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return self::OPTION;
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
