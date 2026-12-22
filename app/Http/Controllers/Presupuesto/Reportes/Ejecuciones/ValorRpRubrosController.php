<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\ValorRpRubros\FilaValorRp;
use Modules\Presupuesto\ValorRpRubros\FiltrosValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\InvalidValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubros;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubrosQuery;
use Modules\Presupuesto\ValorRpRubros\ValorRpRubrosSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Presupuesto > Reportes > Valor de RP por rubros presupuestales, en pantalla
 * y Excel. La lógica está en Modules\Presupuesto\ValorRpRubros (ver
 * docs/es/presupuesto/valor-rp-rubros.md).
 */
final class ValorRpRubrosController extends Controller
{
    private const string OPTION = 'ccp-saldoscuentasejecucion';

    private const string BASE_URL = '/presupuesto/reportes/ejecuciones/valor-rp-rubros';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-saldoscuentasejecucion');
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
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar()'],
            'atras' => ['mostrar' => true, 'url' => URL.'/ccp-ejecucionpresupuestal.php'],
        ];
        $data['titulo_pagina'] = ValorRpRubros::TITULO;
        $data['nombre_tipo_pagina'] = 'Reportes';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Reportes/Ejecuciones/valor_rp_rubros.js';
        $data['fecha_final'] = $this->now('Y-m-d');
        $data['fecha_inicial'] = substr($data['fecha_final'], 0, 4).'-01-01';
        $this->view->getView($this, 'Presupuesto/Reportes/Ejecuciones/valor-rp-rubros', $data, true);
    }

    /**
     * POST las fechas (FiltrosValorRpRubros::desde()): las filas y su total.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);
        try {
            $reporte = $this->query()->reporte(FiltrosValorRpRubros::desde($_POST));
            $this->respond([
                'status' => true,
                'filas' => array_map(fn (FilaValorRp $fila): array => $fila->toArray(), $reporte->filas),
                'total' => $reporte->total(),
                'cantidad' => $reporte->cantidadRp(),
                'rango' => $reporte->filtros->rango(),
                'filtros' => $reporte->filtros->toQuery(),
            ]);
        } catch (InvalidValorRpRubros $error) {
            $this->respond(['status' => false, 'msg' => $error->getMessage(), 'errores' => $error->errors]);
        } catch (Throwable $error) {
            error_log(ValorRpRubros::TITULO.': '.$error->getMessage().' en '.$error->getFile().':'.$error->getLine());
            $this->respond(['status' => false, 'msg' => 'No se pudo leer el reporte, inténtelo de nuevo.']);
        }
    }

    /**
     * GET excel con las fechas en la URL.
     */
    public function excel(): void
    {
        $this->requirePermission();
        try {
            $reporte = $this->query()->reporte(FiltrosValorRpRubros::desde($_GET));
        } catch (InvalidValorRpRubros $error) {
            http_response_code(422);
            die(htmlspecialchars($error->getMessage().' '.implode(' ', array_merge(...array_values($error->errors))), ENT_QUOTES, 'UTF-8'));
        }
        $spreadsheet = (new ValorRpRubrosSpreadsheet(Issuer::current(Database::mysqli()), $reporte, $this->now('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function query(): ValorRpRubrosQuery
    {
        return new ValorRpRubrosQuery(Database::connection());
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
