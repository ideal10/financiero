<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\Dependencias\DependenciaRecorder;
use Modules\Mipg\Dependencias\DependenciaRepository;

/**
 * Parametrización › MIPG › Dependencias Entidad. Replaces
 * mipg-dependencias_buscar.php, mipg-dependencias_crear.php and
 * mipg-dependencias_editar.php, which were deleted.
 */
class DependenciasController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/dependencias/buscar';

    protected const string LEGACY_OPTION = 'mipg-dependencias_buscar';

    protected const string TITLE = 'Dependencias Entidad';

    protected const string NAME = 'dependencias';

    protected const array COLUMNS = ['Nombre' => 'name', 'Pertenece a' => 'parent'];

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
        return ['dependencias' => $this->repository()->active()];
    }

    protected function save(?string $code): string
    {
        $parent = (int) $this->text('pertenece');
        if ($code === null) {
            return $this->recorder()->create($this->text('nombre'), $parent, $this->audit());
        }
        $this->recorder()->update($code, $this->text('nombre'), $parent, $this->audit());

        return $code;
    }

    protected function changeStatus(string $code, bool $active): void
    {
        $this->recorder()->changeStatus($code, $active, $this->audit());
    }

    private function repository(): DependenciaRepository
    {
        return new DependenciaRepository(Database::connection());
    }

    private function recorder(): DependenciaRecorder
    {
        return new DependenciaRecorder(Database::mysqli());
    }
}
