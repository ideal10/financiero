<?php

use App\Accounting\BankReconciliation\BankReconciliationCalculator;
use App\Accounting\BankReconciliation\BankReconciliationLine;
use App\Accounting\BankReconciliation\BankReconciliationPdf;
use App\Accounting\BankReconciliation\BankReconciliationRequest;
use App\Accounting\BankReconciliation\BankReconciliationSpreadsheet;
use App\Database;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Reportes > Informe Conciliación. Replaces
 * cont-buscaconciliacion.php, which now forwards here, and the
 * cont-conciliacionexcel.php and pdfreporteconciliacion.php exports it posted
 * to; the rows come from App\Accounting\BankReconciliation, which reproduces
 * the legacy screen. This controller only reads the request and answers.
 */
class InformeConciliacion extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'cont-buscaconciliacion';

    private const string URL_PATH = '/contabilidad/reportes/informe-conciliacion';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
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
            $criteria = BankReconciliationRequest::criteria($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $lines = (new BankReconciliationCalculator(Database::mysqli()))->calculate($criteria);
        $this->respond(['status' => true, 'data' => array_map(fn (BankReconciliationLine $line): array => [
            ...$line->toArray(),
            /* As the legacy screen showed them: "$1.234,56". */
            'statement_balance_formato' => BankReconciliationLine::money($line->statementBalance),
            'calculated_balance_formato' => BankReconciliationLine::money($line->calculatedBalance),
            'difference_formato' => BankReconciliationLine::money($line->difference),
            'book_balance_formato' => BankReconciliationLine::money($line->bookBalance),
            'statement_url' => $line->statementFile !== '' ? $this->statementUrl($line->statementFile) : '',
        ], $lines)]);
    }

    /**
     * POST fechai, fechaf (the date filters, for the header) and filas (JSON,
     * the rows on the screen), as the legacy screen posted them.
     */
    public function pdf(): void
    {
        $this->requirePermission();

        date_default_timezone_set('America/Bogota');
        $pdf = new BankReconciliationPdf(
            Issuer::current(Database::mysqli()),
            $this->postedLines(),
            $this->dayMonthYear($this->input('fechai')),
            $this->dayMonthYear($this->input('fechaf')),
            date('d/m/Y'),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
        $pdf->render()->Output('reporte_conciliacion.pdf', 'I');
        die();
    }

    /**
     * POST fechai, fechaf (the date filters, for the header) and filas (JSON,
     * the rows on the screen), as the legacy screen posted them.
     */
    public function excel(): void
    {
        $this->requirePermission();

        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new BankReconciliationSpreadsheet(
            Issuer::current(Database::mysqli()),
            $this->postedLines(),
            $this->input('fechai'),
            $this->input('fechaf'),
            date('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.BankReconciliationSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * Where the legacy screen linked an uploaded bank statement: under the
     * session's domain code when there is one.
     */
    private function statementUrl(string $file): string
    {
        $domainCode = $_SESSION['codigo_dominio'] ?? null;
        $folder = $domainCode ? "informacion/extractos/{$domainCode}/" : 'informacion/extractos/'; // @storage-path

        return Storage::uploads()->url($folder.basename($file));
    }

    /**
     * @return list<BankReconciliationLine>
     */
    private function postedLines(): array
    {
        $rows = json_decode($this->input('filas'), true);

        return array_map(
            BankReconciliationLine::fromInput(...),
            is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [],
        );
    }

    /**
     * A Y-m-d date as d/m/Y, the way the legacy screen's filters held it;
     * anything else as it came.
     */
    private function dayMonthYear(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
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
