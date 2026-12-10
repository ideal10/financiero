<?php

use App\Accounting\ClosedPeriod;
use App\Database;
use App\Treasury\BankChange\BankChangeRecorder;
use App\Treasury\BankChange\BankChangeRepository;
use App\Treasury\BankChange\DisbursementSearch;
use App\Treasury\BankChange\InvalidBankChange;

/**
 * Tesorería > Cambio de banco > Modificar banco egreso: moves a
 * disbursement to another bank account, reference or payment method and
 * keeps the history of those changes. Replaces teso-buscaegresobanco.php
 * and teso-egresobancover.php. The logic lives in App\Treasury\BankChange;
 * this controller only reads the request and answers.
 */
class CambioBancoEgreso extends Controllers
{
    /** The menu option the screen hangs from, which carries its permissions. */
    private const string OPTION = 'teso-modificabancos';

    private const string SEARCH_URL = '/tesoreria/cambio-banco/egresos/buscar';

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

    public function buscar(): void
    {
        $this->requirePermission('r');

        $data['botones'] = [
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/teso-modificabancos.php'],
        ];
        $data['titulo_pagina'] = 'Modificar banco egreso';
        $data['nombre_tipo_pagina'] = 'Buscar';
        $data['tipo_pagina'] = 3;
        $data['vue'] = true;
        $data['js'] = 'Tesoreria/Pagos/cambio_banco_egreso.js';
        $this->view->getView($this, 'Tesoreria/Pagos/CambioBancoEgreso/buscar', $data, true);
    }

    /**
     * @param  string  $params  the disbursement number
     */
    public function ver($params): void
    {
        $this->requirePermission('r');

        $number = (int) explode(',', (string) $params)[0];
        $disbursement = (new BankChangeRepository(Database::mysqli()))->disbursement($number);
        $canSave = $disbursement !== null && $disbursement->changeBlocker() === null && checkPermiso('u', self::OPTION);
        $data['botones'] = [
            'guardar' => ['mostrar' => $canSave, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL."/tesoreria/cambio-banco/egresos/ver/{$number}"],
            'atras' => ['mostrar' => true, 'url' => URL.self::SEARCH_URL."?egreso={$number}"],
        ];
        $data['titulo_pagina'] = 'Modificar banco egreso';
        $data['nombre_tipo_pagina'] = 'Ver';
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

        $search = DisbursementSearch::fromInput($_POST);
        $repository = new BankChangeRepository(Database::mysqli());
        $result = ($_POST['tipo'] ?? '') === 'cambios' ? $repository->changes($search) : $repository->disbursements($search);

        $this->respond([
            'data' => array_map(fn ($row) => $row->toArray(), $result['rows']),
            ...$result['pagination']->toArray(),
        ]);
    }

    /**
     * POST egreso: the disbursement, its neighbours and the bank accounts
     * it can move to.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $number = (int) ($_POST['egreso'] ?? 0);
        $repository = new BankChangeRepository(Database::mysqli());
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
            'puede_guardar' => $disbursement->changeBlocker() === null && checkPermiso('u', self::OPTION),
        ]);
    }

    /**
     * POST egreso, forma_pago, cuenta, referencia, causa.
     */
    public function guardar(): void
    {
        $this->requirePermission('u', json: true);

        $connection = Database::mysqli();
        $recorder = new BankChangeRecorder(new BankChangeRepository($connection), new ClosedPeriod($connection));
        try {
            $today = (new DateTimeImmutable('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
            $recorder->record($_POST, (string) ($_SESSION['cedulausu'] ?? ''), (string) ($_SESSION['nickusu'] ?? ''), $today);
        } catch (InvalidBankChange $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Se ha actualizado el egreso con éxito.']);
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
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        die();
    }
}
