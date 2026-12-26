<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\DocumentSigners;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\DevolucionComision\AuditoriaDevolucion;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\LegalizacionComision\AnexosLegalizacion;
use Modules\Tesoreria\LegalizacionComision\InvalidLegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComision;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionAsiento;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionCatalog;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionPdf;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRecorder;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionRepository;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionSearch;
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionSpreadsheet;
use Modules\Tesoreria\LegalizacionComision\ObligacionComision;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Tesorería > Pagos > Legalización de comisión: crear, buscar y ver (con Guardar,
 * Anular, el PDF y el Excel). La lógica está en
 * Modules\Tesoreria\LegalizacionComision; aquí solo se lee la petición y se
 * responde. Guía: docs/es/tesoreria/legalizacion-comision.md.
 */
class LegalizacionComisionController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/pagos/legalizacion-comision/crear';

    private const string BASE_URL = '/tesoreria/pagos/legalizacion-comision/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/pagos/legalizacion-comision/crear');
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

        $this->render('buscar', 'Buscar', 3, ['conceptos' => $this->repository()->usedConcepts(), 'botones' => [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ]]);
    }

    /**
     * Guardar y Anular salen solo si está activa y con su fecha en un periodo
     * que el usuario tenga abierto.
     */
    public function ver(string $consecutivo = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $settlement = $this->repository()->find($number);
        $isOpen = $settlement !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $settlement->date);
        $canChange = $isOpen && $settlement->isActive();
        $canSave = $canChange && checkPermiso('u', self::OPTION);
        $this->render('ver', 'Ver', 2, ['consecutivo' => $number, 'editable' => $canSave, 'periodo_abierto' => $isOpen, 'botones' => [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::BASE_URL.'crear'],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'ver/'.$number],
            'pdf' => ['mostrar' => $settlement !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL."buscar?documento={$number}"],
        ]]);
    }

    /**
     * POST: los conceptos de legalización.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'conceptos' => $this->catalog()->concepts()]);
    }

    /**
     * POST buscar: las obligaciones de comisión por legalizar.
     */
    public function getObligaciones(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (ObligacionComision $obligation): array => $obligation->toArray(), $this->catalog()->obligations($this->input('buscar'))),
        ]);
    }

    /**
     * POST obligacion: la digitada, si se puede legalizar.
     */
    public function getObligacion(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['obligacion' => 'required|integer|min:1']);

        $obligation = $this->catalog()->obligation((string) $input['obligacion']);
        $this->respond($obligation === null
            ? ['status' => false, 'msg' => LegalizacionComisionRecorder::NOT_AVAILABLE]
            : ['status' => true, 'obligacion' => $obligation->toArray()]);
    }

    /**
     * POST keyword y person (1 jurídica, 2 natural, vacío todas): los terceros
     * activos con esas palabras en el documento o el nombre.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->input('keyword'), $this->input('person'))]);
    }

    /**
     * POST lo que se lleva escrito (ver LegalizacionComision::draft()) y
     * legalizacion, si se está cambiando una: el comprobante que quedaría, o por
     * qué no se puede. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $catalog = $this->catalog();
        try {
            $draft = LegalizacionComision::draft($_POST, $catalog);
        } catch (InvalidLegalizacionComision $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $voucherLines = [];
        $error = '';
        $obligation = $draft->obligation === '' ? null : $catalog->obligation($draft->obligation, (int) $this->input('legalizacion'));
        if ($obligation !== null) {
            try {
                $voucherLines = (new LegalizacionComisionAsiento($catalog))->of($draft, $obligation)['lines'];
            } catch (InvalidLegalizacionComision $e) {
                $error = $e->getMessage();
            }
        } elseif ($draft->obligation !== '') {
            $error = LegalizacionComisionRecorder::NOT_AVAILABLE;
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords($draft->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            'obligacion' => $obligation?->toArray(),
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
     * POST lo de LegalizacionComision::fromInput(), archivos[] y nombres[].
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);
        $this->requireBody();

        $files = $this->files();
        $attachments = [];
        try {
            $settlement = LegalizacionComision::fromInput($_POST, $this->catalog());
            $attachments = $files->store($_FILES['archivos'] ?? null, $_POST['nombres'] ?? null);
            $number = $this->recorder()->create($settlement, $this->guard(), $this->audit(), $attachments);
        } catch (InvalidLegalizacionComision|InvalidComprobanteWrite $e) {
            $files->discard($attachments);
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            $files->discard($attachments);

            throw $e;
        }

        $this->respond(['status' => true, 'msg' => "La legalización {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST legalizacion, lo mismo que guardar() y quitar (en JSON, los id de los
     * anexos que se quitan). La obligación no cambia.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $this->requireBody();
        $number = $this->number();
        $removed = json_decode($this->input('quitar'), true);

        $files = $this->files();
        $attachments = [];
        try {
            $settlement = LegalizacionComision::fromInput($_POST, $this->catalog());
            $attachments = $files->store($_FILES['archivos'] ?? null, $_POST['nombres'] ?? null);
            $this->recorder()->update($number, $settlement, $this->guard(), $this->audit(), $attachments, is_array($removed) ? array_map(intval(...), array_filter(array_values($removed), is_scalar(...))) : []);
        } catch (InvalidLegalizacionComision|InvalidComprobanteWrite $e) {
            $files->discard($attachments);
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (Throwable $e) {
            $files->discard($attachments);

            throw $e;
        }

        $this->respond(['status' => true, 'msg' => "La legalización {$number} se actualizó con éxito."]);
    }

    /**
     * POST legalizacion: la anula con su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidLegalizacionComision|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'La legalización se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver LegalizacionComisionSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = LegalizacionComisionSearch::fromInput($_POST);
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

        $search = LegalizacionComisionSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new LegalizacionComisionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.LegalizacionComisionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST legalizacion: la guardada y sus vecinas, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->number();
        $repository = $this->repository();
        $settlement = $repository->find($number);
        if ($settlement === null) {
            $this->respond(['status' => false, 'msg' => "La legalización {$number} no existe."]);
        }
        $files = $this->files();

        $this->respond([
            'status' => true,
            'documento' => $settlement->toArray() + ['attachments' => array_map(static fn (array $attachment): array => [
                'id' => $attachment['id'],
                'name' => $attachment['name'],
                'url' => $files->url($attachment['path']),
            ], $settlement->attachments)],
            'letras' => $this->inWords($settlement->value),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST legalizacion.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $settlement = $repository->find($this->number());
        if ($settlement === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new LegalizacionComisionPdf(
            Issuer::current(Database::mysqli()),
            $settlement,
            $repository->createdBy($settlement->number),
            $this->inWords($settlement->value),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/anulado.png',
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::LegalizacionComision, $settlement->number, $settlement->date),
        ))->render()->Output('legalizacion_comision_'.$settlement->number.'.pdf', 'I');
        die();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = 'Legalización de comisión';
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['cargando'] = true;
        $data['js'] = 'Tesoreria/Pagos/legalizacion_comision.js';
        $this->view->getView($this, 'Tesoreria/Pagos/LegalizacionComision/'.$view, $data, true);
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
    private function audit(): AuditoriaDevolucion
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];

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
        return (int) $this->validate($_POST, ['legalizacion' => 'required|integer|min:1'])['legalizacion'];
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    /**
     * PHP descarta toda la petición si pasa de post_max_size: se avisa eso y no que
     * falta la fecha.
     */
    private function requireBody(): void
    {
        if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->respond(['status' => false, 'msg' => 'Los anexos pesan demasiado para enviarlos juntos: quite algunos.']);
        }
    }

    private function files(): AnexosLegalizacion
    {
        return new AnexosLegalizacion(Storage::uploads());
    }

    private function catalog(): LegalizacionComisionCatalog
    {
        return new LegalizacionComisionCatalog(Database::mysqli());
    }

    private function recorder(): LegalizacionComisionRecorder
    {
        return new LegalizacionComisionRecorder(Database::mysqli(), $this->catalog());
    }

    private function repository(): LegalizacionComisionRepository
    {
        return new LegalizacionComisionRepository(Database::connection());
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
