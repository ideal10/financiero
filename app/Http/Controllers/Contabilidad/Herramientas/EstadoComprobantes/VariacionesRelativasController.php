<?php

namespace App\Http\Controllers\Contabilidad\Herramientas\EstadoComprobantes;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Modules\Contabilidad\VariacionesRelativas\NotaCuentaRepository;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasCalculator;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasCriteria;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasRequest;
use Modules\Contabilidad\VariacionesRelativas\VariacionesRelativasSpreadsheet;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use Modules\Contabilidad\VigenciaUsuario;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Herramientas > Estado comprobantes > Estructura >
 * Variaciones relativas. Replaces cont-variacionesRelativas.php, which now
 * forwards here, and its notes window (notascontabilidad.php) and Excel
 * (cont-var_trimestra_relativas_excel.php); the rows come from
 * Modules\Contabilidad\VariacionesRelativas, which reproduces the legacy screen.
 * This controller only reads the request and answers.
 */
class VariacionesRelativasController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'contabilidad/herramientas/estado-comprobantes/menu';

    private const string URL_PATH = '/contabilidad/herramientas/estado-comprobantes/variaciones-relativas';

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
        $data['titulo_pagina'] = 'Variaciones relativas';
        $data['nombre_tipo_pagina'] = 'Reporte';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Herramientas/EstadoComprobantes/variaciones_relativas.js';
        $this->view->getView($this, 'Contabilidad/Herramientas/EstadoComprobantes/VariacionesRelativas/reporte', $data, true);
    }

    /**
     * The fiscal years (the user's and the two before) and the active CHIP
     * periods of the filters.
     */
    public function getDatos(): void
    {
        $this->requirePermission(json: true);

        $connection = Database::mysqli();
        $this->respond([
            'status' => true,
            'vigencias' => VariacionesRelativasRequest::fiscalYears(
                (new VigenciaUsuario($connection))->of((string) ($_SESSION['cedulausu'] ?? '')),
                new DateTimeImmutable('today', new DateTimeZone('America/Bogota')),
            ),
            'periodos' => array_map(fn (PeriodoChip $period): array => $period->toArray(), PeriodoChip::active(Database::connection())),
        ]);
    }

    /**
     * POST vigencias and periodos (see VariacionesRelativasRequest).
     */
    public function getReporte(): void
    {
        $this->requirePermission(json: true);

        $criteria = $this->criteria(json: true);
        $result = (new VariacionesRelativasCalculator(Database::connection()))->calculate($criteria);
        $this->respond(['status' => true, 'data' => [
            ...$result->toArray(),
            'fecha' => $criteria->dateFrom(),
            'fecha2' => $criteria->dateTo(),
        ]]);
    }

    /**
     * POST the filters: the Excel of the report, with what the screen shows.
     */
    public function exportar(): void
    {
        $this->requirePermission();

        $criteria = $this->criteria(json: false);
        $connection = Database::mysqli();
        $result = (new VariacionesRelativasCalculator(Database::connection()))->calculate($criteria);
        $spreadsheet = (new VariacionesRelativasSpreadsheet(
            Issuer::current($connection),
            $criteria,
            $result,
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.VariacionesRelativasSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST the filters and cuenta: the account's note.
     */
    public function getNota(): void
    {
        $this->requirePermission(json: true);

        $criteria = $this->criteria(json: true);
        $note = $this->note();
        $text = (new NotaCuentaRepository(Database::connection()))->find($criteria->fiscalYear, $criteria->period->code, $note['account']);
        $this->respond(['status' => true, 'nota' => $text ?? '']);
    }

    /**
     * POST the filters, cuenta, nota and saldo: saves the note as the legacy
     * notes window did.
     */
    public function guardarNota(): void
    {
        $this->requirePermission(json: true);

        $criteria = $this->criteria(json: true);
        $note = $this->note();
        $notes = new NotaCuentaRepository(Database::connection());
        $notes->save(
            $criteria->fiscalYear,
            $criteria->period->code,
            $note['account'],
            $note['text'],
            $note['balance'],
            (string) ($_SESSION['usuario'] ?? ''),
            new DateTimeImmutable('now', new DateTimeZone('America/Bogota')),
        );
        $this->respond(['status' => true, 'tiene_nota' => $notes->find($criteria->fiscalYear, $criteria->period->code, $note['account']) !== null]);
    }

    /**
     * POST the filters and cuenta: deletes the account's note.
     */
    public function limpiarNota(): void
    {
        $this->requirePermission(json: true);

        $criteria = $this->criteria(json: true);
        $note = $this->note();
        $notes = new NotaCuentaRepository(Database::connection());
        $notes->clear($criteria->fiscalYear, $criteria->period->code, $note['account']);
        $this->respond(['status' => true, 'tiene_nota' => $notes->find($criteria->fiscalYear, $criteria->period->code, $note['account']) !== null]);
    }

    private function criteria(bool $json): VariacionesRelativasCriteria
    {
        try {
            return VariacionesRelativasRequest::criteria($_POST, PeriodoChip::active(Database::connection()));
        } catch (InvalidArgumentException $e) {
            if ($json) {
                $this->respond(['status' => false, 'msg' => $e->getMessage()]);
            }
            http_response_code(422);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            die();
        }
    }

    /**
     * @return array{account: string, text: string, balance: float}
     */
    private function note(): array
    {
        try {
            return VariacionesRelativasRequest::note([...$_POST, 'saldo' => $_POST['saldo'] ?? '0']);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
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
