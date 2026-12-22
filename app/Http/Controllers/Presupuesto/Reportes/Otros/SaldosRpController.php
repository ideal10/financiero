<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Otros;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\SaldosRp\FilaSaldoRp;
use Modules\Presupuesto\SaldosRp\FiltrosSaldosRp;
use Modules\Presupuesto\SaldosRp\InvalidSaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRp;
use Modules\Presupuesto\SaldosRp\SaldosRpQuery;
use Modules\Presupuesto\SaldosRp\SaldosRpSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Reportes saldos Registros Presupuestales, en
 * pantalla y Excel. La lógica está en Modules\Presupuesto\SaldosRp (ver
 * docs/es/presupuesto/saldos-rp.md).
 */
final class SaldosRpController extends Controller
{
    private const string OPTION = 'presupuesto/reportes/otros/saldos-rp';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/reportes/otros/saldos-rp');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET: la pantalla, con las fechas del 1 de enero a hoy.
     */
    public function reporte(): void
    {
        $this->requirePermission();
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-ejecucionpresupuestal.php'],
        ];
        $data['titulo_pagina'] = SaldosRp::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Otros/saldos_rp.js';
        $data['fecha_final'] = $this->now('Y-m-d');
        $data['fecha_inicial'] = substr($data['fecha_final'], 0, 4).'-01-01';
        $this->view->getView($this, 'Presupuesto/Reportes/Otros/saldos-rp', $data, true);
    }

    /**
     * POST los filtros (FiltrosSaldosRp::desde()): las filas y sus totales.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $reporte = $this->query()->reporte(FiltrosSaldosRp::desde($_POST));
            $this->respond([
                'status' => true,
                'filas' => array_map(fn (FilaSaldoRp $fila): array => $fila->toArray(), $reporte->filas),
                'totales' => $reporte->totales(),
                'cantidad' => $reporte->cantidadRp(),
                'descripcion' => $reporte->filtros->descripcion(),
                'filtros' => $reporte->filtros->toQuery(),
            ]);
        } catch (InvalidSaldosRp $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log(SaldosRp::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'No se pudo leer el reporte, inténtelo de nuevo.']);
        }
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission();
        try {
            $reporte = $this->query()->reporte(FiltrosSaldosRp::desde($_GET));
        } catch (InvalidSaldosRp $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
        $spreadsheet = (new SaldosRpSpreadsheet(Issuer::current(Database::mysqli()), $reporte, $this->now('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function query(): SaldosRpQuery
    {
        return new SaldosRpQuery(Database::connection());
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('r', self::OPTION)) {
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
