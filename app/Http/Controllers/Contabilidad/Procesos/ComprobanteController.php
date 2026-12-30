<?php

namespace App\Http\Controllers\Contabilidad\Procesos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use mysqli;
use Throwable;
use Modules\Contabilidad\ConciliacionBancaria\CierreConciliacion;
use Modules\Contabilidad\CentroCostoRepository;
use App\Audit\AuditContext;
use Modules\Contabilidad\Comprobante\ComprobanteChanges;
use Modules\Contabilidad\Comprobante\ComprobanteExport;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteNames;
use Modules\Contabilidad\Comprobante\ComprobantePdf;
use Modules\Contabilidad\Comprobante\ComprobantePickerSearch;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteRepository;
use Modules\Contabilidad\Comprobante\ComprobanteScreenRequest;
use Modules\Contabilidad\Comprobante\ComprobanteScreenResponse;
use Modules\Contabilidad\Comprobante\ComprobanteSpreadsheet;
use Modules\Contabilidad\Comprobante\PlantillaComprobante;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use App\Stylebook\Toolbar;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Contabilidad > Procesos > Comprobantes: the Crear and Buscar screens of
 * the accounting voucher. Every action needs the menu option's permission:
 * read to see, search and export; write to create; update to save changes;
 * delete to annul.
 */
