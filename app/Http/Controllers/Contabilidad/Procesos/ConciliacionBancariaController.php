<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use mysqli;
use mysqli_sql_exception;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCerrada;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCalculator;
use Modules\Contabilidad\ConciliacionBancaria\CierreConciliacion;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionCriteria;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionEntry;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionExport;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionPdf;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionRecorder;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionRepository;
use Modules\Contabilidad\ConciliacionBancaria\ConciliacionSpreadsheet;
use App\Audit\AuditContext;
use App\Audit\AuditLog;
use App\Database;
use App\Pdf\Issuer;
use App\Storage;
use App\Storage\Branding;
use App\Storage\StorageException;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Procesos > Conciliación bancaria. Replaces
 * cont-conciliacionNuevo.php, which now forwards here, and the
 * contabilidad_vue/procesos controllers it called; the logic lives in
 * Modules\Contabilidad\ConciliacionBancaria, which reproduces the legacy screen
 * (see docs/es/conciliacion-bancaria.md). This controller only reads the
 * request and answers.
 */
class ConciliacionBancariaController extends Controller
{
    /** The menu option whose permissions the legacy screen checked. */
    private const string OPTION = 'contabilidad/reportes/informe-conciliacion';

    private const string URL_PATH = '/contabilidad/procesos/conciliacion-bancaria';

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

    public function conciliar(): void
    {
        $this->requirePermission();

        $data['botones'] = [
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'ventana' => ['mostrar' => true, 'url' => URL.'/cont-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::URL_PATH],
            'pdf' => ['mostrar' => true, 'funcion' => "exportar('pdf')"],
            'excel' => ['mostrar' => true, 'nombre' => 'Exportar Excel No Conciliados', 'funcion' => "exportar('excel')"],
            'otros_botones' => [
                ['titulo' => 'Exportar Excel Todos', 'evento' => '@click', 'funcion' => "exportar('excel', true)", 'icono' => ''],
                ['titulo' => 'Auxiliar contable', 'evento' => '@click', 'funcion' => 'auxiliar()', 'icono' => ''],
            ],
        ];
        $data['titulo_pagina'] = 'Conciliación bancaria NICSP';
        $data['nombre_tipo_pagina'] = 'Proceso';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Contabilidad/Procesos/conciliacion_bancaria.js';
        $this->view->getView($this, 'Contabilidad/Procesos/ConciliacionBancaria/conciliar', $data, true);
    }

    /**
     * The bank accounts of the account picker.
     */
    public function getCuentas(): void
    {
        $this->requirePermission(json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->bankAccounts()]);
    }

