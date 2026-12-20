<?php

namespace App\Http\Controllers\Tesoreria\Recaudos;

use App\Http\Controllers\Controller;
use Modules\Contabilidad\LegacyNames;
use Modules\Contabilidad\PeriodoCerrado;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\ReciboCaja\Anulacion\AnulacionRepository;
use Modules\Tesoreria\ReciboCaja\Anulacion\AnulacionSearch;
use Modules\Tesoreria\ReciboCaja\Anulacion\ReciboCajaAnnulment;
use Modules\Tesoreria\Parametros\CajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use Modules\Tesoreria\ReciboCaja\ReciboCajaRepository;
use Modules\Tesoreria\ReciboCaja\ReciboCajaSpreadsheet;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Anular recibo de caja: buscar (with the Anular button) and
 * ver. Replaces teso-anularecibocaja.php, teso-anularrecibover.php and
 * teso-anularrecibodecajaexcel.php; the logic lives in
 * Modules\Tesoreria\ReciboCaja\Anulacion, which reproduces the legacy pages. This
 * controller only reads the request and answers. The receipt PDF is still
 * teso-pdfrecaja01.php.
 */
class AnularReciboCajaController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'tesoreria/recaudos/anular-recibos-caja/buscar';

    private const string SEARCH_URL = '/tesoreria/recaudos/anular-recibos-caja/buscar';

    private const string VIEW_URL = '/tesoreria/recaudos/anular-recibos-caja/ver/';

    /** Where Nuevo of Ver went: a new cash receipt. */
    private const string NEW_RECEIPT_URL = '/tesoreria/recaudos/recibos-caja/crear';

    private const string TITLE = 'Anular recibo de caja';

    private const string SCRIPT = 'Tesoreria/Recaudos/anular_recibo_caja.js';

    private const string FILE_NAME = 'anular_recibos_caja.xlsx';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/recaudos/anular-recibos-caja/buscar');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Recaudos/AnularReciboCaja/buscar', $data, true);
    }

    /**
     * @param  string  $id  the receipt number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::NEW_RECEIPT_URL],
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
        $this->view->getView($this, 'Tesoreria/Recaudos/AnularReciboCaja/ver', $data, true);
    }

    /**
     * POST numero, concepto, fecha_inicial, fecha_final, pagina, por_pagina.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $search = AnulacionSearch::fromInput($_POST);
        if (! $search->isFiltered()) {
            $this->respond(['status' => false, 'msg' => 'Utilice el filtro de busqueda', 'data' => []]);
        }
        $result = $this->receipts()->search($search);

        $this->respond(['status' => true, 'data' => $result['rows'], ...$result['pagination']->toArray()]);
    }

    /**
     * POST the Buscar filters: every receipt they find, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $connection = Database::mysqli();
        $search = AnulacionSearch::fromInput($_POST)->allRows();
        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new ReciboCajaSpreadsheet(
            Issuer::current($connection),
            $search,
            $this->receipts()->search($search, withAddress: true)['rows'],
            date('d/m/Y H:i'),
            Branding::logoPath(),
            'ANULAR RECIBOS DE CAJA',
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.self::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST recibo: annuls it (see ReciboCajaAnnulment). As on the legacy
     * screen, the read permission of the option is enough.
     */
    public function anular(): void
    {
        $this->requirePermission('r', json: true);

        $connection = Database::mysqli();
        $number = $this->input('recibo');
        try {
            (new ReciboCajaAnnulment(
                $connection,
                new PeriodoCerrado($connection),
                new ReciboPredialAnnulment($connection),
                new AnulacionRepository($connection),
            ))->annul($number, (string) ($_SESSION['cedulausu'] ?? ''));
        } catch (InvalidReciboCaja $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Se anuló el recibo de caja No {$number}"]);
    }

    /**
     * POST recibo: the receipt as Ver shows it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = $this->input('recibo');
        $connection = Database::mysqli();
        $receipt = (new AnulacionRepository($connection))->find($number);
        if ($receipt === null) {
            $this->respond(['status' => false, 'msg' => "El recibo {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'recibo' => $receipt,
            'letras' => $receipt['total'] != 0 ? $this->inWords($receipt['total']) : '',
            'vecinos' => $this->receipts()->neighbors($receipt['number']),
        ]);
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

    private function receipts(): ReciboCajaRepository
    {
        $connection = Database::mysqli();

        return new ReciboCajaRepository(Database::connection(), new LegacyNames($connection), new ReciboCajaCatalog($connection), new CajaRepository($connection));
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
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