class ComprobanteController extends Controller
{
    /** The menu option the screens hang from, which carries their permissions. */
    private const string OPTION = 'contabilidad/procesos/comprobantes/buscar';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:contabilidad/procesos/comprobantes/buscar');
        if (empty($_SESSION)) {
            header("location: ".URL);
            die();
        }
    }

    /* --------------------------
                VISTAS
    --------------------------- */
    /**
     * A new voucher; once saved, the script opens it in Buscar.
     */
    public function crear(): void
    {
        $this->requirePermission('w');
        $toolbar = $this->toolbar()
            ->action('save')
            ->link('search', 'buscar')
            ->windows(URL.'/cont-principal');

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => 'Crear Comprobante Contable',
            'js' => 'Contabilidad/Procesos/Comprobante/crear.js',
            'acciones' => $toolbar->toArray(),
        ], true);
    }

    /**
     * The voucher of a category, type and number, the last of the type
     * without a number; without a type, nothing is open yet. The script
     * leaves in the toolbar only what the open voucher can do.
     */
    public function buscar(string $categoria = '', string $tipoComprobante = '', string $idComprobante = ''): void
    {
        $this->requirePermission('r');
        $toolbar = $this->toolbar()
            ->link('new', 'crear', (bool) checkPermiso('w', self::OPTION))
            ->action('save', (bool) checkPermiso('u', self::OPTION))
            ->action('void', (bool) checkPermiso('d', self::OPTION))
            ->windows(URL.'/cont-principal')
            ->menu('export', ['pdf', 'excel']);

        $this->view->getView($this, 'Templates/stylebook', [
            'titulo_pagina' => 'Buscar Comprobantes Contables',
            'js' => 'Contabilidad/Procesos/Comprobante/buscar.js',
            'acciones' => $toolbar->toArray(),
            'pantalla' => ['categoria' => $categoria, 'tipo' => $tipoComprobante, 'numero' => $idComprobante],
        ], true);
    }

    /**
     * The Excel template the Crear screen loads lines from.
     */
    public function excelFormato()
    {
        $this->requirePermission('w');
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.PlantillaComprobante::FILE_NAME.'.xlsx"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter(PlantillaComprobante::build(), 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The Excel of the stored voucher: POST tipo_comprobante and consecutivo.
     */
    public function excelBuscar()
    {
        $this->requirePermission('r');
        $connection = Database::mysqli();
        $export = $this->storedVoucher($connection);

        date_default_timezone_set('America/Bogota');
        $spreadsheet = (new ComprobanteSpreadsheet(Issuer::current($connection), $export, date('d/m/Y H:i'), Branding::logoPath()))->build();
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$export->fileName().'.xlsx"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * The PDF of the stored voucher: POST tipo_comprobante and consecutivo.
     */
    public function pdfBuscar()
    {
        $this->requirePermission('r');
        $connection = Database::mysqli();
        $export = $this->storedVoucher($connection);

        $pdf = new ComprobantePdf(
            Issuer::current($connection),
            $export,
            (new ComprobanteNames(Database::connection()))->user((string) ($_SESSION['cedulausu'] ?? '')),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        );
        $pdf->render()->Output($export->fileName().'.pdf', 'I');
        die();
    }

    /* --------------------------
                METODOS
    --------------------------- */
    /**
     * The voucher types made by hand and the active cost centers the Crear
     * form opens with.
     */
    public function getInitialData()
    {
        $this->requirePermission('w', json: true);
        $connection = Database::mysqli();
        $this->respond(ComprobanteScreenResponse::createOptions(
            (new ComprobanteRepository(Database::connection(), new ComprobanteReader($connection)))->creatableTypes(),
            (new CentroCostoRepository(Database::connection()))->active(),
        ));
    }

    /**
     * The number the next voucher of a type would get: POST
     * tipo_comprobante. Saving takes it again.
     */
    public function getConsecutivo()
    {
        $this->requirePermission('w', json: true);
        $this->respond(['consecutivo' => (new ComprobanteRepository(Database::connection(), new ComprobanteReader(Database::mysqli())))->nextNumber((string) ($_POST['tipo_comprobante'] ?? ''))]);
    }

    /**
     * The account picker: POST search, limite_pagina and pagina_actual.
     */
    public function cuentasContables()
    {
        $this->requirePermission('r', json: true);
        $page = ComprobanteScreenRequest::pickerPage($_POST);
        $search = (new ComprobantePickerSearch(Database::connection()))->accounts((string) ($_POST['search'] ?? ''), $page['per_page'], $page['page']);
        $this->respond(ComprobanteScreenResponse::accounts($search));
    }

    /**
     * The name of a typed account: POST cuenta.
     */
    public function nombreCuentaContable()
    {
        $this->requirePermission('r', json: true);
        $account = replaceChar(strClean($_POST['cuenta'] ?? ''));
        $this->respond(ComprobanteScreenResponse::accountName((new ComprobanteNames(Database::connection()))->account($account)));
    }

    /**
     * The third party picker: POST search, limite_pagina and pagina_actual.
     */
    public function terceros()
    {
        $this->requirePermission('r', json: true);
        $page = ComprobanteScreenRequest::pickerPage($_POST);
        $search = (new ComprobantePickerSearch(Database::connection()))->thirdParties((string) ($_POST['search'] ?? ''), $page['per_page'], $page['page']);
        $this->respond(ComprobanteScreenResponse::thirdParties($search));
    }

    /**
     * The name of a typed third party: POST documento.
     */
    public function nombreTercero()
    {
        $this->requirePermission('r', json: true);
        $document = replaceChar(strClean($_POST['documento'] ?? ''));
        $this->respond(ComprobanteScreenResponse::thirdPartyName((new ComprobanteNames(Database::connection()))->thirdParty($document)));
    }

    /**
     * The lines of a filled template: POST file. Every account must be
     * auxiliary and every third party and cost center must exist.
     */
    public function cargueFormato()
    {
        $this->requirePermission('w', json: true);
        try {
            $sheet = IOFactory::load((string) ($_FILES['file']['tmp_name'] ?? ''))->getSheet(0);
        } catch (Throwable $e) {
            $this->respond(['status' => false, 'msg' => 'El archivo no se pudo leer; por favor, utiliza nuestra plantilla.']);
        }

        $this->respond(ComprobanteScreenResponse::templateLines(PlantillaComprobante::read(
            $sheet,
            new ComprobanteNames(Database::connection()),
            fn (string $text): string => replaceChar(strClean($text)),
        )));
    }

    /**
     * Creates the voucher with the next number of its type: POST
     * tipo_comprobante, fecha, concepto and items (JSON). The type must be
     * one made by hand, the voucher balanced, and the user allowed to
     * change documents of its date (see ComprobanteChanges). Nothing is saved
     * when a write fails.
     */
    public function save()
    {
        $this->requirePermission('w', json: true);
        $connection = Database::mysqli();
        $type = (string) ($_POST['tipo_comprobante'] ?? '');
        try {
            $result = (new ComprobanteChanges($connection, Database::connection()))->create(
                (string) $_SESSION['cedulausu'],
                $type,
                (string) ($_POST['fecha'] ?? ''),
                replaceChar(strClean($_POST['concepto'] ?? '')),
                ComprobanteScreenRequest::lines((string) ($_POST['items'] ?? '')),
                $this->auditContext(),
            );
        } catch (Throwable $e) {
            error_log('Comprobante contable: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error al guardar el comprobante']);
        }

        $this->respond($result instanceof CabeceraComprobante
            ? ComprobanteScreenResponse::created($result, (string) (new ComprobanteRepository(Database::connection(), new ComprobanteReader($connection)))->category($type))
            : ['status' => false, 'msg' => $result]);
    }

    /**
     * The categories and cost centers the search form opens with.
     */
    public function getInitialSearch()
    {
        $this->requirePermission('r', json: true);
        $connection = Database::mysqli();
        $this->respond(ComprobanteScreenResponse::searchOptions(
            (new ComprobanteRepository(Database::connection(), new ComprobanteReader($connection)))->categories(),
            (new CentroCostoRepository(Database::connection()))->active(),
        ));
    }

    /**
     * The voucher types of a category: POST categoria.
     */
    public function tipoComprobantes()
    {
        $this->requirePermission('r', json: true);
        $this->respond(ComprobanteScreenResponse::types((new ComprobanteRepository(Database::connection(), new ComprobanteReader(Database::mysqli())))->types((string) ($_POST['categoria'] ?? ''))));
    }

    /**
     * A voucher with its lines, the numbers of its type, its reversal and
     * the closed bank reconciliation it is in:
     * POST tipo_comprobante and consecutivo, the last voucher of the type
     * when consecutivo is empty.
     */
    public function dataComprobante()
    {
        $this->requirePermission('r', json: true);
        $connection = Database::mysqli();
        $vouchers = new ComprobanteRepository(Database::connection(), new ComprobanteReader($connection));
        $type = (string) ($_POST['tipo_comprobante'] ?? '');

        $fixedFlag = $vouchers->fixedFlag($type);
        $header = $vouchers->header($type, (string) ($_POST['consecutivo'] ?? ''));
        if ($header === null) {
            $this->respond(['status' => false]);
        }

        $this->respond(ComprobanteScreenResponse::voucher(
            $header,
            $vouchers->lines($type, $header->number, new ComprobanteNames(Database::connection())),
            $vouchers->numbers($type),
            $vouchers->reversal($type, $header->number),
            $fixedFlag,
            (new CierreConciliacion($connection))->closureOfVoucher(new ComprobanteKey((int) $header->type, (int) $header->number)),
        ));
    }

    /**
     * Replaces the voucher's lines, date and concept: POST tipo_comprobante,
     * consecutivo, fecha, concepto and items (JSON). The stored voucher must
     * be editable, active, without reversal and balanced, and the user must
     * be allowed to change documents of its stored and new dates (see
     * ComprobanteChanges). The
     * voucher is left as it was when a write fails.
     */
    public function update()
    {
        $this->requirePermission('u', json: true);
        try {
            $error = (new ComprobanteChanges(Database::mysqli(), Database::connection()))->update(
                (string) $_SESSION['cedulausu'],
                (string) ($_POST['tipo_comprobante'] ?? ''),
                (string) ($_POST['consecutivo'] ?? ''),
                (string) ($_POST['fecha'] ?? ''),
                replaceChar(strClean($_POST['concepto'] ?? '')),
                ComprobanteScreenRequest::lines((string) ($_POST['items'] ?? '')),
                $this->auditContext(),
            );
        } catch (Throwable $e) {
            error_log('Comprobante contable: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error al actualizar comprobante']);
        }

        $this->respond($error === null
            ? ['status' => true, 'msg' => 'Comprobante actualizado con exito!']
            : ['status' => false, 'msg' => $error]);
    }

    /**
     * Annuls the voucher: POST tipo_comprobante and consecutivo. The stored
     * voucher must be editable and active, and the user must be allowed to
     * change documents of its stored date (see ComprobanteChanges).
     */
    public function anular()
    {
        $this->requirePermission('d', json: true);
        try {
            $error = (new ComprobanteChanges(Database::mysqli(), Database::connection()))->annul(
                (string) $_SESSION['cedulausu'],
                (string) ($_POST['tipo_comprobante'] ?? ''),
                (string) ($_POST['consecutivo'] ?? ''),
                $this->auditContext(),
            );
        } catch (Throwable $e) {
            error_log('Comprobante contable: '.$e->getMessage());
            $this->respond(['status' => false, 'msg' => 'Error al anular comprobante']);
        }

        $this->respond($error === null
            ? ['status' => true, 'msg' => 'Comprobante anulado con exito!']
            : ['status' => false, 'msg' => $error]);
    }

    private function toolbar(): Toolbar
    {
        return new Toolbar(URL.'/contabilidad/procesos/comprobantes/');
    }

    /**
     * The voucher posted for export, as it is stored; a short message
     * instead when there is none.
     */
    private function storedVoucher(mysqli $connection): ComprobanteExport
    {
        $export = ComprobanteExport::load(
            new ComprobanteRepository(Database::connection(), new ComprobanteReader($connection)),
            new ComprobanteNames(Database::connection()),
            (string) ($_POST['tipo_comprobante'] ?? ''),
            (string) ($_POST['consecutivo'] ?? ''),
        );
        if ($export === null) {
            echo 'El comprobante no existe.';
            die();
        }

        return $export;
    }

    /**
     * Who is acting, from where and when, for the audit log; null when the
     * menu option is not in the session.
     */
    private function auditContext(): ?AuditContext
    {
        $option = $_SESSION['opciones_permisos'][self::OPTION] ?? [];
        if (($option['modulo'] ?? '') === '') {
            return null;
        }

        return new AuditContext(
            (int) $option['modulo'],
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
        );
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, self::OPTION)) {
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
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
