<?php

namespace App\Http\Controllers\Tesoreria\Pagos;

use App\Http\Controllers\Controller;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Contabilidad\PeriodoCerrado;
use App\Audit\AuditContext;
use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Tesoreria\CambioBanco\CambioBancoRecorder;
use Modules\Tesoreria\CambioBanco\CambioBancoRepository;
use Modules\Tesoreria\CambioBanco\TipoEgreso;
use Modules\Tesoreria\CambioBanco\CambioBancoSearch;
use Modules\Tesoreria\CambioBanco\CambioBancoSpreadsheet;
use Modules\Tesoreria\CambioBanco\InvalidCambioBanco;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;

/**
 * Tesorería > Cambio de banco > Modificar banco egreso: moves a
 * disbursement to another bank account, reference or payment method and
 * keeps the history of those changes. Replaces teso-buscaegresobanco.php
 * and teso-egresobancover.php. The logic lives in Modules\Tesoreria\CambioBanco;
 * this controller only reads the request and answers. CambioBancoEgresoNomina
 * extends it for payroll disbursements, overriding the constants below.
 */
class CambioBancoEgresoController extends Controller
{
    /** The menu option the screen hangs from, which carries its permissions. */
    protected const string OPTION = 'tesoreria/cambio-banco/menu';

    protected const TipoEgreso BOOK = TipoEgreso::Regular;

    protected const string SEARCH_URL = '/tesoreria/cambio-banco/egresos/buscar';

    protected const string VIEW_URL = '/tesoreria/cambio-banco/egresos/ver/';

    protected const string TITLE = 'Modificar banco egreso';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:tesoreria/cambio-banco/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'excel' => ['mostrar' => true, 'funcion' => 'excel()'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::SEARCH_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/tesoreria/cambio-banco/menu'],
        ];
        $data['titulo_pagina'] = static::TITLE;
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['nomina'] = static::BOOK === TipoEgreso::Payroll;
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = 'Tesoreria/Pagos/cambio_banco_egreso.js';
        $this->view->getView($this, 'Tesoreria/Pagos/CambioBancoEgreso/buscar', $data, true);
    }

    /**
     * @param  string  $id  the disbursement number
     */
    public function ver(string $id = ''): void
    {
        $this->requirePermission('r');

        $number = (int) $id;
        $disbursement = $this->repository()->disbursement($number);
        $canSave = $disbursement !== null && $disbursement->changeBlocker() === null && checkPermiso('u', static::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.static::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.static::VIEW_URL.$number],
            'atras' => ['mostrar' => true, 'url' => URL.static::SEARCH_URL."?egreso={$number}"],
        ];
        $data['titulo_pagina'] = static::TITLE;
        $data['nombre_tipo_pagina'] = 'Ver';
        $data['nomina'] = static::BOOK === TipoEgreso::Payroll;
        $data['tipo_pagina'] = 2;
        $data['consecutivo'] = $number;
        $data['vue'] = true;
        $data['js'] = 'Tesoreria/Pagos/cambio_banco_egreso.js';
        $this->view->getView($this, 'Tesoreria/Pagos/CambioBancoEgreso/ver', $data, true);
    }

    /**
     * POST tipo (egresos|cambios), buscar, tercero, pagina, por_pagina.
     */
    public function getBuscar(): void
    {
        $this->requirePermission('r', json: true);

        $search = CambioBancoSearch::fromInput($_POST);
        $repository = $this->repository();
        $result = ($_POST['tipo'] ?? '') === 'cambios' ? $repository->changes($search) : $repository->disbursements($search);

        $this->respond([
            'data' => array_map(fn ($row) => $row->toArray(), $result['rows']),
            ...$result['pagination']->toArray(),
        ]);
    }

    /**
     * POST data, the search as JSON (tipo egresos|cambios, buscar, tercero): the
     * Excel of the tab on screen, with every row of the search and not only
     * the page.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $input = json_decode((string) ($_POST['data'] ?? ''), true);
        $input = is_array($input) ? $input : [];
        $filters = CambioBancoSearch::fromInput($input);
        $search = new CambioBancoSearch($filters->term, $filters->thirdParty, 1, null);
        $connection = Database::mysqli();
        $issuer = Issuer::current($connection);
        $repository = $this->repository();
        $generatedAt = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i');
        $isChanges = ($input['tipo'] ?? '') === 'cambios';
        $spreadsheet = ($isChanges
            ? CambioBancoSpreadsheet::disbursementChanges($issuer, static::TITLE, static::BOOK, $search, $repository->changes($search)['rows'], $generatedAt, Branding::logoPath())
            : CambioBancoSpreadsheet::disbursements($issuer, static::TITLE, static::BOOK, $search, $repository->disbursements($search)['rows'], $generatedAt, Branding::logoPath()))->build();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.CambioBancoSpreadsheet::fileName((static::BOOK === TipoEgreso::Payroll ? 'egresos nomina' : 'egresos').($isChanges ? ' cambios' : '')).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        die();
    }

    /**
     * POST egreso: the disbursement, its neighbours and the bank accounts
     * it can move to.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = (int) ($_POST['egreso'] ?? 0);
        $repository = $this->repository();
        $disbursement = $repository->disbursement($number);
        if ($disbursement === null) {
            $this->respond(['status' => false, 'msg' => "El egreso {$number} no existe."]);
        }

        $this->respond([
            'status' => true,
            'egreso' => $disbursement->toArray(),
            'vecinos' => $repository->neighbours($number),
            'cuentas' => array_map(fn ($account) => $account->toArray(), $repository->bankAccounts()),
            'valor_letras' => mb_strtoupper(trim(convertir($disbursement->payable()))).' PESOS M/CTE',
            'puede_guardar' => $disbursement->changeBlocker() === null && checkPermiso('u', static::OPTION),
        ]);
    }

    /**
     * POST egreso, forma_pago, cuenta, referencia, causa.
     */
    public function guardar(): void
    {
        $this->requirePermission('u', json: true);

        $connection = Database::mysqli();
        $recorder = new CambioBancoRecorder(new CambioBancoRepository($connection, static::BOOK), new PeriodoCerrado($connection), new SaldoContable(Database::connection()));
        $now = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
        $option = $_SESSION['opciones_permisos'][static::OPTION] ?? [];
        $audit = new AuditContext(
            (int) ($option['modulo'] ?? 0),
            (int) ($option['id_opcion'] ?? 0),
            (int) ($_SESSION['id'] ?? 0),
            (string) getRealIP(),
            $now->format('Y-m-d H:i:s'),
        );
        try {
            $recorder->record($_POST, (string) ($_SESSION['cedulausu'] ?? ''), (string) ($_SESSION['nickusu'] ?? ''), $now->format('Y-m-d'), $audit);
        } catch (InvalidCambioBanco $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha actualizado el egreso con éxito.']);
    }

    private function repository(): CambioBancoRepository
    {
        return new CambioBancoRepository(Database::mysqli(), static::BOOK);
    }

    private function requirePermission(string $permission, bool $json = false): void
    {
        if (checkPermiso($permission, static::OPTION)) {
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
