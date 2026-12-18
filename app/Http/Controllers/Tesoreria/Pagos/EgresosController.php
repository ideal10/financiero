<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Audit\AuditContext;
use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\Egreso\AuditoriaEgreso;
use Modules\Tesoreria\Egreso\Egreso;
use Modules\Tesoreria\Egreso\EgresoCatalog;
use Modules\Tesoreria\Egreso\EgresoDetail;
use Modules\Tesoreria\Egreso\EgresoDetailRepository;
use Modules\Tesoreria\Egreso\EgresoPdf;
use Modules\Tesoreria\Egreso\EgresoRecorder;
use Modules\Tesoreria\Egreso\EgresoRepository;
use Modules\Tesoreria\Egreso\EgresoSearch;
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\InvalidEgreso;
use Modules\Tesoreria\Egreso\ListadoEgresos;
use Modules\Tesoreria\Egreso\ListadoEgresosSpreadsheet;
use Modules\Tesoreria\Egreso\NuevoEgreso;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Tesorería > Pago > Egresos CCPET: crear, buscar (with annul), ver (with
 * reverse and the PDF) and editar. Replaces teso-girarcheques-ccpet.php,
 * teso-girarcheques-buscar.php, teso-buscagirarcheques-ccpet.php,
 * teso-girarchequesver-ccpet.php and their backends, which were deleted.
 * The logic lives in Modules\Tesoreria\Egreso; this controller only reads
 * the request and answers.
 */
