<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\BienesServicios\InvalidIngreso;
use Modules\Tesoreria\BienesServicios\Ingreso;
use Modules\Tesoreria\BienesServicios\IngresoCatalog;
use Modules\Tesoreria\BienesServicios\IngresoLine;
use Modules\Tesoreria\BienesServicios\IngresoPdf;
use Modules\Tesoreria\BienesServicios\IngresoRecorder;
use Modules\Tesoreria\BienesServicios\IngresoRepository;
use Modules\Tesoreria\BienesServicios\IngresoSearch;
use Modules\Tesoreria\BienesServicios\IngresoSpreadsheet;
use Modules\Tesoreria\BienesServicios\RetencionIngreso;
use Modules\Tesoreria\BienesServicios\LiquidacionCatalog;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Ingresos bienes y servicios: crear, buscar and ver. Replaces
 * teso-ingresoBienesServicios.php, teso-buscarIngresosBienesServicios.php,
 * teso-visualizarIngresosBienesServicios.php and
 * teso-pdfIngresoBienesServicios.php; the logic lives in
 * Modules\Tesoreria\BienesServicios (Ingreso*), which reproduces the legacy pages.
 * This controller only reads the request and answers.
 */
class IngresoBienesServiciosController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/recaudos/bienes-servicios/crear';

    private const string CREATE_URL = '/tesoreria/recaudos/bienes-servicios/crear';

    private const string SEARCH_URL = '/tesoreria/recaudos/bienes-servicios/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/bienes-servicios/ver/';

    private const string TITLE = 'Ingresos bienes y servicios';

    private const string SCRIPT = 'Tesoreria/Recaudos/ingreso_bienes_servicios.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/bienes-servicios/crear');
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
        $this->view->getView($this, 'Tesoreria/Recaudos/IngresoBienesServicios/crear', $data, true);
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
        $this->view->getView($this, 'Tesoreria/Recaudos/IngresoBienesServicios/buscar', $data, true);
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
        $this->view->getView($this, 'Tesoreria/Recaudos/IngresoBienesServicios/ver', $data, true);
    }

    /**
     * The new receipt's number and the options of its selects.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        $catalog = new IngresoCatalog($connection);
        $this->respond([
            'status' => true,
            'consecutivo' => $catalog->nextNumber(),
            'liquidaciones' => $catalog->pendingSettlements(),
            'retenciones' => (new LiquidacionCatalog($connection))->withholdings(),
            'letras' => $this->inWords(0),
        ]);
    }

    /**
     * POST liquidacion and iva (JSON, the VAT of the lines on the screen):
     * what choosing the settlement in No Liquid fills.
     */
    public function getLiquidacion(): void
    {
        $this->requirePermission('w', json: true);

        $previousVat = json_decode($this->input('iva'), true);
        $previousVat = is_array($previousVat) ? array_map(fn (mixed $vat): float => is_numeric($vat) ? (float) $vat : 0.0, array_values($previousVat)) : [];
        $catalog = $this->catalog();
        $settlement = $catalog->settlement($this->input('liquidacion'), $previousVat);
        $vat = $catalog->vat($settlement['lines']);

        $this->respond([
            'status' => true,
            'data' => [
                ...$settlement,
                'lines' => array_map(fn (IngresoLine $line): array => $line->toArray(), $settlement['lines']),
                'withholdings' => array_map(fn (RetencionIngreso $withholding): array => $withholding->toArray(), $settlement['withholdings']),
                'vat' => $vat,
                'in_words' => $this->inWords(array_sum(array_map(fn (IngresoLine $line): float => $line->total, $settlement['lines']))),
            ],
        ]);
    }

    /**
     * POST buscar: the bank accounts of the picker.
     */
    public function getCuentasBancarias(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'data' => $this->catalog()->bankAccounts($this->input('buscar'))]);
    }

    /**
     * POST the receipt (see Modules\Tesoreria\BienesServicios\Ingreso).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $number = (new IngresoRecorder($connection, new IngresoCatalog($connection)))->record(
                Ingreso::fromInput($_POST),
                WriteGuard::forUser(new PeriodoCerrado($connection), (string) ($_SESSION['cedulausu'] ?? '')),
                $this->auditContext(),
            );
        } catch (InvalidIngreso|InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha guardo con Exito', 'consecutivo' => $number]);
    }

    /**
     * POST numero, concepto, documento, fecha_inicial, fecha_final.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(IngresoSearch::fromInput($_POST))]);
    }

    /**
     * POST numero, concepto, documento, fecha_inicial, fecha_final: every
     * receipt the Buscar filters find, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = IngresoSearch::fromInput($_POST);
        $spreadsheet = (new IngresoSpreadsheet(
            Issuer::current($connection),
            $search,
            $this->repository()->search($search),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.IngresoSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recibo: the receipt as Ver shows it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('recibo');
        $repository = $this->repository();
        $receipt = $repository->find($number);
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recibo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'recibo' => $receipt->toArray(),
            'letras' => $this->inWords($receipt->netValue),
            'vecinos' => $repository->neighbors($number),
        ]);
    }

    /**
     * POST recibo.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $receipt = $this->repository()->find($this->input('recibo'));
        if ($receipt === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        $pdf = new IngresoPdf(
            Issuer::current($connection),
            $receipt,
            $this->inWords($receipt->netValue),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
        $pdf->render()->Output('ingreso_bienes_servicios_'.$receipt->number.'.pdf', 'I');
        die();
    }

    /**
     * The legacy convertir() (conversor.php) followed by "PESOS M/CTE".
     */
    private function inWords(float $amount): string
    {
        return convertir($amount).' PESOS M/CTE';
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function catalog(): IngresoCatalog
    {
        return new IngresoCatalog(Database::mysqli());
    }

    private function repository(): IngresoRepository
    {
        return new IngresoRepository(Database::connection(), new LegacyNames(Database::mysqli()));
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
