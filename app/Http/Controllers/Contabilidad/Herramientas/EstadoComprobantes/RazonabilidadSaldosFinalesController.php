<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosCalculator;
use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosRequest;
use Modules\Contabilidad\RazonabilidadSaldos\RazonabilidadSaldosSpreadsheet;
use Modules\Contabilidad\CentroCostoRepository;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Razonabilidad saldos finales. Replaces cont-razonabilidadsaldofinal.php,
 * which now forwards here; the rows come from
 * Modules\Contabilidad\RazonabilidadSaldos, which reproduces the legacy screen.
 * This controller only reads the request and answers.
 */
class RazonabilidadSaldosFinalesController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/herramientas/estado-comprobantes/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function reporte(): void
    {
        $this->requirePermission();

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/herramientas/estado-comprobantes/estructura'],
        ];
        $data['titulo_pagina'] = 'Razonabilidad saldos finales';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/razonabilidad_saldos_finales.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/RazonabilidadSaldosFinales/reporte', $data, true);
    }

    /**
     * The active cost centers for the filter and the legacy default dates:
     * January 1 of this year and today, in Bogota.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
        $this->respond([
            'status' => true,
            'centros' => (new CentroCostoRepository(Database::connection()))->active(),
            'fecha' => $today->format('Y').'-01-01',
            'fecha2' => $today->format('Y-m-d'),
        ]);
    }

    /**
     * POST the filters (see RazonabilidadSaldosRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = RazonabilidadSaldosRequest::criteria($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $result = (new RazonabilidadSaldosCalculator(Database::connection()))->calculate($criteria);
        $lines = array_map(
            /* As the legacy screen showed it: number_format, two decimals, comma thousands. */
            fn (array $line): array => [...$line, 'closing_balance_formato' => number_format($line['closing_balance'], 2)],
            $result->toArray()['lines'],
        );
        $this->respond(['status' => true, 'data' => ['lines' => $lines]]);
    }

    /**
     * POST the filters of the last Generar: the Excel of the whole report
     * (see RazonabilidadSaldosSpreadsheet).
     */
    public function exportar(): void
    {
        $this->requirePermission();

        try {
            $criteria = RazonabilidadSaldosRequest::criteria($_POST, new DateTimeImmutable('today', new DateTimeZone('America/Bogota')));
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $connection = Database::mysqli();
        $result = (new RazonabilidadSaldosCalculator(Database::connection()))->calculate($criteria);
        $spreadsheet = (new RazonabilidadSaldosSpreadsheet(
            Issuer::current($connection),
            $result,
            $criteria,
            $this->costCenterName($criteria->costCenter),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.RazonabilidadSaldosSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The filtered cost center as the filter shows it ("01 - Central"),
     * blank for every cost center.
     */
    private function costCenterName(string $costCenter): string
    {
        if ($costCenter === '') {
            return '';
        }
        foreach ((new CentroCostoRepository(Database::connection()))->active() as $center) {
            if ($center['code'] === $costCenter) {
                return $center['code'].' - '.$center['name'];
            }
        }

        return $costCenter;
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('w', self::OPTION)) {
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
