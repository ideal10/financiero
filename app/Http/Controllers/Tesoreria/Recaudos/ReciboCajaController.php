<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use AMS\PropertyTax;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\VigenciaUsuario;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\ReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRecorder;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaSearch;
use Modules\Tesoreria\ReciboCaja\ReciboCajaSpreadsheet;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\LiquidacionesPendientes;
use Modules\Tesoreria\Parametros\Caja;
use Modules\Tesoreria\Parametros\CajaRepository;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Recibo de caja: crear, buscar and ver. Replaces
 * teso-recibocaja.php, teso-buscarecibocaja.php and teso-recibocajaver.php
 * (with its notes window, notaspararevelacioneditar.php); the logic lives in
 * Modules\Tesoreria\ReciboCaja, which reproduces the legacy pages. This
 * controller only reads the request and answers. The receipt PDF is still
 * teso-pdfrecaja01.php.
 */
class ReciboCajaController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'tesoreria/recaudos/recibos-caja/crear';

    private const string CREATE_URL = '/tesoreria/recaudos/recibos-caja/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/recibos-caja/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/recibos-caja/ver/';

    private const string TITLE = 'Recibo de caja';

    private const string SCRIPT = 'Tesoreria/Recaudos/recibo_caja.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/recibos-caja/crear');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => checkPermiso('w', self::OPTION), 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/ReciboCaja/crear', $data, true);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'csv' => ['mostrar' => true, 'funcion' => 'csv()'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/ReciboCaja/buscar', $data, true);
    }

    /**
     * @param  string  $id  the receipt number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?recibo={$number}"],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/ReciboCaja/ver', $data, true);
    }

    /**
     * The new receipt's number, the active cash boxes (the primary one
     * first, which the screen proposes) and whether the user may save.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'cajas' => array_map(fn (Caja $cashBox): array => $cashBox->toArray(), $catalog->cashBoxes()),
            'puede_guardar' => checkPermiso('w', self::OPTION),
        ]);
    }

    /**
     * POST tipo, liquidacion, vigencia: what typing the settlement number
     * fills (the concept only when it was empty, on the client).
     */
    public function getLiquidacion(): void
    {
        $this->requirePermission('r', json: true);

        $type = TipoRecibo::tryFrom($this->input('tipo'));
        if ($type === null) {
            $this->respond(['status' => false, 'msg' => 'Seleccione el tipo de recaudo.']);
        }
        $year = $this->input('vigencia');
        $catalog = $this->catalog();
        try {
            $settlement = $catalog->settlement($type, $this->input('liquidacion'), $year, $catalog->receiptFee(date('Y')));
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $total = (float) $settlement->total();
        $this->respond([
            'status' => true,
            'data' => [...$settlement->toArray(), 'in_words' => $total != 0 ? $this->inWords($total) : ''],
        ]);
    }

    /**
     * POST tipo, buscar, pagina: the settlements of that type a receipt can
     * still collect (see Modules\Tesoreria\ReciboCaja\LiquidacionesPendientes).
     */
    public function getLiquidaciones(): void
    {
        $this->requirePermission('r', json: true);

        $type = TipoRecibo::tryFrom($this->input('tipo'));
        if ($type === null) {
            $this->respond(['status' => false, 'msg' => 'Seleccione el tipo de recaudo.']);
        }
        $result = $this->pendingSettlements()->search($type, $this->input('buscar'), max(1, (int) $this->input('pagina')));
        $this->respond(['status' => true, 'data' => $result['rows'], ...$result['pagination']->toArray()]);
    }

    /**
     * POST buscar: the bank accounts of the picker.
     */
    public function getCuentasBancarias(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->bankAccounts($this->input('buscar'))]);
    }

    /**
     * POST the receipt (see Modules\Tesoreria\ReciboCaja\ReciboCaja). On an
     * error the screen gets the next free number, as the legacy screen
     * replaced it when the shown one was taken.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $catalog = new ReciboCajaCatalog($connection);
        try {
            $recorder = new ReciboCajaRecorder(
                $connection,
                $catalog,
                new PeriodoCerrado($connection),
                fn (string $amount, int $settlement): array => (new PropertyTax())->recordPaymentReceipt($amount, $settlement),
            );
            $number = $recorder->record(
                ReciboCaja::fromInput($_POST),
                (string) ($_SESSION['cedulausu'] ?? ''),
                (string) ($_SESSION['nickusu'] ?? ''),
                (string) ($_SESSION['usuario'] ?? ''),
                audit: $this->auditContext(),
            );
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage(), 'consecutivo' => $catalog->nextNumber()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado el Recibo de Caja con Exito', 'consecutivo' => $number]);
    }

    /**
     * POST numero, fecha_inicial, fecha_final, tipo, pagina, por_pagina.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $search = ReciboCajaSearch::fromInput($_POST);
        if (! $search->isFiltered()) {
            $this->respond(['status' => false, 'msg' => 'Utilice el filtro de busqueda', 'data' => []]);
        }
        $result = $this->repository()->search($search);

        $this->respond(['status' => true, 'data' => $result['rows'], ...$result['pagination']->toArray()]);
    }

    /**
     * POST the Buscar filters: every receipt they find, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = ReciboCajaSearch::fromInput($_POST)->allRows();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new ReciboCajaSpreadsheet(
            Issuer::current($connection),
            $search,
            $this->repository()->search($search, withAddress: true)['rows'],
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ReciboCajaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recibo: the receipt as Ver shows it, with the lines and the charge
     * per receipt of the user's year, as the legacy screen read them.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('recibo');
        $userYear = (new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? ''));
        $repository = $this->repository();
        $receipt = $repository->find($number, $userYear, $this->catalog()->receiptFee($userYear));
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recibo {$number} no existe."]);
        }
        $total = $receipt->total();

        $this->respond([
            'status' => true,
            'recibo' => $receipt->toArray(),
            'letras' => $total != 0 ? $this->inWords($total) : '',
            'vecinos' => $repository->neighbors($receipt->number),
        ]);
    }

    /**
     * POST recibo, nota, valor: the notes window of Ver.
     */
    public function guardarNota(): void
    {
        $this->requirePermission('r', json: true);

        date_default_timezone_set('America/Bogota');
        $this->repository()->saveNote(
            $this->input('recibo'),
            $this->input('nota'),
            $this->input('valor'),
            (string) ($_SESSION['usuario'] ?? ''),
            date('G').':'.(int) date('i'),
        );
        $this->respond(['status' => true, 'msg' => 'Se ha guardado la nota']);
    }

    /**
     * The legacy convertirdecimal() (funciones.inc, not loaded here) on top of
     * convertir() (conversor.php): the pesos, and the cents when there are.
     */
    private function inWords(float $amount): string
    {
        [$pesos, $cents] = explode('.', number_format($amount, 2, '.', ''));
        $words = convertir((int) $pesos).' PESOS';

        return ($cents !== '00' ? $words.' CON '.convertir((int) $cents).' CENTAVOS' : $words).' M/CTE';
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): ReciboCajaCatalog
    {
        return new ReciboCajaCatalog(Database::mysqli());
    }

    private function pendingSettlements(): LiquidacionesPendientes
    {
        $connection = Database::mysqli();

        return new LiquidacionesPendientes(Database::connection(), new LegacyNames($connection), new ReciboCajaCatalog($connection));
    }

    private function repository(): ReciboCajaRepository
    {
        $connection = Database::mysqli();

        return new ReciboCajaRepository(Database::connection(), new LegacyNames($connection), new ReciboCajaCatalog($connection), new CajaRepository($connection));
    }

    /**
     * Who is acting, from where and when, for the audit log.
     */
    private function auditContext(): AuditContext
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
