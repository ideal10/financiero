<?php

namespace App\Http\Controllers\Parametrizacion\Tesoreria;

use App\Database;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\TerceroSearch;
use Modules\Tesoreria\MedioPago\InvalidMedioPago;
use Modules\Tesoreria\MedioPago\MedioPago;
use Modules\Tesoreria\MedioPago\MedioPagoForm;
use Modules\Tesoreria\MedioPago\MedioPagoRecorder;
use Modules\Tesoreria\MedioPago\MedioPagoRepository;
use Modules\Tesoreria\MedioPago\MedioPagoSpreadsheet;
use Modules\Tesoreria\MedioPago\UsoMedio;
use Modules\Tesoreria\Parametrizacion\FiltroListado;

/**
 * Parametrización > Tesorería > Medios de Pago: buscar, crear, ver, editar,
 * activar y exportar los medios sin situación de fondos de Tesorería y de
 * Nómina. Reemplaza teso-mediosdepagonew*.php. La lógica está en
 * Modules\Tesoreria\MedioPago; ver docs/es/tesoreria/medios-de-pago.md.
 */
class MediosPagoController extends CatalogoTesoreriaController
{
    protected const string OPTION = 'parametrizacion/tesoreria/medios-pago/buscar';

    protected const string LEGACY_OPTION = 'teso-mediosdepagonew';

    protected const string BASE_URL = '/parametrizacion/tesoreria/medios-pago/';

    protected const string TITLE = 'Medios de pago';

    protected const string VIEWS = 'MediosPago';

    protected const string SCRIPT = 'medios_pago.js';

    /** Cuántas cuentas contables muestra el buscador. */
    private const int ACCOUNTS_LIMIT = 200;

    /**
     * POST: toda la lista, con lo que está mal en cada uno; la pantalla la filtra.
     */
    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $this->respond(['status' => true, 'data' => $this->repository()->search(), 'puede_escribir' => $this->can('u')]);
    }

    /**
     * El número que tomará Crear en cada uso.
     */
    public function getDatosIniciales(): void
    {
        $this->requirePermission('r', json: true);

        $next = [];
        foreach (UsoMedio::cases() as $use) {
            try {
                $next[$use->value] = (string) $this->repository()->nextNumber($use);
            } catch (InvalidMedioPago) {
                $next[$use->value] = '';
            }
        }
        $this->respond(['status' => true, 'siguientes' => $next]);
    }

    /**
     * POST codigo: el medio, dónde se usa y sus vecinos.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $medio = $repository->find(self::text('codigo'));
        if ($medio === null) {
            $this->respond(['status' => false, 'msg' => MedioPagoRecorder::NOT_FOUND]);
        }

        $this->respond([
            'status' => true,
            'medio' => $this->describe($medio, $repository),
            'usos' => $repository->uses($medio),
            'vecinos' => $repository->neighbors($medio),
            'advertencias' => self::warnings($repository->diagnose($medio)),
        ]);
    }

    /**
     * POST buscar: las cuentas contables auxiliares.
     */
    public function getCuentasContables(): void
    {
        $this->requireForm();

        $accounts = (new CuentaSearch(Database::connection()))->search(self::text('buscar'), auxiliaryOnly: true);
        $this->respond(['status' => true, 'data' => array_slice($accounts, 0, self::ACCOUNTS_LIMIT), 'total' => count($accounts)]);
    }

    /**
     * POST keyword, person: los terceros (selector_tercero.js).
     */
    public function getTerceros(): void
    {
        $this->requireForm();

        $this->respond(['status' => true, ...(new TerceroSearch(Database::connection()))->find(self::text('keyword'), self::text('person'))]);
    }

    /**
     * POST el formulario (ver MedioPagoForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        try {
            $code = $this->recorder()->create(MedioPagoForm::fromInput($_POST), $this->audit());
        } catch (InvalidMedioPago $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Guardado el medio de pago '.substr($code, 1).'.', 'codigo' => $code]);
    }

    /**
     * POST codigo y el formulario.
     */
    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);
        $code = self::text('codigo');

        try {
            $this->recorder()->update($code, MedioPagoForm::fromInput($_POST), $this->audit());
        } catch (InvalidMedioPago $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Actualizado el medio de pago '.substr($code, 1).'.', 'codigo' => $code]);
    }

    /**
     * POST codigo, estado (S o N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['codigo' => 'required|string|max:7', 'estado' => 'required|in:S,N']);

        try {
            $this->recorder()->setActive((string) $input['codigo'], $input['estado'] === 'S', $this->audit());
        } catch (InvalidMedioPago $e) {
            $this->respond(['status' => false, 'msg' => $e->getMessage()]);
        }

        $this->respond(['status' => true, 'msg' => 'Estado actualizado.']);
    }

    /**
     * POST texto, situacion, anomalia y use: lo que se ve en Buscar.
     */
    public function excel(): void
    {
        $this->requirePermission('r');

        $search = FiltroListado::fromInput($_POST, MedioPagoRepository::FILTERS);
        $this->download((new MedioPagoSpreadsheet(
            Issuer::current(Database::mysqli()),
            $search,
            $this->repository()->search($search),
            self::now()->format('d/m/Y H:i'),
            Branding::logoPath(),
        ))->build(), MedioPagoSpreadsheet::FILE_NAME);
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(MedioPago $medio, MedioPagoRepository $repository): array
    {
        return [
            'code' => $medio->code(),
            'number' => $medio->number,
            'use' => $medio->use->value,
            'use_label' => $medio->use->label(),
            'name' => $medio->name,
            'account' => ['code' => $medio->account, 'name' => $repository->accountName($medio->account)],
            'third_party' => ['code' => $medio->thirdParty, 'name' => $repository->thirdPartyName($medio->thirdParty)],
            'third_party_is_used' => $medio->use->hasThirdParty() && $repository->thirdPartyIsUsed($medio->thirdParty),
            'active' => $medio->isActive,
        ];
    }

    private function recorder(): MedioPagoRecorder
    {
        return new MedioPagoRecorder(Database::connection(), $this->repository());
    }

    private function repository(): MedioPagoRepository
    {
        return new MedioPagoRepository(Database::connection());
    }
}