class EgresosController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'tesoreria/pagos/egresos/crear';

    /**
     * The option's former path, which databases whose menu has not been
     * synced yet still carry the permissions under.
     */
    private const string LEGACY_OPTION = 'teso-girarcheques-ccpet';

    private const string CREATE_URL = '/tesoreria/pagos/egresos/crear';

    private const string SEARCH_URL = '/tesoreria/pagos/egresos/buscar';

    private const string VIEW_URL = '/tesoreria/pagos/egresos/ver/';

    private const string TITLE = 'Egresos';

    private const string SCRIPT = 'Tesoreria/Pagos/egresos.js';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:'.self::OPTION);
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => checkPermiso('r', $this->option()), 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
        ];
        $this->render('crear', 'Crear', 1, $data);
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
        ];
        $this->render('buscar', 'Buscar', 3, $data);
    }

    /**
     * @param  string  $numero  the disbursement's number
     */
    public function ver(string $numero): void
    {
        $this->requirePermission('r');

        $number = (int) $numero;
        $data['botones'] = [
            'nuevo' => ['mostrar' => checkPermiso('w', $this->option()), 'url' => URL.self::CREATE_URL],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
            'pdf' => ['mostrar' => true, 'funcion' => 'pdf()'],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
        ];
        $data['consecutivo'] = $number;
        $data['puede_editar'] = (bool) checkPermiso('w', $this->option());
        $this->render('ver', 'Ver', 2, $data);
    }

    /**
     * @param  string  $numero  the disbursement's number
     */
    public function editar(string $numero): void
    {
        $this->requirePermission('w');

        $number = (int) $numero;
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'update()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'ventana' => ['mostrar' => true, 'url' => URL.'/teso-principal.php'],
            'atras' => ['mostrar' => true, 'url' => URL.self::VIEW_URL.$number],
        ];
        $data['consecutivo'] = $number;
        $this->render('editar', 'Editar', 4, $data);
    }

    /**
     * The payment mediums, the cash account and today's date.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'fecha' => (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'),
            'medios' => $catalog->paymentMediums(),
            'caja' => $catalog->cashAccount(),
        ]);
    }

    /**
     * POST buscar: the orders that can be paid.
     */
    public function getOrdenes(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'ordenes' => $this->catalog()->availableOrders($this->text('buscar'))]);
    }

    /**
     * POST orden: the order to pay, with its lines and withholdings.
     */
    public function getOrden(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $number = $this->text('orden');
        $order = ctype_digit($number) ? $catalog->order($number) : null;
        if ($order === null) {
            $this->respond(['status' => false, 'msg' => EgresoRecorder::ORDER_NOT_AVAILABLE]);
        }
        if ($catalog->hasActiveDisbursement($order->number)) {
            $this->respond(['status' => false, 'msg' => EgresoRecorder::ALREADY_PAID]);
        }

        $this->respond(['status' => true, 'orden' => $order->toArray()]);
    }

    /**
     * POST tipo_pago (cheque or transferencia), orden: the bank accounts to
     * draw on; for a transfer, those tied to the order's sources when any is.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('w', json: true);

        $catalog = $this->catalog();
        $order = ctype_digit($this->text('orden')) ? $catalog->order($this->text('orden')) : null;
        $sources = $order === null ? [] : array_values(array_unique(array_map(fn ($line): string => $line->source, $order->lines)));
        $this->respond(['status' => true, 'cuentas' => $catalog->bankAccounts($this->text('tipo_pago'), $sources)]);
    }

    /**
     * POST cuenta_bancaria: the first unused cheque of the account.
     */
    public function getCheque(): void
    {
        $this->requirePermission('w', json: true);

        $this->respond(['status' => true, 'cheque' => $this->catalog()->nextCheque($this->text('cuenta_bancaria'))]);
    }

    /**
     * POST fecha, orden, tipo_pago, cuenta_bancaria, documento, medio, concepto.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $connection = Database::mysqli();
        try {
            $number = (new EgresoRecorder($connection, $this->catalog()))->create(
                NuevoEgreso::fromInput($_POST),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidEgreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se pudo almacenar el Egreso: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha almacenado el Egreso con Exito', 'consecutivo' => $number]);
    }

    /**
     * POST the filters (see EgresoSearch::fromInput()): one page of
     * disbursements, with whether the user may annul each.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $search = EgresoSearch::fromInput($_POST);
        $result = $this->repository()->search($search);
        $recorder = new EgresoRecorder(Database::mysqli(), $this->catalog());
        $canWrite = (bool) checkPermiso('w', $this->option());
        $user = $this->userDocument();

        $this->respond([
            'status' => true,
            'data' => array_map(
                fn (array $row): array => [...$row, 'can_annul' => $canWrite && $recorder->canChange($row['status'], $row['date'], $user)],
                $result['rows'],
            ),
            'total' => $result['total'],
            'paginas' => $search->perPage === null ? 1 : max(1, (int) ceil($result['total'] / $search->perPage)),
        ]);
    }

    /**
     * POST egreso: annuls an active disbursement and its voucher.
     */
    public function anular(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['egreso' => 'required|integer|min:1']);

        $connection = Database::mysqli();
        try {
            (new EgresoRecorder($connection, $this->catalog()))->annul(
                (int) $input['egreso'],
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidEgreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se anuló el egreso: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se anuló correctamente']);
    }

    /**
     * POST egreso, fecha, descripcion: reverses an active disbursement.
     */
    public function reversar(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['egreso' => 'required|integer|min:1']);

        $connection = Database::mysqli();
        try {
            (new EgresoRecorder($connection, $this->catalog()))->reverse(
                (int) $input['egreso'],
                $this->text('fecha'),
                $this->text('descripcion'),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidEgreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se pudo reversar el Egreso: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha reversado el Egreso con Exito']);
    }

    /**
     * POST egreso, fecha, concepto: edits an active disbursement.
     */
    public function actualizar(): void
    {
        $this->requirePermission('w', json: true);
        $input = $this->validate($_POST, ['egreso' => 'required|integer|min:1']);

        $connection = Database::mysqli();
        try {
            (new EgresoRecorder($connection, $this->catalog()))->update(
                (int) $input['egreso'],
                $this->text('fecha'),
                $this->text('concepto'),
                WriteGuard::forUser(new PeriodoCerrado($connection), $this->userDocument()),
                $this->audit(),
            );
        } catch (InvalidEgreso $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        } catch (InvalidComprobanteWrite $e) {
            $this->respond(['status' => false, 'msg' => 'No se actualizó el egreso: '.$e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se actualizó el egreso', 'consecutivo' => (int) $input['egreso']]);
    }

    /**
     * POST egreso: the disbursement as Ver shows it, its neighbors and
     * whether the user may change it.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['egreso' => 'required|integer|min:0']);

        $number = (int) $input['egreso'];
        $repository = $this->repository();
        $egreso = $repository->find($number);
        if ($egreso === null) {
            $this->respond(['status' => false, 'msg' => "El egreso {$number} no existe.", 'vecinos' => $repository->neighbors($number)]);
        }
        $canChange = checkPermiso('w', $this->option())
            && (new EgresoRecorder(Database::mysqli(), $this->catalog()))->canChange($egreso->status, $egreso->date, $this->userDocument());

        $this->respond([
            'status' => true,
            'egreso' => $egreso->toArray(),
            'vecinos' => $repository->neighbors($number),
            'puede_cambiar' => $canChange,
            'hoy' => (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'),
        ]);
    }

    /**
     * POST egreso: the disbursement's PDF (EgresoPdf, as egresoPdf.php
     * printed it), read from the database instead of the screen's fields.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        $number = (int) ($_POST['egreso'] ?? 0);
        $egreso = $this->repository()->find($number);
        if ($egreso === null) {
            http_response_code(404);
            die();
        }

        date_default_timezone_set('America/Bogota');
        (new EgresoPdf(
            Issuer::current(Database::mysqli()),
            $this->printable($egreso),
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'assets/img/reversado.png',
        ))->render()->Output('egreso_'.$number.'.pdf', 'I');
        die();
    }

    /**
     * POST the filters of the last search: every disbursement found, as an Excel file.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = EgresoSearch::fromInput($_POST)->all();
        $rows = array_map(fn (array $row): array => [
            'id_egreso' => $row['number'],
            'id_orden' => $row['order'],
            'nombre' => $row['name'],
            'fecha' => $row['date'],
            'valortotal' => $row['value'],
            'concepto' => $row['concept'],
            'pago' => $row['payment'],
            'estado' => $row['status'],
        ], $this->repository()->search($search)['rows']);
        $spreadsheet = (new ListadoEgresosSpreadsheet(
            Issuer::current(Database::mysqli()),
            ListadoEgresos::fromScreen($rows),
            (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.ListadoEgresosSpreadsheet::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    private function printable(EgresoDetail $egreso): Egreso
    {
        $data = new EgresoRepository(Database::connection());
        $madeBy = $data->userName($egreso->login);
        $procurement = $data->procurement($egreso->order, $egreso->orderFiscalYear);
        $contract = (string) Database::connection()->table('ccpetrp')->where('vigencia', $egreso->orderFiscalYear)->where('consvigencia', $egreso->rp)->value('contrato');
        $beneficiaryAccount = (string) Database::connection()->table('terceros_cuentasban')->where('cedulanit', $egreso->thirdParty)->value('cuentaban');

        return new Egreso(
            number: (string) $egreso->number,
            date: DateTimeImmutable::createFromFormat('!Y-m-d', $egreso->date)?->format('d/m/Y') ?: $egreso->date,
            fiscalYear: $egreso->orderFiscalYear !== '' ? $egreso->orderFiscalYear : $egreso->fiscalYear,
            paymentOrder: $egreso->order,
            orderAmount: $egreso->orderValue,
            withholdingsAmount: $egreso->withholdingsValue,
            amountToPay: $egreso->paidValue,
            procurementPlan: $procurement['procurementPlan'],
            procurementMethod: $procurement['procurementMethod'],
            budgetType: $procurement['budgetType'],
            expenseType: $procurement['expenseType'],
            sectorCode: $procurement['sectorCode'],
            sectorName: $procurement['sectorName'],
            isContract: $procurement['isContract'],
            contractNumber: $contract,
            contractType: $procurement['contractType'],
            actNumber: $procurement['actNumber'],
            actDate: $procurement['actDate'],
            entityBankAccount: $egreso->bank['name'].' - '.$egreso->bank['type'].' - '.$egreso->bank['number'],
            paymentMethod: $egreso->paymentType === FormaPago::CHEQUE ? 'CHEQUE: '.$egreso->document : strtoupper($egreso->paymentLabel()),
            beneficiaryName: $egreso->thirdPartyName,
            beneficiaryDocument: $egreso->thirdParty,
            beneficiaryBankAccount: $beneficiaryAccount,
            detail: $egreso->concept,
            withholdings: array_map(fn (array $withholding): array => [
                'name' => $withholding['code'].' - '.$withholding['name'],
                'code' => $withholding['code'],
                'percentage' => (string) $withholding['percentage'],
                'value' => round($withholding['value'], 0),
            ], $egreso->withholdings),
            items: $data->items($egreso->order, $egreso->orderFiscalYear),
            accountingEntries: $egreso->entries,
            thirdPartyAccounts: $data->thirdPartyAccounts((string) $egreso->number),
            signatories: $data->signatories($egreso->orderFiscalYear, $egreso->thirdParty, $madeBy, Branding::signaturePath('firma_alcalde.png')),
            madeBy: $madeBy,
            isActive: $egreso->status === 'S',
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, string $pageName, int $pageType, array $data): void
    {
        $data['titulo_pagina'] = self::TITLE;
        $data['nombre_tipo_pagina'] = $pageName;
        $data['tipo_pagina'] = $pageType;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Tesoreria/Pagos/Egresos/'.$view, $data, true);
    }

    /**
     * Who acts, from where and when, for both audit logs, under this screen's menu option.
     */
    private function audit(): AuditoriaEgreso
    {
        $option = $_SESSION['opciones_permisos'][$this->option()] ?? [];

        return new AuditoriaEgreso(
            new AuditContext(
                (int) ($option['modulo'] ?? 0),
                (int) ($option['id_opcion'] ?? 0),
                (int) ($_SESSION['id'] ?? 0),
                (string) getRealIP(),
                (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s'),
            ),
            $this->userDocument(),
            (string) ($_SESSION['usuario'] ?? ''),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($option['nombre'] ?? ''),
        );
    }

    private function text(string $key): string
    {
        return is_scalar($_POST[$key] ?? null) ? trim((string) $_POST[$key]) : '';
    }

    private function userDocument(): string
    {
        return (string) ($_SESSION['cedulausu'] ?? '');
    }

    private function catalog(): EgresoCatalog
    {
        return new EgresoCatalog(Database::connection());
    }

    private function repository(): EgresoDetailRepository
    {
        return new EgresoDetailRepository(Database::connection(), new EgresoRepository(Database::connection()));
    }

    /**
     * The path the session's permissions for this screen are kept under.
     */
    private function option(): string
    {
        return isset($_SESSION['opciones_permisos'][self::OPTION]) ? self::OPTION : self::LEGACY_OPTION;
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, $this->option())) {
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
