<?php

declare(strict_types=1);

namespace App\Http\Controllers\Presupuesto\Procesos\PresupuestoInicial;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Presupuesto\DiferenciaFuentes\ReporteDiferenciaFuentes;
use Modules\Presupuesto\DiferenciaFuentes\ReporteDiferenciaFuentesPdf;
use Modules\Presupuesto\DiferenciaFuentes\ReporteDiferenciaFuentesSpreadsheet;
use Modules\Presupuesto\PresupuestoInicial\ResumenPresupuestoInicialQuery;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Presupuesto > Captura de presupuesto inicial > Diferencia entre fuentes de
 * financiamiento (el paso Revisar), con su PDF y su Excel. Reemplaza
 * cpp-diferenciaFuentes.php, que ahora redirige aquí (ver
 * docs/es/presupuesto/diferencia-fuentes.md). Usa los permisos de la captura de
 * presupuesto inicial.
 */
final class DiferenciaFuentesController extends Controller
{
    use ConRedPresupuestal;

    private const string OPTION = 'ccp-capturapresupuestoinicial';

    private const string BASE_URL = '/presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:ccp-capturapresupuestoinicial');
        if (! isset($_SESSION['login'])) {
            header('location: '.URL);
            die();
        }
    }

    /**
     * GET buscar: los ingresos y los gastos de cada fuente. Los datos vienen
     * de PresupuestoInicialController::getResumen(). La legacy no pedía
     * permiso; ahora pide `r` de la captura de presupuesto inicial.
     */
    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'ventana' => ['mostrar' => true, 'url' => URL.'/ccp-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'buscar'],
            'excel' => ['mostrar' => true, 'funcion' => "exportar('excel')"],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'atras' => ['mostrar' => true, 'url' => URL.PresupuestoInicialController::URL_MENU],
        ];
        $data['titulo_pagina'] = ReporteDiferenciaFuentes::TITULO;
        $data['nombre_tipo_pagina'] = 'Procesos';
        $data['tipo_pagina'] = 3;
        $data['modulo'] = 'presu';
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_diferencia_fuentes.js';
        $this->view->getView($this, 'Presupuesto/Procesos/PresupuestoInicial/DiferenciaFuentes/buscar', $data, true);
    }

    /**
     * GET pdf?vigencia=: el PDF de Diferencia entre fuentes.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');
        $reporte = $this->reporte();

        date_default_timezone_set('America/Bogota');
        (new ReporteDiferenciaFuentesPdf(
            Issuer::current(Database::mysqli()),
            $reporte,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now('d/m/Y H:i'),
        ))->build()->render()->Output($reporte->nombreArchivo('pdf'), 'I');
        die();
    }

    /**
     * GET excel?vigencia=: lo mismo que el PDF.
     */
    public function excel(): void
    {
        $this->requirePermission('r');
        $reporte = $this->reporte();
        $spreadsheet = (new ReporteDiferenciaFuentesSpreadsheet(
            Issuer::current(Database::mysqli()),
            $reporte,
            $this->now('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.$reporte->nombreArchivo('xlsx').'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * El reporte de la vigencia de `?vigencia=`, que debe ser una sin bloquear
     * (las que la pantalla ofrece).
     */
    private function reporte(): ReporteDiferenciaFuentes
    {
        $query = new ResumenPresupuestoInicialQuery(Database::connection(), $this->secciones());
        $vigencia = trim((string) (is_scalar($_GET['vigencia'] ?? null) ? $_GET['vigencia'] : ''));
        if (! in_array($vigencia, $query->vigencias(), true)) {
            http_response_code(422);
            die('Seleccione una vigencia sin bloquear.');
        }

        return ReporteDiferenciaFuentes::fromResumen($vigencia, $query->resumen($vigencia));
    }

    private function now(string $format): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format($format);
    }

    private function requirePermission(string $permission): void
    {
        if (checkPermiso($permission, self::OPTION)) {
            return;
        }
        header('location: '.URL);
        die();
    }
}
