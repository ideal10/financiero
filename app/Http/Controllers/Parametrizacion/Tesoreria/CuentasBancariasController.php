<?php

namespace App\Http\Controllers\Parametrizacion\Tesoreria;

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaForm;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaRecorder;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaRepository;
use Modules\Tesoreria\CuentaBancaria\CuentaBancariaSpreadsheet;
use Modules\Tesoreria\CuentaBancaria\InvalidCuentaBancaria;
use Modules\Tesoreria\CuentaBancaria\SaldoContable;
use Modules\Tesoreria\Parametrizacion\FiltroListado;

/**
 * Parametrización > Tesorería > Cuentas Bancarias: buscar, crear, ver, editar,
 * activar, eliminar y exportar las cuentas de la entidad. Reemplaza
 * teso-cuentas-bancarias-*.php y las más viejas teso-*cuentasbancos.php. La
 * lógica está en Modules\Tesoreria\CuentaBancaria; ver
 * docs/es/tesoreria/cuentas-bancarias.md.
 */
class CuentasBancariasController extends CatalogoTesoreriaController
{
    protected const string OPTION = 'parametrizacion/tesoreria/cuentas-bancarias/buscar';

    protected const string LEGACY_OPTION = 'teso-cuentas-bancarias-buscar';

    protected const string BASE_URL = '/parametrizacion/tesoreria/cuentas-bancarias/';

    protected const string TITLE = 'Cuentas bancarias';

    protected const string VIEWS = 'CuentasBancarias';

    protected const string SCRIPT = 'cuentas_bancarias.js';

    /**
     * POST: toda la lista, con su saldo y lo que está mal en cada una; la pantalla la filtra.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(), 'puede_escribir' => $this->can('u')]);
    }

    /**
     * POST codigo: la cuenta con su saldo, sus movimientos y lo que depende de ella.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $account = $repository->find(self::text('codigo'));
        if ($account === null) {
            $this->respond(['status' => false, 'msg' => CuentaBancariaRecorder::NOT_FOUND]);
        }

        $hasMovements = $repository->hasMovements($account->account);
        $numberIsUsed = $repository->numberIsUsed($account->number);
        $checkbooks = $repository->checkbooks($account);
        $sources = $repository->sources($account->account);
        $this->respond([
            'status' => true,
            'cuenta' => [
                'code' => $account->account,
                'name' => $repository->accountName($account->account),
                'bank' => $account->bank,
                'bank_name' => $repository->bankName($account->bank),
                'number' => $account->number,
                'type' => $account->type,
                'active' => $account->isActive,
                'balance' => $repository->balance($account->account),
                'has_movements' => $hasMovements,
                'number_is_used' => $numberIsUsed,
                'checkbooks' => $checkbooks,
                'deletable' => ! $hasMovements && ! $numberIsUsed && $checkbooks === 0 && $sources === [],
            ],
            'movimientos' => $repository->movements($account->account),
            'fuentes' => $sources,
            'vecinos' => $repository->neighbors($account->account),
            'advertencias' => self::warnings($repository->diagnose($account)),
        ]);
    }

    /**
     * POST buscar: las cuentas contables de bancos que no tiene otra cuenta bancaria.
     */
    public function getCuentasContables(): void
    {
        $this->requireForm();

        $this->respond(['status' => true, 'data' => $this->repository()->freeAccounts(self::text('buscar'))]);
    }

    /**
     * POST keyword, person: los terceros, para escoger el banco (selector_tercero.js).
     */
    public function getBancos(): void
    {
        $this->requireForm();

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find(self::text('keyword'), self::text('person'))]);
    }

    /**
     * POST el formulario (ver CuentaBancariaForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $form = CuentaBancariaForm::fromInput($_POST);
            $this->recorder()->create($form, $this->audit());
        } catch (InvalidCuentaBancaria $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Guardada la cuenta {$form->number}.", 'codigo' => $form->account]);
    }

    /**
     * POST codigo y el formulario.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        try {
            $form = CuentaBancariaForm::fromInput($_POST);
            $this->recorder()->update(self::text('codigo'), $form, $this->audit());
        } catch (InvalidCuentaBancaria $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => "Actualizada la cuenta {$form->number}.", 'codigo' => $form->account]);
    }

    /**
     * POST codigo, estado (S o N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|string|max:20', 'estado' => 'required|in:S,N']);

        try {
            $this->recorder()->setActive((string) $input['codigo'], $input['estado'] === 'S', $this->audit());
        } catch (InvalidCuentaBancaria $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Estado actualizado.']);
    }

    /**
     * POST codigo: solo la que nunca se ha usado.
     */
    public function eliminar(): void
    {
        $this->requirePermission('d', json: true);

        try {
            $this->recorder()->delete(self::text('codigo'), $this->audit());
        } catch (InvalidCuentaBancaria $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Eliminada la cuenta bancaria.']);
    }

    /**
     * POST texto, situacion, anomalia, bank y type: lo que se ve en Buscar.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = FiltroListado::fromInput($_POST, CuentaBancariaRepository::FILTERS);
        $this->download((new CuentaBancariaSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            self::now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), CuentaBancariaSpreadsheet::FILE_NAME);
    }

    private function recorder(): CuentaBancariaRecorder
    {
        return new CuentaBancariaRecorder(Database::connection(), $this->repository());
    }

    private function repository(): CuentaBancariaRepository
    {
        return new CuentaBancariaRepository(Database::connection(), new SaldoContable(Database::connection()));
    }
}
