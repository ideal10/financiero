<?php

namespace App\Http\Controllers\Contabilidad\Reportes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaCalculator;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCalculator;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaLine;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaPdf;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaRequest;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionBancariaSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use Modules\Contabilidad\ConciliacionBancaria\ExtractoStorage;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Reportes > Informe Conciliación. Replaces
 * cont-buscaconciliacion.php, which now forwards here, and the
 * cont-conciliacionexcel.php and pdfreporteconciliacion.php exports it posted
 * to; the rows come from Modules\Contabilidad\ConciliacionBancaria, which reproduces
 * the legacy screen. This controller only reads the request and answers.
 */
class InformeConciliacionController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/reportes/informe-conciliacion';

    private const string URL_PATH = '/contabilidad/reportes/informe-conciliacion';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/reportes/informe-conciliacion');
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
            'pdf' => ['mostrar' => true, 'funcion' => 'exportar(\'pdf\')'],
            'excel' => ['mostrar' => true, 'funcion' => 'exportar(\'excel\')'],
            'atras' => ['mostrar' => true, 'url' => URL.'/contabilidad/procesos/conciliacion-bancaria'],
        ];
        $data['titulo_pagina'] = 'Informe conciliación';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Reportes/informe_conciliacion.js';
        $this->view->getView($this, 'Contabilidad/Reportes/InformeConciliacion/reporte', $data, true);
    }

    /**
     * The legacy default dates: the first and the last day of this month, in
     * Bogota.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $today = new DateTimeImmutable('today', new DateTimeZone('America/Bogota'));
        $this->respond([
            'status' => true,
            'fechai' => $today->format('Y-m-01'),
            'fechaf' => $today->format('Y-m-t'),
        ]);
    }

    /**
     * POST fechai and fechaf (Y-m-d).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = ConciliacionBancariaRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $lines = $this->calculator()->calculate($criteria);
        $this->respond(['status' => true, 'data' => array_map(fn (ConciliacionBancariaLine $line): array => [
            ...$line->toArray(),
            /* As the legacy screen showed them: "$1.234,56". */
            'statement_balance_formato' => ConciliacionBancariaLine::money($line->statementBalance),
            'calculated_balance_formato' => ConciliacionBancariaLine::money($line->calculatedBalance),
            'difference_formato' => ConciliacionBancariaLine::money($line->difference),
            'book_balance_formato' => ConciliacionBancariaLine::money($line->bookBalance),
            'statement_url' => $line->statementFile !== '' ? $this->statementUrl($line->statementFile) : '',
        ], $lines)]);
    }

    /**
     * POST fechai and fechaf (Y-m-d), the filters of the last Buscar: the
     * report is computed again and laid out on the shared listing PDF.
     */
    public function pdf(): void
    {
        $this->requirePermission();

        [$connection, $criteria, $lines] = $this->exportedReport();
        $pdf = (new ConciliacionBancariaPdf(
            Issuer::current($connection),
            $lines,
            $criteria,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            $this->now(),
        ))->build();
        $pdf->render()->Output(ConciliacionBancariaPdf::FILE_NAME, 'I');
        die();
    }

    /**
     * POST fechai and fechaf (Y-m-d), the filters of the last Buscar: the
     * report is computed again and written to the shared listing Excel.
     */
    public function excel(): void
    {
        $this->requirePermission();

        [$connection, $criteria, $lines] = $this->exportedReport();
        $spreadsheet = (new ConciliacionBancariaSpreadsheet(
            Issuer::current($connection),
            $lines,
            $criteria,
            $this->now(),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ConciliacionBancariaSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The report of the posted filters, for the exports; invalid filters
     * answer 422 with the reason.
     *
     * @return array{mysqli, ConciliacionBancariaCriteria, list<ConciliacionBancariaLine>}
     */
    private function exportedReport(): array
    {
        try {
            $criteria = ConciliacionBancariaRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
        $connection = Database::mysqli();

        return [$connection, $criteria, $this->calculator()->calculate($criteria)];
    }

    /**
     * The report's calculator, which works each reconciliation out as the
     * Conciliación bancaria screen does.
     */
    private function calculator(): ConciliacionBancariaCalculator
    {
        return new ConciliacionBancariaCalculator(Database::connection(), new ConciliacionCalculator(Database::mysqli()));
    }

    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
    }

    /**
     * The link to an uploaded bank statement, empty when it is not stored
     * (the screen then shows "Sin extracto").
     */
    private function statementUrl(string $file): string
    {
        return ExtractoStorage::current()->url($file) ?? '';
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
