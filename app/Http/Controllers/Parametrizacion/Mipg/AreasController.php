<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\Areas\AreaRecorder;
use Modules\Mipg\Areas\AreaRepository;

/**
 * Parametrización › MIPG › Áreas. Replaces mipg-areas_buscar.php,
 * mipg-areas_crear.php and mipg-areas_editar.php, which were deleted.
 */
class AreasController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/areas/buscar';

    protected const string LEGACY_OPTION = 'mipg-areas_buscar';

    protected const string TITLE = 'Áreas';

    protected const string NAME = 'areas';

    protected const array COLUMNS = ['Nombre' => 'name'];

    protected function all(): array
    {
        return $this->repository()->all();
    }

    protected function find(string $code): ?array
    {
        return $this->repository()->find($code);
    }

    protected function save(?string $code): string
    {
        if ($code === null) {
            return $this->recorder()->create($this->text('nombre'), $this->audit());
        }
        $this->recorder()->update($code, $this->text('nombre'), $this->audit());

        return $code;
    }

    protected function changeStatus(string $code, bool $active): void
    {
        $this->recorder()->changeStatus($code, $active, $this->audit());
    }

    private function repository(): AreaRepository
    {
        return new AreaRepository(Database::connection());
    }

    private function recorder(): AreaRecorder
    {
        return new AreaRecorder(Database::mysqli());
    }
}
