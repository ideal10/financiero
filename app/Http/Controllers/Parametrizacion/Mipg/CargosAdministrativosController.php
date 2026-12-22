<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\CargosAdministrativos\CargoForm;
use Modules\Mipg\CargosAdministrativos\CargoRecorder;
use Modules\Mipg\CargosAdministrativos\CargoRepository;

/**
 * Parametrización › MIPG › Cargos Administrativos. Replaces
 * mipg-cargosAdmBuscar.php, mipg-cargosAdmCrear.php and
 * mipg-cargosAdmEditar.php, which were deleted.
 */
class CargosAdministrativosController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/cargos-administrativos/buscar';

    protected const string LEGACY_OPTION = 'mipg-cargosAdmBuscar';

    protected const string TITLE = 'Cargos Administrativos';

    protected const string NAME = 'cargos_administrativos';

    protected const array COLUMNS = ['Cargo' => 'name', 'Jefe directo' => 'boss', 'Dependencia' => 'dependency', 'Nivel salarial' => 'level'];

    protected function all(): array
    {
        return $this->repository()->all();
    }

    protected function find(string $code): ?array
    {
        return $this->repository()->find($code);
    }

    /**
     * The types and grades go as lists: a JSON object would lose the order
     * of its numeric keys.
     */
    protected function options(): array
    {
        $list = fn (array $labels): array => array_map(fn (string|int $code, string $name): array => ['code' => (string) $code, 'name' => $name], array_keys($labels), $labels);

        return [
            'cargos' => $this->repository()->positions(),
            'dependencias' => $this->repository()->dependencies(),
            'niveles' => $this->repository()->levels(),
            'requisitos' => $this->repository()->requirements(),
            'tipos' => $list(CargoForm::TYPES),
            'grados' => $list(CargoForm::grades()),
        ];
    }

    protected function save(?string $code): string
    {
        $form = CargoForm::fromInput($_POST);
        if ($code === null) {
            return $this->recorder()->create($form, $this->audit());
        }
        $this->recorder()->update($code, $form, $this->audit());

        return $code;
    }

    protected function changeStatus(string $code, bool $active): void
    {
        $this->recorder()->changeStatus($code, $active, $this->audit());
    }

    private function repository(): CargoRepository
    {
        return new CargoRepository(Database::connection());
    }

    private function recorder(): CargoRecorder
    {
        return new CargoRecorder(Database::mysqli());
    }
}
