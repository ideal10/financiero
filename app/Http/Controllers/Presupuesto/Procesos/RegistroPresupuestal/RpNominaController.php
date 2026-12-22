<?php

namespace App\Http\Controllers\Presupuesto\Procesos\RegistroPresupuestal;

use App\Database;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Presupuesto\Procesos\Cdp\ReadsCdpAudit;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Cdp\CdpBasicoCatalog;
use Modules\Presupuesto\Cdp\SaldoCdpQuery;
use Modules\Presupuesto\Rp\CdpNominaPorRegistrar;
use Modules\Presupuesto\Rp\CdpNominaPorRegistrarQuery;
use Modules\Presupuesto\Rp\FuncionarioRpNomina;
use Modules\Presupuesto\Rp\InvalidRpNomina;
use Modules\Presupuesto\Rp\RpNomina;
use Modules\Presupuesto\Rp\RpNominaRecorder;

/**
 * Presupuesto > Registro presupuestal > Nómina empleados: hace los RP (201)
 * de un CDP de nómina, uno por funcionario. La lógica vive en
 * Modules\Presupuesto\Rp; aquí solo se lee la petición y se responde. Los
 * permisos son los de la opción del menú de RP; para guardar se pide `w` (la
 * versión anterior guardaba con `r`).
 */
class RpNominaController extends Controller
{
    use ReadsCdpAudit;

    private const string OPTION = 'presupuesto/procesos/registro-presupuestal/menu';

    private const string CREATE_URL = '/presupuesto/procesos/registro-presupuestal/nomina-crear';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        $this->middleware('menu:presupuesto/procesos/registro-presupuestal/menu');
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
            'buscar' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/registro-presupuestal/buscar'],
            'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::CREATE_URL],
            'atras' => ['mostrar' => true, 'url' => URL.'/presupuesto/procesos/registro-presupuestal/menu'],
        ];
        $data['titulo_pagina'] = 'Registro presupuestal de nómina';
        $data['nombre_tipo_pagina'] = 'Crear';
        $data['tipo_pagina'] = 1;
        $data['vue'] = true;
        $data['js'] = 'Presupuesto/Procesos/RegistroPresupuestal/rp_nomina.js';
        $this->view->getView($this, 'Presupuesto/Procesos/RegistroPresupuestal/Nomina/crear', $data, true);
    }

    /**
     * POST fiscal_year: los CDP de nómina de esa vigencia con saldo.
     */
    public function getCdps(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => 'required|digits:4']);

        $this->respond([
            'status' => true,
            'data' => array_map(static fn (CdpNominaPorRegistrar $cdp): array => $cdp->toArray(), $this->query()->pending((string) $input['fiscal_year'])),
        ]);
    }

    /**
     * POST fiscal_year, cdp: el CDP, los funcionarios sin RP con sus cuentas
     * bancarias, los rubros con su saldo y la primera fecha permitida.
     */
    public function getCdp(): void
    {
        $this->requirePermission('r', json: true);
        $input = $this->validate($_POST, ['fiscal_year' => 'required|digits:4', 'cdp' => 'required|integer|min:1']);

        try {
            $query = $this->query();
            $cdp = $query->find((string) $input['fiscal_year'], (int) $input['cdp']);
            $employees = $query->employees($cdp);
        } catch (InvalidRpNomina $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond([
            'status' => true,
            'cdp' => $cdp->toArray(),
            'fecha_minima' => $query->minimumDate($cdp),
            'ya_registrados' => count($query->registered($cdp)),
            'funcionarios' => array_map(static fn (FuncionarioRpNomina $employee): array => $employee->toArray(), $employees),
            'rubros' => (object) $query->rubros($cdp, $employees),
        ]);
    }

    /**
     * POST cdp, date, contract, purpose, bank_accounts (ver RpNomina::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $numbers = (new RpNominaRecorder($this->connection(), $this->query()))
                ->create(RpNomina::fromInput($_POST), (string) ($_SESSION['nickusu'] ?? ''), $this->auditFor(self::OPTION));
        } catch (InvalidRpNomina $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $first = $numbers[0];
        $last = $numbers[count($numbers) - 1];
        $this->respond([
            'status' => true,
            'msg' => $first === $last ? "Se guardó el RP {$first}." : 'Se guardaron '.count($numbers)." RP, del {$first} al {$last}.",
            'consecutivo' => $last,
        ]);
    }

    private function connection(): Connection
    {
        return Database::connection();
    }

    private function query(): CdpNominaPorRegistrarQuery
    {
        $db = $this->connection();

        return new CdpNominaPorRegistrarQuery($db, new SaldoCdpQuery($db), new CdpBasicoCatalog($db));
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
