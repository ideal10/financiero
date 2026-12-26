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
use Modules\Tesoreria\IngresosInternos\IngresoFingerprint;
use Modules\Tesoreria\IngresosInternos\RubroLiquidacion;
use Modules\Tesoreria\LiquidacionTransferencia\LiquidacionTransferenciaCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionManual;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidRecaudo;
use Modules\Tesoreria\RecaudoPorClasificar\Recaudo;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoPdf;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoRepository;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoSearch;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recaudo > Recaudo por clasificar: crear, buscar y ver (con
 * Guardar, Anular, la identificación manual, el PDF y el Excel). La lógica está
 * en Modules\Tesoreria\RecaudoPorClasificar; aquí solo se lee la petición y se
 * responde.
 */
class RecaudoPorClasificarController extends Controller
{
    /** La opción del menú, que da los permisos. */
    private const string OPTION = 'tesoreria/recaudos/por-clasificar/crear';

    private const string CREATE_URL = '/tesoreria/recaudos/por-clasificar/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/por-clasificar/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/por-clasificar/ver/';

    private const string TITLE = 'Recaudo por clasificar';

    private const string SCRIPT = 'Tesoreria/Recaudos/recaudo_por_clasificar.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/por-clasificar/crear');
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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['cuentas'] = $this->repository()->accounts();
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * Guardar y Anular salen solo si está activo, sin identificar y con su
     * fecha en un periodo que el usuario tenga abierto.
     *
     * @param  string  $id  el número del recaudo; vacío abre el último
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $repository = $this->repository();
        $number = $id !== '' ? (int) $id : $repository->latest();
        $collection = $repository->find((string) $number);
        $isOpen = $collection !== null && (new PeriodoCerrado(Database::mysqli()))->isOpenFor($this->userDocument(), $collection->date);
        $canChange = $isOpen && $collection->canChange();
        $canSave = $canChange && checkPermiso('u', self::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'anular' => ['mostrar' => $canChange && checkPermiso('d', self::OPTION), 'funcion' => 'anular(objDocumento)'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => $collection !== null, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?documento={$number}"],
        ];
        $data['consecutivo'] = $number;
        $data['editable'] = $canSave;
        $data['periodo_abierto'] = $isOpen;
        $data['identifica'] = (bool) checkPermiso('w', self::OPTION);
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * POST recaudo, al editar: los ingresos que puede llevar (el primero, el de
     * las líneas nuevas), con su rubro y la huella de su parametrización; los
     * centros de costo, las cuentas bancarias y la vigencia del usuario.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'ingresos' => $this->incomes($catalog->incomes($this->storedNumber())),
            'centros' => $catalog->costCenters(),
            'cuentas' => $catalog->bankAccounts(),
            'vigencia' => (new VigenciaUsuario(Database::mysqli()))->of($this->userDocument()),
        ]);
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
     * POST lo que se lleva escrito (ver Recaudo::draft()) y, al editar, recaudo:
     * el comprobante que quedaría, o por qué no se puede. No guarda nada.
     */
    public function previsualizar(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $catalog = $this->catalog();
        try {
            $draft = Recaudo::draft($_POST, $catalog->incomes($this->storedNumber()), $catalog->bankAccount($this->input('cuenta')));
        } catch (InvalidRecaudo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $voucherLines = [];
        $error = '';
        try {
            $voucherLines = (new RecaudoRecorder($connection, $catalog))->voucherLines($draft);
        } catch (InvalidRecaudo $e) {
            $error = $e->getMessage();
        }
        $names = new LegacyNames($connection);

        $this->respond([
            'status' => true,
            'letras' => $this->inWords((float) $draft->total()),
            'periodo_abierto' => (new PeriodoCerrado($connection))->isOpenFor($this->userDocument(), $draft->date),
            // Sin la cuenta bancaria solo se sabría la mitad del comprobante.
            'comprobante' => $draft->bankAccount === '' ? [] : array_map(static fn (ComprobanteLine $line): array => [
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
     * POST fecha, cuenta, concepto, tercero, cc y lineas (ver Recaudo).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = (new RecaudoRecorder(Database::mysqli(), $this->catalog()))->create($this->collection(null), $this->guard(), $this->audit(), (string) ($_SESSION['usuario'] ?? ''));
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se guardó con éxito.", 'consecutivo' => $number]);
    }

    /**
     * POST recaudo y lo mismo que guardar().
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $number = $this->number();

        try {
            (new RecaudoRecorder(Database::mysqli(), $this->catalog()))->update($number, $this->collection($number), $this->guard(), $this->audit());
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "El recaudo {$number} se actualizó con éxito."]);
    }

    /**
     * POST recaudo: lo anula con su comprobante.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            (new RecaudoAnnulment(Database::mysqli()))->annul($this->number(), $this->guard(), $this->audit());
        } catch (InvalidRecaudo|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El recaudo se anuló con éxito.']);
    }

    /**
     * POST los filtros (ver RecaudoSearch::fromInput()): una página.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $search = RecaudoSearch::fromInput($_POST);
        $repository = $this->repository();
        $found = $repository->search($search);
        $this->respond([
            'status' => true,
            'data' => $found['rows'],
            'total' => $found['total'],
            'valor' => $found['amount'],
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

        $search = RecaudoSearch::fromInput([...$_POST, 'por_pagina' => '']);
        $spreadsheet = (new RecaudoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search)['rows'],
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RecaudoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recaudo: el recaudo y sus vecinos, para Ver.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('recaudo');
        $repository = $this->repository();
        $collection = $repository->find($number);
        if ($collection === null) {
            $this->respond(['status' => false, 'msg' => "El recaudo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'documento' => $collection->toArray(),
            'letras' => $this->inWords((float) $collection->total()),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST recaudo y comprobante: guarda la identificación manual.
     */
    public function guardarIdentificacion(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $message = (new IdentificacionManual(Database::mysqli()))->identify($this->input('recaudo'), $this->rawInput('comprobante'), $this->audit());
        } catch (InvalidRecaudo $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => $message]);
    }

    /**
     * POST recaudo.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $collection = $this->repository()->find($this->input('recaudo'));
        if ($collection === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new RecaudoPdf(
            Issuer::current($connection),
            $collection,
            $this->inWords((float) $collection->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ['assets/img/anulado.png'],
            signatories: (new DocumentSigners(Database::connection()))->of(DocumentoFirmado::RecaudoPorClasificar, $collection->number, $collection->date),
        );
        $pdf->render()->Output('recaudo_por_clasificar_'.$collection->number.'.pdf', 'I');
        die();
    }

    /**
     * convertir() (conversor.php) seguido de "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    /**
     * Lo enviado, con la cuenta bancaria y los ingresos que se pueden usar.
     *
     * @param  int|null  $number  el recaudo que se edita
     *
     * @throws InvalidRecaudo
     */
    private function collection(?int $number): Recaudo
    {
        $catalog = $this->catalog();

        return Recaudo::fromInput($_POST, $catalog->incomes($number), $catalog->bankAccount($this->input('cuenta')));
    }

    /**
     * Cada ingreso con el rubro que tenga parametrizado, que este recaudo no
     * afecta, y la huella con que la pantalla sabe si cambió.
     *
     * @param  list<array{code: string, name: string}>  $incomes
     * @return list<array{code: string, name: string, rubros: list<array{rubro: string, rubro_name: string}>, fingerprint: string}>
     */
    private function incomes(array $incomes): array
    {
        $connection = Database::connection();
        $codes = array_column($incomes, 'code');
        $parametrized = array_column((new RubroLiquidacion($connection))->incomes(array_values(array_filter(
            (new LiquidacionTransferenciaCatalog($connection))->incomes(),
            static fn (array $income): bool => in_array((string) $income['code'], $codes, true),
        ))), null, 'code');

        return (new IngresoFingerprint($connection))->incomes(array_map(static fn (array $income): array => $income + [
            'rubros' => array_values(array_map(
                static fn (array $source): array => ['rubro' => $source['rubro'], 'rubro_name' => $source['rubro_name']],
                array_filter($parametrized[$income['code']]['sources'] ?? [], static fn (array $source): bool => $source['rubro'] !== ''),
            )),
        ], $incomes));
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
        // Los enlaces para modificar los parámetros del ingreso.
        $data['parametriza'] = (bool) ($_SESSION['opciones_permisos']['tesoreria/ingresos/menu']['w'] ?? false);
        $this->view->getView($this, 'Tesoreria/Recaudos/RecaudoPorClasificar/'.$view, $data, true);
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
        return (int) $this->validate($_POST, ['recaudo' => 'required|integer|min:1'])['recaudo'];
    }

    /**
     * El recaudo que se edita, o null al crear.
     */
    private function storedNumber(): ?int
    {
        return ctype_digit($this->input('recaudo')) ? (int) $this->input('recaudo') : null;
    }

    private function input(string $key): string
    {
        return trim($this->rawInput($key));
    }

    /**
     * Un valor como llegó, para lo que la página vieja guardaba sin tocar.
     */
    private function rawInput(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? (string) $_POST[$key] : '';
    }

    private function catalog(): RecaudoCatalog
    {
        return new RecaudoCatalog(Database::mysqli());
    }

    private function repository(): RecaudoRepository
    {
        $connection = Database::mysqli();

        return new RecaudoRepository(Database::connection(), new LegacyNames($connection), new RecaudoCatalog($connection));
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