    /**
     * POST cuenta, fecha_inicial and fecha_final (Y-m-d): the Conciliar
     * button.
     */
    public function getConciliacion(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = ConciliacionCriteria::fromInput($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $connection = Database::mysqli();
        $closure = (new CierreConciliacion($connection))->closureCovering($criteria->account, $criteria->dateFrom, $criteria->dateTo);

        $this->respond(['status' => true, 'data' => [
            ...(new ConciliacionCalculator($connection))->calculate($criteria)->toArray(),
            'closure' => $closure?->toArray(),
        ]]);
    }

    /**
     * POST cuenta, fecha_inicial and fecha_final (Y-m-d): the Cerrar
     * conciliación button. It closes the reconciliation as it is saved,
     * which must have no difference, and logs it.
     */
    public function cerrar(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = ConciliacionCriteria::fromInput($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        try {
            $closure = (new CierreConciliacion(Database::mysqli()))->close(
                $criteria,
                $this->now()->format('Y-m-d H:i:s'),
                ($option['modulo'] ?? '') !== '' ? $this->auditContext($option) : null,
                ucfirst(strtolower((string) ($option['nombre'] ?? ''))),
                (string) ($_SESSION['cedulausu'] ?? ''),
                (string) ($_SESSION['usuario'] ?? ''),
                (string) getRealIP(),
            );
        } catch (ConciliacionCerrada $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (mysqli_sql_exception) {
            $this->respond(['status' => false, 'msg' => 'Error al cerrar la conciliación']);
        }

        $this->respond(['status' => true, 'msg' => 'Conciliación cerrada', 'data' => $closure->toArray()]);
    }

    /**
     * POST cuenta, fecha_inicial and fecha_final (Y-m-d, the closure's own
     * dates) and motivo: the Reabrir conciliación button.
     */
    public function reabrir(): void
    {
        $this->requirePermission(json: true);

        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        try {
            (new CierreConciliacion(Database::mysqli()))->reopen(
                $this->input('cuenta'),
                $this->input('fecha_inicial'),
                $this->input('fecha_final'),
                $this->input('motivo'),
                $this->now()->format('Y-m-d H:i:s'),
                ($option['modulo'] ?? '') !== '' ? $this->auditContext($option) : null,
                ucfirst(strtolower((string) ($option['nombre'] ?? ''))),
                (string) ($_SESSION['cedulausu'] ?? ''),
                (string) ($_SESSION['usuario'] ?? ''),
                (string) getRealIP(),
            );
        } catch (ConciliacionCerrada $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (mysqli_sql_exception) {
            $this->respond(['status' => false, 'msg' => 'Error al reabrir la conciliación']);
        }

        $this->respond(['status' => true, 'msg' => 'Conciliación reabierta']);
    }

    /**
     * POST cuenta, fecha_inicial, fecha_final, extracto_banco,
     * extracto_calculado, diferencia and filas (JSON, the screen's rows).
     */
    public function guardar(): void
    {
        $this->requirePermission(json: true);

        try {
            $criteria = ConciliacionCriteria::fromInput($_POST);
        } catch (InvalidArgumentException $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
        $rows = json_decode($this->input('filas'), true);
        if (! is_array($rows)) {
            $this->respond(['status' => false, 'msg' => 'Los datos no son válidos.']);
        }

        $connection = Database::mysqli();
        [$savedFrom, $savedTo] = $criteria->savedPeriod();
        $this->refuseWhenClosed($connection, $criteria->account, $savedFrom, $savedTo);

        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        try {
            $headerId = (new ConciliacionRecorder(Database::connection(), new AuditLog($connection)))->record(
                $criteria,
                (float) $this->input('extracto_banco'),
                (float) $this->input('extracto_calculado'),
                (float) $this->input('diferencia'),
                array_map(ConciliacionEntry::fromInput(...), array_values(array_filter($rows, 'is_array'))),
                $this->now()->format('Y-m-d'),
                ($option['modulo'] ?? '') !== '' ? $this->auditContext($option) : null,
                ucfirst(strtolower((string) ($option['nombre'] ?? ''))),
                (string) ($_SESSION['cedulausu'] ?? ''),
                (string) ($_SESSION['usuario'] ?? ''),
                (string) getRealIP(),
            );
        } catch (mysqli_sql_exception|QueryException) {
            $this->respond(['status' => false, 'msg' => 'Error al guardar los datos']);
        }

        $this->respond($headerId > 0 ? ['status' => true, 'msg' => 'Datos guardados'] : ['status' => false, 'msg' => 'Error en la cabecera']);
    }

    /**
     * POST cuenta, tipo_nota ('D' a voucher's, 'G' the general ones),
     * tipo_comprobante and numero_comprobante.
     */
    public function getNotas(): void
    {
        $this->requirePermission(json: true);

        $this->respond([
            'status' => true,
            'data' => $this->repository()->notes($this->input('cuenta'), $this->input('tipo_nota'), $this->input('tipo_comprobante'), $this->input('numero_comprobante')),
        ]);
    }

    /**
     * POST cuenta, tipo_nota, tipo_comprobante, numero_comprobante,
     * nombre_comprobante, fecha (the voucher's d/m/Y for 'D', the start date
     * for 'G'), movimiento ('debito' or 'credito'), nota, valor and
     * fecha_nota (Y-m-d).
     */
    public function guardarNota(): void
    {
        $this->requirePermission(json: true);

        $noteType = $this->input('tipo_nota');
        $date = $this->input('fecha');
        if ($noteType === 'D') {
            preg_match('/(\d{2})\/(\d{2})\/(\d{4})/', $date, $parts);
            $date = ($parts[3] ?? '').'-'.($parts[2] ?? '').'-'.($parts[1] ?? '');
        }

        $id = $this->repository()->addNote(
            $this->input('cuenta'),
            $noteType,
            $this->input('tipo_comprobante'),
            $this->input('numero_comprobante'),
            $this->input('nombre_comprobante'),
            $date,
            $this->input('nota'),
            $this->input('movimiento'),
            (float) $this->input('valor'),
            $this->input('fecha_nota'),
        );

        $this->respond($id > 0 ? ['status' => true, 'msg' => 'Nota guardada'] : ['status' => false, 'msg' => 'Error al guardar Nota']);
    }

    /**
     * POST id. As on the legacy screen, it answers "Nota guardada".
     */
    public function eliminarNota(): void
    {
        $this->requirePermission(json: true);

        $this->repository()->deleteNote((int) $this->input('id'));
        $this->respond(['status' => true, 'msg' => 'Nota guardada']);
    }

    /**
     * POST cuenta, fecha_inicial and fecha_final: the link to the latest
     * statement uploaded for exactly the period and the list of them.
     */
    public function getExtractos(): void
    {
        $this->requirePermission(json: true);

        $repository = $this->repository();
        [$account, $dateFrom, $dateTo] = [$this->input('cuenta'), $this->input('fecha_inicial'), $this->input('fecha_final')];
        $latest = $repository->latestStatementFile($account, $dateFrom, $dateTo);

        $this->respond([
            'status' => true,
            'archivo' => $latest,
            'ruta' => $latest !== '' ? $this->statementUrl($latest) : '',
            'data' => array_map(fn (array $statement): array => [
                ...$statement,
                'url' => $statement['file'] !== '' ? $this->statementUrl($statement['file']) : '',
            ], $repository->statements($account, $dateFrom, $dateTo)),
        ]);
    }

    /**
     * POST cuenta, fecha_inicial, fecha_final, saldo, saldo_calculado,
     * diferencia and the file pdf_extracto.
     */
    public function guardarExtracto(): void
    {
        $this->requirePermission(json: true);

        if (! isset($_FILES['pdf_extracto'])) {
            $this->respond(['status' => false, 'msg' => 'No se guardo el extracto']);
        }
        $this->refuseWhenClosed(Database::mysqli(), $this->input('cuenta'), $this->input('fecha_inicial'), $this->input('fecha_final'));

        $domainCode = $_SESSION['codigo_dominio'] ?? null;
        try {
            $file = basename(Storage::uploads()->storeUpload($_FILES['pdf_extracto'], $domainCode ? "/informacion/extractos/{$domainCode}/" : '/informacion/extractos/', overwrite: true));
        } catch (StorageException) {
            $file = '';
        }

        $this->repository()->recordStatement(
            $this->input('cuenta'),
            $this->input('fecha_inicial'),
            $this->input('fecha_final'),
            $file,
            (float) $this->input('saldo'),
            (float) $this->input('saldo_calculado'),
            (float) $this->input('diferencia'),
            (string) ($_SESSION['cedulausu'] ?? ''),
            $this->now()->format('Y-m-d'),
        );

        $this->respond(['status' => true, 'msg' => 'Extracto guardado']);
    }

    /**
     * POST id. As on the legacy screen, it answers that it was deleted.
     */
    public function eliminarExtracto(): void
    {
        $this->requirePermission(json: true);

        $repository = $this->repository();
        $id = (int) $this->input('id');
        $statement = $repository->statementPeriod($id);
        if ($statement !== null) {
            $this->refuseWhenClosed(Database::mysqli(), $statement['account'], $statement['date_from'], $statement['date_to']);
        }

        $repository->deleteStatement($id);
        $this->respond(['status' => true, 'msg' => 'Extracto Eliminado']);
    }

    /**
     * POST the screen's state (see ConciliacionExport::fromInput()).
     */
    public function pdf(): void
    {
        $this->requirePermission();

        $connection = Database::mysqli();
        $export = ConciliacionExport::fromInput($_POST);
        $repository = new ConciliacionRepository(Database::connection());

        date_default_timezone_set('America/Bogota');
        $pdf = new ConciliacionPdf(
            Issuer::current($connection),
            $export,
            $repository->allNotes($export->account),
            $repository->signatories(),
            date('d/m/Y'),
            $repository->userName((string) ($_SESSION['cedulausu'] ?? '')),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
        $pdf->render()->Output('conciliacion_bancaria.pdf', 'I');
        die();
    }

    /**
     * POST the screen's state (see ConciliacionExport::fromInput()). As
     * on the legacy screen, without rows it answers nothing.
     */
    public function excel(): void
    {
        $this->requirePermission();

        $export = ConciliacionExport::fromInput($_POST);
        if ($export->entries === []) {
            die();
        }

        $spreadsheet = (new ConciliacionSpreadsheet(
            Issuer::current(Database::mysqli()),
            $export,
            $this->now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ConciliacionSpreadsheet::FILE_NAME.'"');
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
     * Answers the refusal when a closed reconciliation covers any day of the
     * period.
     */
    private function refuseWhenClosed(mysqli $connection, string $account, string $dateFrom, string $dateTo): void
    {
        try {
            (new CierreConciliacion($connection))->assertOpen($account, $dateFrom, $dateTo);
        } catch (ConciliacionCerrada $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }
    }

    private function repository(): ConciliacionRepository
    {
        return new ConciliacionRepository(Database::connection());
    }

    private function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
    }

    /**
     * Who is acting, from where and when, for the audit log.
     *
     * @param  array<string, mixed>  $option  the menu option's permissions
     */
    private function auditContext(array $option): AuditContext
    {
        return new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $this->now()->format('Y-m-d H:i:s'),
        );
    }

    private function input(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function requirePermission(bool $json = false): void
    {
        if (checkPermiso('u', self::OPTION)) {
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
