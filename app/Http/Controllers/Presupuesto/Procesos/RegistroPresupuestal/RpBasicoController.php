<?php

namespace App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\ReadsCdpAudit;
use Illuminate\Database\Connection;
use Modules\Contabilidad\TerceroSearch;
use Modules\Presupuesto\Cdp\CdpBasico;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\ComisionesPorLegalizarQuery;
use Modules\Presupuesto\Rp\FechaMinimaRp;
use Modules\Presupuesto\Rp\InvalidRpBasico;
use Modules\Presupuesto\Rp\ReversionRp;
use Modules\Presupuesto\Rp\RpBasico;
use Modules\Presupuesto\Rp\RpBasicoQuery;
use Modules\Presupuesto\Rp\RpBasicoRecorder;
use Modules\Presupuesto\Rp\SaldoRpQuery;

/**
 * Presupuesto > Registro presupuestal > Básico: makes the budget
 * registration (RP, 201) of a CDP, straight or through a contract
 * registration, and reverses an RP in full (401) or in part (402).
 * Replaces ccp-rpbasico.php and its backend
 * vue/presupuesto_ccp/ccp-rppbasico.php; the logic lives in
 * Modules\Presupuesto\Rp. This controller only reads the request and
 * answers.
 */
class RpBasicoController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option the legacy page checked, which carries the permissions. */
    private const string OPTION = 'presupuesto/procesos/registro-presupuestal/menu';

    private const string CREATE_URL = '/presupuesto/procesos/registro-presupuestal/basico/crear';

    private const string SCRIPT = 'Presupuesto/Procesos/RegistroPresupuestal/rp_basico.js';

    /** The movements the legacy page offered every user. */
    private const array MOVEMENTS = [
        ['code' => '201', 'name' => 'Crear documento movimiento'],
        ['code' => ReversionRp::TOTAL, 'name' => 'Reversar documento total'],
        ['code' => ReversionRp::PARTIAL, 'name' => 'Reversar documento parcial'],
    ];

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

    /**
     * The legacy page asked for the write permission to open it.
     */
    public function crear(): void
    {
        $this->requirePermission('w');

        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => true, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/registro-presupuestal/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/registro-presupuestal/menu'],
        ];
        $data['titulo_pagina'] = 'Registro presupuestal';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Presupuesto/Procesos/RegistroPresupuestal/Basico/crear', $data, true);
    }

    /**
     * POST fiscal_year: the movements, where the CDP comes from and the
     * number the next RP of the year would take.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => 'required|digits:4']);

        $query = $this->query();
        $this->respond([
            'status' => true,
            'tipos_movimiento' => self::MOVEMENTS,
            'origen' => $query->origin(),
            'consecutivo' => $query->nextNumber($input['fiscal_year']),
            'fecha_minima' => (new FechaMinimaRp($this->connection()))->restricted($input['fiscal_year']),
        ]);
    }

    /**
     * POST date (d/m/Y), keyword: the year's CDPs with a balance on the date.
     */
    public function getCdps(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['keyword' => 'nullable|string']);
        $date = $this->date();

        $this->respond(['status' => true, 'data' => $this->query()->cdps(substr($date, 0, 4), $date, trim($input['keyword'] ?? ''))]);
    }

    /**
     * POST date (d/m/Y), cdp: the CDP with its lines and their balances.
     */
    public function getCdp(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['cdp' => 'required|integer|min:1']);
        $date = $this->date();

        $cdp = $this->query()->cdp(substr($date, 0, 4), (int) $input['cdp'], $date);
        if ($cdp === null) {
            $this->respond(['status' => false, 'msg' => 'El cdp no tiene saldo. Este cdp no existe o no tiene saldo en la fecha del rp.']);
        }

        $this->respond(['status' => true, 'cdp' => $cdp]);
    }

    /**
     * POST date (d/m/Y): the contract registrations an RP may come from.
     */
    public function getContratos(): void
    {
        $this->requirePermission('r', json: true);
        $date = $this->date();

        $this->respond(['status' => true, 'data' => $this->query()->contractRegistrations(substr($date, 0, 4), $date)]);
    }

    /**
     * POST keyword and person (1 legal entity, 2 natural person, empty for
     * both): the active third parties with those words in their document or name.
     */
    public function getTerceros(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['keyword' => 'nullable|string', 'person' => 'nullable|string']);

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find((string) ($input['keyword'] ?? ''), (string) ($input['person'] ?? ''))]);
    }

    /**
     * POST document: the third party's name, its bank accounts and whether
     * it has travel allowances to legalize.
     */
    public function getTercero(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['document' => 'required|string']);
        $document = trim($input['document']);

        $query = $this->query();
        $name = $query->thirdPartyName($document);
        if ($name === null) {
            $this->respond(['status' => false, 'msg' => 'El tercero no existe. Este tercero no esta creado en el sistema.']);
        }

        $this->respond([
            'status' => true,
            'nombre' => $name,
            'cuentas' => $query->bankAccounts($document),
            'comisiones_pendientes' => (new ComisionesPorLegalizarQuery($this->connection()))->hasPending($document),
        ]);
    }

    /**
     * POST account, keyword: the CPC codes the account's line may be split
     * among.
     */
    public function getCpc(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['account' => 'required|string', 'keyword' => 'nullable|string']);
        $account = trim($input['account']);

        $catalog = new CdpBasicoCatalog($this->connection());
        $classifier = $catalog->cpcClassifier($account);
        if ($classifier === '') {
            $this->respond(['status' => false, 'msg' => 'Esta cuenta no requiere CPC.']);
        }

        $this->respond(['status' => true, 'data' => $catalog->searchCpc($classifier, substr($account, -1), trim($input['keyword'] ?? ''))]);
    }

    /**
     * POST date (d/m/Y): the year's RPs with a balance.
     */
    public function getRps(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->query()->reversibleRps(substr($this->date(), 0, 4))]);
    }

    /**
     * POST date (d/m/Y), rp: the RP to reverse with its lines and their balances.
     */
    public function getRp(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['rp' => 'required|integer|min:1']);

        $rp = $this->query()->rp(substr($this->date(), 0, 4), (int) $input['rp']);
        if ($rp === null) {
            $this->respond(['status' => false, 'msg' => 'Sin saldo. Este rp no existe o no tiene saldo.']);
        }

        $this->respond(['status' => true, 'rp' => $rp]);
    }

    /**
     * POST see RpBasico::fromInput().
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(RpBasico::fromInput($_POST), $this->userLogin(), $this->auditFor(self::OPTION));
        } catch (InvalidRpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El rp se guardó con éxito.', 'consecutivo' => $number]);
    }

    /**
     * POST see ReversionRp::fromInput().
     */
    public function reversar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $reversal = ReversionRp::fromInput($_POST);
            $this->recorder()->reverse($reversal, $this->userLogin(), $this->auditFor(self::OPTION));
        } catch (InvalidRpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El rp se reversó con éxito.', 'consecutivo' => $reversal->rpNumber]);
    }

    /**
     * The posted date (d/m/Y) as Y-m-d, or an error answer.
     */
    private function date(): string
    {
        $date = CdpBasico::parseDate(is_scalar($_POST['date'] ?? null) ? trim((string) $_POST['date']) : '');
        if ($date === null) {
            $this->respond(['status' => false, 'msg' => 'Falta la fecha. Escoja la fecha del rp.']);
        }

        return $date;
    }

    /**
     * The login the legacy screen saved as the RP's user.
     */
    private function userLogin(): string
    {
        return (string) ($_SESSION['nickusu'] ?? '');
    }

    private function connection(): Connection
    {
        return Database::connection();
    }

    private function query(): RpBasicoQuery
    {
        $db = $this->connection();

        return new RpBasicoQuery($db, new SaldoCdpQuery($db), new SaldoRpQuery($db), new CdpBasicoCatalog($db));
    }

    private function recorder(): RpBasicoRecorder
    {
        $db = $this->connection();

        return new RpBasicoRecorder($db, new SaldoCdpQuery($db), new SaldoRpQuery($db), new CdpBasicoCatalog($db));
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
