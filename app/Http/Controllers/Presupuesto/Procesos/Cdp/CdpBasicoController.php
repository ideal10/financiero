<?php

namespace App\Http\Controllers\Presupuesto\Procesos\Cdp;

use App\Database;
use App\Http\Controllers\Controller;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\BusquedaRubroCdp;
use Modules\Presupuesto\Cdp\CdpBasico;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\CdpBasicoRecorder;
use Modules\Presupuesto\Cdp\CdpReversibleQuery;
use Modules\Presupuesto\Cdp\FechaMinimaCdp;
use Modules\Presupuesto\Cdp\InvalidCdpBasico;
use Modules\Presupuesto\Cdp\ReversionCdp;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Cdp\SaldoRubroFilters;
use Modules\Presupuesto\Cdp\SaldoRubroQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\FiltrosRubro;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;

/**
 * Presupuesto > CDP básico: creates a budget availability certificate (201)
 * and reverses it in full (401) or in part (402). Replaces ccp-cdpbasico.php
 * and its Vue file; the logic lives in Modules\Presupuesto\Cdp, which
 * reproduces what the legacy backend (vue/presupuesto_ccp/ccp-cdpbasico.php,
 * still used by other screens) wrote. This controller only reads the request
 * and answers.
 */
class CdpBasicoController extends Controller
{
    use ReadsCdpAudit;

    /** The menu option the legacy page checked, which carries the permissions. */
    private const string OPTION = 'presupuesto/procesos/cdp/menu';

    private const string CREATE_URL = '/presupuesto/procesos/cdp/basico/crear';

    private const string SCRIPT = 'Presupuesto/Procesos/Cdp/cdp_basico.js';

