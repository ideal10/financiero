<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Otros;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpPdf;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpQuery;
use Modules\Presupuesto\ConsolidadoCdp\ConsolidadoCdpSpreadsheet;
use Modules\Presupuesto\ConsolidadoCdp\FilaConsolidadoCdp;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\InvalidConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Reporte disponibilidades: los CDP de un rango de
 * fechas por rubro, con lo comprometido, obligado y pagado, en pantalla, PDF y
 * Excel, y los expedidos por mes en gráficas. La lógica está en Modules\Presupuesto\ConsolidadoCdp (ver
 * docs/es/presupuesto/consolidado-cdp.md).
 */
final class ConsolidadoCdpController extends Controller
{
    private const string OPTION = 'presupuesto/reportes/otros/consolidado-cdp';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/reportes/otros/consolidado-cdp');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET: la pantalla.
     */
    public function reporte(): void
    {
        $this->requirePermission();
        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.'/'.self::OPTION],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
        ];
        $data['titulo_pagina'] = ConsolidadoCdp::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Otros/consolidado_cdp.js';
        $this->view->getView($this, 'Presupuesto/Reportes/Otros/consolidado-cdp', $data, true);
    }

    /**
     * POST: las listas de los filtros y las fechas por defecto, del 1 de
     * enero a hoy.
     */
    public function getOpciones(): void
    {
        $this->requirePermission(json: true);
        try {
            $hoy = $this->now('Y-m-d');
            $this->respond([
                'status' => true,
                ...$this->query()->opciones(),
                'fecha_inicial' => substr($hoy, 0, 4).'-01-01',
                'fecha_final' => $hoy,
            ]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudieron leer las listas de los filtros, inténtelo de nuevo.');
        }
    }

    /**
     * POST los filtros (FiltrosConsolidadoRp::desde()): las filas, los
     * totales y los CDP expedidos por mes.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $consolidado = $this->query()->consolidado(FiltrosConsolidadoRp::desde($_POST));
            $this->respond([
                'status' => true,
                'filas' => array_map(fn (FilaConsolidadoCdp $fila): array => $fila->toArray(), $consolidado->filas),
                'totales' => $consolidado->totales(),
                'meses' => $consolidado->meses(),
                'nota_sin_rp' => $consolidado->notaSinRp(',', '.'),
                'pagos_sin_rp' => array_map(fn (PagoSinRp $pago): array => $pago->toArray(), $consolidado->pagosSinRp),
                'rango' => $consolidado->filtros->rango(),
                'filtros' => $consolidado->filtros->toQuery(),
            ]);
        } catch (InvalidConsolidadoRp $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            $this->fallo($error, 'No se pudo leer el reporte, inténtelo de nuevo.');
        }
    }

    /**
     * GET pdf con los filtros en la URL.
     */
    public function pdf(): void
    {
        $this->requirePermission();
        $consolidado = $this->consolidadoPedido();
        date_default_timezone_set('America/Bogota');
        (new ConsolidadoCdpPdf(
            Issuer::current(Database::mysqli()),
            $consolidado,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($consolidado->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel con los filtros en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission();
        $consolidado = $this->consolidadoPedido();
        $spreadsheet = (new ConsolidadoCdpSpreadsheet(Issuer::current(Database::mysqli()), $consolidado, $this->now('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$consolidado->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function consolidadoPedido(): ConsolidadoCdp
    {
        try {
            return $this->query()->consolidado(FiltrosConsolidadoRp::desde($_GET));
        } catch (InvalidConsolidadoRp $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
    }

    private function query(): ConsolidadoCdpQuery
    {
        return new ConsolidadoCdpQuery(Database::connection());
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function fallo(Throwable $error, string $mensaje): never
    {
        error_log(ConsolidadoCdp::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
        $this->respond(['status' => false, 'msg' => $mensaje]);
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
