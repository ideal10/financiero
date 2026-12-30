<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use App\Stylebook\Amounts;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ComprobanteReportRequest;

class LiquidacionesSinRecaudoController extends Controller
{
    use EstadoComprobantesScreen;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function liquidacionSinRecaudo(): void
    {
        $this->screen('Ver Liquidaciones sin Recaudo', 'liquidaciones-sin-recaudo/reporte', 'comparacion', 'liquidaciones_sin_recaudo.js');
    }

    /**
     * The first dates of the filters: January 1 of this year and today, in Bogota.
     */
    public function getDatos(): void
    {
        [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange([], $this->today());
        $this->respond(['status' => true, 'fecha' => $dateFrom, 'fecha2' => $dateTo]);
    }

    /**
     * POST fecha and fecha2 (Y-m-d) and tipo (1 to 5, see the model).
     */
    public function getReporte(): void
    {
        try {
            $filters = $this->filters();
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $rows = array_map(static fn (array $row): array => Amounts::rounded($row, ['valor']), $this->model->selectReporte($filters));
        $this->respond(['status' => true, 'data' => $rows]);
    }

    /**
     * POST the filters of the last Generar: the Excel of the whole report.
     */
    public function excelExportar(): void
    {
        try {
            $filters = $this->filters();
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }

        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/liquidaciones-sin-recaudo-excel', [
            'titulo_pagina' => 'Reporte liquidaciones sin recaudo',
            'modulo' => 'CONTABILIDAD',
            'nombre_archivo' => 'reporte_liquidaciones_sin_recaudo',
            'data' => json_encode([...$filters, 'info_reporte' => $this->model->selectReporte($filters)]),
        ], true);
    }

    /**
     * The filters as the model and the Excel read them.
     *
     * @return array<string, string>
     *
     * @throws InvalidArgumentException when a filter is not valid
     */
    private function filters(): array
    {
        [$dateFrom, $dateTo] = ComprobanteReportRequest::dateRange($_POST, $this->today());
        $type = (string) ($_POST['tipo'] ?? '');
        if (! in_array($type, ['1', '2', '3', '4', '5'], true)) {
            throw new InvalidArgumentException('Escoja el tipo de liquidación.');
        }

        return ['fecha_inicial' => $dateFrom, 'fecha_final' => $dateTo, 'tipo_reporte' => $type];
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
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