    private const string FISCAL_YEAR = 'required|digits:4';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/cdp/menu');
        if (empty($_SESSION)) {
            header('location: '.URL);
            die();
        }
    }

    public function crear(): void
    {
        $this->requirePermission('r');

        $canWrite = (bool) checkPermiso('w', self::OPTION);
        $data['botones'] = [
            'nuevo' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'guardar' => ['mostrar' => $canWrite, 'funcion' => 'save()'],
            'buscar' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/cdp/menu'],
        ];
        $data['titulo_pagina'] = 'Certificado de disponibilidad presupuestal';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = self::SCRIPT;
        $this->view->getView($this, 'Presupuesto/Procesos/Cdp/Basico/crear', $data, true);
    }

    /**
     * The pickers' fixed lists and the number the new CDP would take.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => self::FISCAL_YEAR]);

        $catalog = $this->catalog();
        $this->respond([
            'status' => true,
            'tipos_gasto' => $catalog->expenseTypes(),
            'secciones' => $catalog->budgetSections(),
            'vigencias_gasto' => $catalog->expenseValidities(),
            'consecutivo' => $catalog->nextNumber($input['fiscal_year']),
            'fecha_minima' => (new FechaMinimaCdp($this->connection()))->restricted($input['fiscal_year']),
        ]);
    }

    /**
     * POST fiscal_year: the number and the first date shown when the date changes year.
     */
    public function getConsecutivo(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => self::FISCAL_YEAR]);

        $this->respond([
            'status' => true,
            'consecutivo' => $this->catalog()->nextNumber($input['fiscal_year']),
            'fecha_minima' => (new FechaMinimaCdp($this->connection()))->restricted($input['fiscal_year']),
        ]);
    }

    /**
     * POST expense_type, keyword: the CCPET accounts of the expense type.
     */
    public function getCuentas(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['expense_type' => 'required|string', 'keyword' => 'nullable|string']);

        $catalog = $this->catalog();
        $this->respond(['status' => true, 'data' => $catalog->accounts($this->accountPrefix($catalog, $input['expense_type']), trim($input['keyword'] ?? ''))]);
    }

    /**
     * POST expense_type, code: a typed account, which must be a detail
     * account (C) of the expense type, with the CPC classifier it takes.
     */
    public function getCuenta(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['expense_type' => 'required|string', 'code' => 'required|string']);

        $catalog = $this->catalog();
        $account = $catalog->findAccount(trim($input['code']));
        $prefix = $this->accountPrefix($catalog, $input['expense_type']);
        if ($account === null || ! str_starts_with($account['code'], $prefix)) {
            $this->respond(['status' => false, 'msg' => 'Cuenta incorrecta. La cuenta no existe o no pertenece al tipo de gasto.']);
        }
        if ($account['type'] !== 'C') {
            $this->respond(['status' => false, 'msg' => 'Tipo de cuenta incorrecto. Escoja una cuenta de tipo C.']);
        }

        $this->respond(['status' => true, 'cuenta' => $account, 'clasificador_cpc' => $catalog->cpcClassifier($account['code'])]);
    }

    /**
     * POST account, expense_type, project, program: the sources the line
     * may draw on.
     */
    public function getFuentes(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, [
            'account' => 'nullable|string', 'expense_type' => 'required|string', 'project' => 'nullable|string', 'program' => 'nullable|string',
        ]);

        $this->respond(['status' => true, 'data' => $this->catalog()->sources(
            trim($input['account'] ?? ''),
            $input['expense_type'],
            trim($input['project'] ?? ''),
            trim($input['program'] ?? ''),
        )]);
    }

    /**
     * POST catalog (fuente, proyecto, programatico, divipola, chip, cpc) and
     * code: the name of a typed code, or an error when it does not exist.
     */
    public function getNombre(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['catalog' => 'required|in:fuente,proyecto,programatico,divipola,chip,cpc', 'code' => 'required|string']);

        $catalog = $this->catalog();
        $code = trim($input['code']);
        $name = match ($input['catalog']) {
            'fuente' => $catalog->sourceName($code),
            'proyecto' => $catalog->projectName($code),
            'programatico' => $catalog->programName($code),
            'divipola' => $catalog->divipolaName($code),
            'chip' => $catalog->chipName($code),
            'cpc' => $catalog->cpcName($code),
        };
        if ($name === null) {
            $this->respond(['status' => false, 'msg' => 'Código incorrecto. El código digitado no existe.']);
        }

        $this->respond(['status' => true, 'nombre' => $name]);
    }

    /**
     * POST catalog (proyecto, programatico, divipola, chip), keyword,
     * fiscal_year and project: the rows of a picker.
     */
    public function getListado(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, [
            'catalog' => 'required|in:proyecto,programatico,divipola,chip',
            'keyword' => 'nullable|string',
            'fiscal_year' => 'required_if:catalog,proyecto|nullable|digits:4',
            'project' => 'required_if:catalog,programatico|nullable|string',
        ]);

        $catalog = $this->catalog();
        $keyword = trim($input['keyword'] ?? '');
        $rows = match ($input['catalog']) {
            'proyecto' => $catalog->projects($input['fiscal_year'], $keyword),
            'programatico' => $catalog->programs(trim($input['project'])),
            'divipola' => $catalog->divipolas($keyword),
            'chip' => $catalog->chips($keyword),
        };

        $this->respond(['status' => true, 'data' => $rows]);
    }

    /**
     * POST classifier, parent: a level of the CPC tree; or classifier,
     * section and keyword: the CPC codes found.
     */
    public function getCpc(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, [
            'classifier' => 'required|in:'.CdpBasicoCatalog::GOODS.','.CdpBasicoCatalog::SERVICES,
            'parent' => 'nullable|string',
            'section' => 'nullable|string',
            'keyword' => 'nullable|string',
        ]);

        $catalog = $this->catalog();
        $rows = isset($input['keyword'])
            ? $catalog->searchCpc($input['classifier'], trim($input['section'] ?? ''), trim($input['keyword']))
            : $catalog->cpcChildren($input['classifier'], trim($input['parent'] ?? ''));
        $deeper = $catalog->cpcWithDeeperLevel($input['classifier'], array_column($rows, 'code'));
        $rows = array_map(
            fn (array $row): array => [
                ...$row,
                'selectable' => CdpBasicoCatalog::isSelectableCpc($input['classifier'], $row['code']) && ! in_array($row['code'], $deeper, true),
                'deeper' => in_array($row['code'], $deeper, true),
            ],
            $rows,
        );

        $this->respond(['status' => true, 'data' => $rows]);
    }

    /**
     * POST fiscal_year, tipo_gasto, texto, rubro (escrito completo), page,
     * per_page, los filtros (FiltrosRubro::fromInput()) y con_filtros: una
     * página de rubros con su saldo para CDP, como el buscador de las
     * modificaciones (BusquedaRubroCdp); con con_filtros, también las
     * opciones de los filtros.
     */
    public function getRubros(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => self::FISCAL_YEAR, 'tipo_gasto' => 'required|string']);

        $db = $this->connection();
        $busqueda = new BusquedaRubroCdp($db, new CatalogoRubros($db), $input['fiscal_year']);
        try {
            $resultado = $busqueda->buscar(
                $input['tipo_gasto'],
                mb_substr(trim((string) ($_POST['texto'] ?? '')), 0, 100),
                mb_substr(trim((string) ($_POST['rubro'] ?? '')), 0, 120),
                (int) ($_POST['page'] ?? 1),
                min(100, max(1, (int) ($_POST['per_page'] ?? 25))),
                FiltrosRubro::fromInput($_POST),
            );
            $filtros = ($_POST['con_filtros'] ?? '') === '1' ? $busqueda->opcionesFiltro($input['tipo_gasto']) : null;
        } catch (InvalidModificacion $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'data' => $resultado['filas'], 'total' => $resultado['total'], 'paginas' => $resultado['paginas'], 'filtros' => $filtros]);
    }

    /**
     * POST the line's classifiers (see SaldoRubroFilters::fromInput()): the
     * balance the budget line has left.
     */
    public function getSaldoRubro(): void
    {
        $this->requirePermission('r', json: true);

        $filters = SaldoRubroFilters::fromInput($_POST);
        if (! $filters->isComplete()) {
            $this->respond(['status' => true, 'saldo' => 0]);
        }

        $this->respond(['status' => true, 'saldo' => (new SaldoRubroQuery($this->connection()))->balance($filters)]);
    }

    /**
     * POST fiscal_year, keyword: the CDPs of the year with balance left.
     */
    public function getCdpsReversibles(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => self::FISCAL_YEAR, 'keyword' => 'nullable|string']);

        $this->respond(['status' => true, 'data' => $this->reversibleQuery()->reversible($input['fiscal_year'], trim($input['keyword'] ?? ''))]);
    }

    /**
     * POST fiscal_year, cdp: the CDP to reverse with the balance of each line.
     */
    public function getCdp(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => self::FISCAL_YEAR, 'cdp' => 'required|integer|min:1']);

        $query = $this->reversibleQuery();
        $number = (int) $input['cdp'];
        $detail = $query->hasBalance($input['fiscal_year'], $number) ? $query->detail($input['fiscal_year'], $number) : null;
        if ($detail === null) {
            $this->respond(['status' => false, 'msg' => 'Sin saldo. No tiene saldo en este cdp.']);
        }

        $catalog = $this->catalog();
        $expenseTypes = array_column($catalog->expenseTypes(), 'name', 'id');
        $detail['lines'] = array_map(fn (array $row): array => [
            ...$row['line']->toArray(),
            'balance' => $row['balance'],
            'cpcName' => $row['line']->productOrService === '' ? '' : (string) $catalog->cpcName($row['line']->productOrService),
        ], $detail['lines']);

        $this->respond(['status' => true, 'cdp' => $detail, 'tipos_gasto' => $expenseTypes]);
    }

    /**
     * POST date, requested_by, purpose, lines (see CdpBasico::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $number = $this->recorder()->create(CdpBasico::fromInput($_POST), $this->userLogin(), $this->audit());
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El cdp se guardó con éxito.', 'consecutivo' => $number]);
    }

    /**
     * POST movement_type, date, cdp, description, values (see
     * ReversionCdp::fromInput()).
     */
    public function reversar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $reversal = ReversionCdp::fromInput($_POST);
            $this->recorder()->reverse($reversal, $this->userLogin(), $this->audit());
        } catch (InvalidCdpBasico $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'El cdp se reversó con éxito.', 'consecutivo' => $reversal->cdpNumber]);
    }

    /**
     * The account prefix of an expense type, from the catalog rather than
     * from the request.
     */
    private function accountPrefix(CdpBasicoCatalog $catalog, string $expenseType): string
    {
        foreach ($catalog->expenseTypes() as $type) {
            if ($type['id'] === $expenseType) {
                return $type['accountPrefix'];
            }
        }

        $this->respond(['status' => false, 'msg' => 'Falta escoger el tipo de gasto.']);
    }

    /**
     * The login the legacy screen saved as the CDP's user.
     */
    private function userLogin(): string
    {
        return (string) ($_SESSION['nickusu'] ?? '');
    }

    private function connection(): Connection
    {
        return Database::connection();
    }

    private function catalog(): CdpBasicoCatalog
    {
        return new CdpBasicoCatalog($this->connection());
    }

    private function reversibleQuery(): CdpReversibleQuery
    {
        return new CdpReversibleQuery($this->connection(), new SaldoCdpQuery($this->connection()));
    }

    private function recorder(): CdpBasicoRecorder
    {
        $db = $this->connection();

        return new CdpBasicoRecorder($db, new SaldoRubroQuery($db), new SaldoCdpQuery($db), new CdpBasicoCatalog($db));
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
