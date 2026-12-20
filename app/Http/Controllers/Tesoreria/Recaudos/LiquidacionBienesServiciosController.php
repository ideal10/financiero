<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\CentroCostoRepository;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\TerceroSearch;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\BienesServicios\InvalidLiquidacion;
use Modules\Tesoreria\BienesServicios\Liquidacion;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use Modules\Tesoreria\BienesServicios\LiquidacionLine;
use Modules\Tesoreria\BienesServicios\LiquidacionPdf;
use Modules\Tesoreria\BienesServicios\LiquidacionRecorder;
use Modules\Tesoreria\BienesServicios\LiquidacionRepository;
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;
use Modules\Tesoreria\BienesServicios\LiquidacionSpreadsheet;
use Modules\Tesoreria\BienesServicios\RetencionLiquidacion;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Liquidación bienes y servicios: crear, buscar and ver. Replaces
 * teso-liquidabienesservicios.php, teso-liquidabienesserviciosbuscar.php,
 * teso-liquidabienesserviciosver.php and teso-liquidabienesserviciosverPdf.php;
 * the logic lives in Modules\Tesoreria\BienesServicios, which reproduces the
 * legacy pages. This controller only reads the request and answers.
 */
class LiquidacionBienesServiciosController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'tesoreria/liquidaciones/bienes-servicios/crear';

    private const string CREATE_URL = '/tesoreria/liquidaciones/bienes-servicios/crear';

    private const string SEARCH_URL = '/tesoreria/liquidaciones/bienes-servicios/buscar';

    private const string VIEW_URL = '/tesoreria/liquidaciones/bienes-servicios/ver/';

    private const string TITLE = 'Liquidación bienes y servicios';

    private const string SCRIPT = 'Tesoreria/Recaudos/liquidacion_bienes_servicios.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/liquidaciones/bienes-servicios/crear');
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
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionBienesServicios/crear', $data, true);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionBienesServicios/buscar', $data, true);
    }

    /**
     * @param  string  $id  the settlement number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $annulment = $this->repository()->annulment((string) $number);
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', self::OPTION), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'anular' => ['mostrar' => ($annulment['annulment'] ?? '') === 'allowed' && checkPermiso('d', self::OPTION), 'funcion' => 'anular()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?liquidacion={$number}"],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/LiquidacionBienesServicios/ver', $data, true);
    }

    /**
     * The new settlement's number and the options of its selects.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $catalog = new LiquidacionCatalog($connection);
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'retenciones' => $catalog->withholdings(),
            'retenciones_iniciales' => array_map(fn (RetencionLiquidacion $withholding): array => $withholding->toArray(), $catalog->defaultWithholdings()),
        ]);
    }

    /**
     * POST buscar: the incomes of the picker.
     */
    public function getIngresos(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->incomes($this->input('buscar'))]);
    }

    /**
     * POST codigo: the income typed on the screen.
     */
    public function getIngreso(): void
    {
        $this->requirePermission('w', json: true);

        $income = $this->catalog()->income($this->input('codigo'));
        if ($income === null) {
            $this->respond(['status' => false, 'msg' => 'Codigo Ingresos Incorrecto']);
        }

        $this->respond(['status' => true, 'data' => $income]);
    }

    /**
     * POST ingreso, buscar: the sources of an income.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->sources($this->input('ingreso'), $this->input('buscar'))]);
    }

    /**
     * POST buscar: the third parties of the picker.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => (new TerceroSearch(Database::connection()))->search($this->input('buscar'))]);
    }

    /**
     * POST documento: the name of the third party typed on the screen.
     */
    public function getTercero(): void
    {
        $this->requirePermission('w', json: true);

        $name = (new LegacyNames(Database::mysqli()))->thirdParty($this->input('documento'));
        if ($name === '') {
            $this->respond(['status' => false, 'msg' => 'Tercero Incorrecto o no Existe']);
        }

        $this->respond(['status' => true, 'nombre' => $name]);
    }

    /**
     * POST codigo, nombre, cc, fuente, valor, conciva, vconcepto, causacion
     * and gravado: the line the Agregar button adds.
     */
    public function calcularLinea(): void
    {
        $this->requirePermission('w', json: true);

        $isTaxed = $this->input('gravado') === 'S';
        $line = LiquidacionLine::calculate(
            $this->input('codigo'),
            $this->input('nombre'),
            $this->input('cc'),
            $this->input('fuente'),
            $this->input('valor'),
            $this->input('conciva'),
            $this->input('vconcepto'),
            $this->input('causacion'),
            $isTaxed,
            $isTaxed ? $this->catalog()->vatConcept($this->input('conciva')) : null,
        );

        $this->respond(['status' => true, 'data' => $line->toArray()]);
    }

    /**
     * POST the settlement (see Modules\Tesoreria\BienesServicios\Liquidacion).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $number = (new LiquidacionRecorder($connection, new PeriodoCerrado($connection), new LiquidacionCatalog($connection)))
                ->record(Liquidacion::fromInput($_POST), (string) ($_SESSION['cedulausu'] ?? ''), $this->auditContext());
        } catch (InvalidLiquidacion|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado el Recaudo con Exito', 'consecutivo' => $number]);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(LiquidacionSearch::fromInput($_POST))]);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final: the settlements
     * Buscar finds, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = LiquidacionSearch::fromInput($_POST);
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new LiquidacionSpreadsheet(
            Issuer::current($connection),
            $search,
            $this->repository()->search($search),
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.LiquidacionSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST liquidacion.
     */
    public function anular(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->repository()->annul($this->input('liquidacion'), $this->auditContext());
        } catch (InvalidLiquidacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $this->respond(['status' => true, 'msg' => 'La liquidación se anuló con éxito.']);
    }

    /**
     * POST liquidacion: the settlement, the withholdings Ver lets the user
     * add, and the settlements before and after it for the arrows.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('liquidacion');
        $catalog = $this->catalog();
        $repository = $this->repository();
        $settlement = $repository->find($number, $catalog->defaultWithholdings());
        if ($settlement === null) {
            $this->respond(['status' => false, 'msg' => "La liquidación {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'liquidacion' => $settlement->toArray(),
            'recaudo' => $repository->annulment($number),
            'vecinas' => $repository->neighbors($number),
            'letras' => $this->inWords($settlement->total()),
            'retenciones' => $catalog->withholdings(),
        ]);
    }

    /**
     * POST total: the amount in words, as the screens show it under the lines.
     */
    public function getLetras(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'letras' => $this->inWords((float) $this->input('total'))]);
    }

    /**
     * POST liquidacion and retenciones (JSON, the ones on the Ver screen).
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $settlement = $this->repository()->find($this->input('liquidacion'));
        if ($settlement === null) {
            http_response_code(404);
            die();
        }
        $withholdings = json_decode($this->input('retenciones'), true);
        $settlement = $settlement->withWithholdings(array_map(
            RetencionLiquidacion::fromInput(...),
            is_array($withholdings) ? array_values(array_filter($withholdings, 'is_array')) : [],
        ));

        date_default_timezone_set('America/Bogota');
        $pdf = new LiquidacionPdf(
            Issuer::current($connection),
            $settlement,
            $this->inWords($settlement->total()),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
        $pdf->render()->Output('liquidacion_bienes_servicios_'.$settlement->number.'.pdf', 'I');
        die();
    }

    /**
     * The legacy convertir() (conversor.php) followed by "Pesos".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' Pesos';
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): LiquidacionCatalog
    {
        return new LiquidacionCatalog(Database::mysqli());
    }

    private function repository(): LiquidacionRepository
    {
        $connection = Database::mysqli();

        return new LiquidacionRepository(Database::connection(), new LegacyNames($connection), new AuditLog($connection));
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
