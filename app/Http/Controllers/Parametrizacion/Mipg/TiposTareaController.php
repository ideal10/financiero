<?php

namespace App\Http\Controllers\Parametrizacion\Mipg;

use App\Database;
use Modules\Mipg\AtencionCiudadano\RadicacionCatalog;
use Modules\Mipg\TiposTarea\TipoTareaForm;
use Modules\Mipg\TiposTarea\TipoTareaRecorder;
use Modules\Mipg\TiposTarea\TipoTareaRepository;

/**
 * Parametrización › MIPG › Tipos de Tareas. Replaces
 * plan-tipotareabuscar.php, plan-tipotareasas.php and
 * plan-tipotareaseditar.php, which were deleted.
 */
class TiposTareaController extends ParametroMipgController
{
    protected const string OPTION = 'parametrizacion/mipg/tipos-tarea/buscar';

    protected const string LEGACY_OPTION = 'plan-tipotareabuscar';

    protected const string TITLE = 'Tipos de Tareas';

    protected const string NAME = 'tipos_tarea';

    protected const array COLUMNS = ['Nombre' => 'name', 'Descripción' => 'description', 'Plazo' => 'term', 'Pide archivo' => 'file_label', 'Clase de PQRSDF' => 'classification_label'];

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
        return ['clases' => RadicacionCatalog::CLASSIFICATIONS, 'tipos_dias' => TipoTareaForm::DAY_TYPES];
    }

    protected function save(?string $code): string
    {
        $form = TipoTareaForm::fromInput($_POST);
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

    private function repository(): TipoTareaRepository
    {
        return new TipoTareaRepository(Database::connection());
    }

    private function recorder(): TipoTareaRecorder
    {
        return new TipoTareaRecorder(Database::mysqli());
    }
}
