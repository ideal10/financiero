<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\AsignacionCargos\AsignacionRecorder;
use Modules\Mipg\AsignacionCargos\AsignacionRepository;
use Modules\Mipg\CargosAdministrativos\CargoRepository;

/**
 * Parametrización › MIPG › Asignación de Cargos. Replaces
 * mipg-asignarCargosBuscar.php, mipg-asignarCargosCrear.php and
 * mipg-asignarCargosEditar.php, which were deleted.
 */
class AsignacionCargosController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/asignacion-cargos/buscar';

    protected const string LEGACY_OPTION = 'mipg-asignarCargosBuscar';

    protected const string TITLE = 'Asignación de Cargos';

    protected const string NAME = 'asignacion_cargos';

    protected const array COLUMNS = ['Dependencia' => 'dependency', 'Cargo' => 'position_name', 'Documento' => 'document', 'Funcionario' => 'employee'];

    protected function all(): array
    {
        return $this->repository()->all();
    }

    protected function find(string $code): ?array
    {
        return $this->repository()->find($code);
    }

    protected function options(): array
    {
        return [
            'cargos' => (new CargoRepository(Database::connection()))->positions(),
            'funcionarios' => $this->repository()->employees(),
        ];
    }

    protected function save(?string $code): string
    {
        if ($code === null) {
            return $this->recorder()->create($this->text('documento'), $this->text('cargo'), $this->audit());
        }
        $this->recorder()->update($code, $this->text('documento'), $this->text('cargo'), $this->audit());

        return $code;
    }

    protected function changeStatus(string $code, bool $active): void
    {
        $this->recorder()->changeStatus($code, $active, $this->audit());
    }

    private function repository(): AsignacionRepository
    {
        return new AsignacionRepository(Database::connection());
    }

    private function recorder(): AsignacionRecorder
    {
        return new AsignacionRecorder(Database::mysqli());
    }
}
