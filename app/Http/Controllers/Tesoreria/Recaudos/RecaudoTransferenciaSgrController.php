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
use Modules\Contabilidad\TerceroSearch;
use Modules\Contabilidad\VigenciaUsuario;
use Modules\Tesoreria\DocumentoFirmado;
use Modules\Tesoreria\RecaudoTransferenciaSgr\InvalidRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrCatalog;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrPdf;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRecorder;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrRepository;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Recaudo transferencia SGR: crear, buscar y ver (con
 * Anular, el PDF y el Excel). La lógica está en
 * Modules\Tesoreria\RecaudoTransferenciaSgr; aquí solo se lee la petición y se
 * responde.
 */
class RecaudoTransferenciaSgrController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/recaudos/transferencia-sgr/crear';

    /**
     * La ruta anterior de la opción: una base sin el menú sincronizado todavía
     * guarda los permisos con ella.
     */
    private const string LEGACY_OPTION = 'teso-recaudotransferenciasgr';

    private const string CREATE_URL = '/tesoreria/recaudos/transferencia-sgr/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/transferencia-sgr/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/transferencia-sgr/ver/';

    private const string TITLE = 'Recaudo transferencia SGR';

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
        $data['cuentas'] = $this->repository()->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * De solo consulta. Anular sale si está activo y su fecha en un periodo que
     * el usuario tenga abierto.
     *
     * @param  string  $consecutivo  el número del recaudo
     */
    public function ver(string $consecutivo): void
    {
        $this->requirePermission('r');

        $number = (int) $consecutivo;
        $collection = $this->repository()->find($number);
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'anular' => ['mostrar' => $collection !== null && checkPermiso('d', $this->option()) && $this->recorder()->canAnnul($collection->status, $collection->date, $this->userDocument()), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $collection !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['consecutivo'] = $number;
        $data['periodo_abierto'] = $collection !== null && $this->isOpen($collection->date);
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST: los centros de costo, las cuentas bancarias, las fuentes de recurso
     * y la vigencia del usuario.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'centros' => $catalog->costCenters(),
            'cuentas' => $catalog->bankAccounts(),
            'fuentes' => $catalog->sources(),
            'vigencia' => $this->userFiscalYear(),
        ]);
    }

    /**
     * POST destino, centro_costo y fecha: las retenciones que se ofrecen, cada
     * una con el motivo por el que no se podría contabilizar.
     */
    public function getRetenciones(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'retenciones' => $this->recorder()->withholdings($this->text('destino'), $this->text('centro_costo'), $this->text('fecha'))]);
    }

    /**
     * POST keyword y person (1 jurídica, 2 natural, vacío todas): los terceros
     * activos con esas palabras en el documento o el nombre.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find($this->text('keyword'), $this->text('person'))]);
    }

    /**
     * POST lo que se lleva escrito (ver NuevoRecaudoSgr::draft()): el total en
     * letras, por qué la fecha no sirve y el comprobante que quedaría, o por qué
     * no se puede armar. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('w', json: true);

        $voucherLines = [];
        $error = '';
        try {
            $draft = NuevoRecaudoSgr::draft($_POST);
        } catch (InvalidRecaudoSgr $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        try {
            $voucherLines = $this->recorder()->voucherLines($draft);
        } catch (InvalidRecaudoSgr $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames(Database::mysqli());

        $this->respond([
            'status' => true,
            'letras' => $this->inWords($draft->total()),
            'periodo_abierto' => $draft->date === '' || $this->isOpen($draft->date),
            'error_fecha' => $draft->date === '' ? '' : $this->recorder()->dateRefusal($draft->date),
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
     * POST fecha, concepto, destino, cuenta, centro_costo, tercero, ingresos y
     * retenciones (ver NuevoRecaudoSgr::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(NuevoRecaudoSgr::fromInput($_POST), $this->userFiscalYear(), $this->guard(), $this->audit());
        } catch (InvalidRecaudoSgr|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST los filtros (ver RecaudoSgrSearch::fromInput()): una página.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = RecaudoSgrSearch::fromInput($_POST);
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

        $search = RecaudoSgrSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new RecaudoSgrSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RecaudoSgrSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recaudo: lo anula con sus retenciones y su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:1']);

        try {
            $this->recorder()->annul((int) $input['recaudo'], $this->guard(), $this->audit());
        } catch (InvalidRecaudoSgr|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El recaudo se anuló con éxito.']);
    }

    /**
     * POST recaudo: el recaudo, su valor en letras y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['recaudo' => 'required|integer|min:0']);

        $number = (int) $input['recaudo'];
        $repository = $this->repository();
        $collection = $repository->find($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $collection->toArray(),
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

        $collection = $this->repository()->find((int) $this->text('recaudo'));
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
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::RecaudoTransferenciaSgr, $collection->number, $collection->date),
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
        $data['cargando'] = true;
        $data['js'] = self::SCRIPT;
        // El enlace para modificar los conceptos de una retención.
        $data['parametriza'] = (bool) ($_SESSION['opciones_permisos']['tesoreria/recursos/retenciones-pagos/buscar']['u'] ?? false);
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoTransferenciaSgr/'.$view, $data, true);
    }

    /**
     * convertir() (conversor.php) seguido de "PESOS M/CTE".
     */
    private function inWords(float $total): string
    {
        return trim(convertir($total)).' PESOS M/CTE';
    }

    /**
     * Quién actúa, desde dónde y cuándo, para la auditoría.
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

    private function userFiscalYear(): string
    {
        return (new VigenciaUsuario(Database::mysqli()))->of($this->userDocument());
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function isOpen(string $date): bool
    {
        return (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $date);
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
     * La ruta con que la sesión guarda los permisos de esta pantalla.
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
