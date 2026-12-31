<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNomina;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNominaForm;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNominaRecorder;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\ColumnaNominaRepository;
use Modules\Contabilidad\ExogenaTesoreria\ColumnasNomina\Variable;

/**
 * Exógena Tesorería > the 2276 columns (payroll types grouped under an
 * internal code): list, create, see and edit, activate and delete. Replaces
 * cont-columnasExogena2276{Buscar,Crear,Editar}.php.
 */
class ColumnasNominaController extends Controller
{
    use PantallaExogenaTesoreria;

    private const string PATH = 'columnas-2276';

    public function buscar(): void
    {
        $this->requirePermission('r');

        $this->searchScreen(self::PATH, 'columnas 2276', 'Columnas', back: self::SOURCES);
    }

    public function crear(): void
    {
        $this->requirePermission('w');

        $this->createScreen(self::PATH, 'columna 2276', 'Columnas');
    }

    public function ver(string $id): void
    {
        $this->requirePermission('r');

        $this->recordScreen(self::PATH, 'columna 2276', 'Columnas', (int) $id, true, isErasable: true);
    }

    public function getBusqueda(): void
    {
        $this->requirePermission('r', json: true);

        $columns = array_map(static fn (ColumnaNomina $column): array => [
            'id' => $column->id,
            'code' => $column->codigo,
            'name' => $column->nombre,
            'active' => $column->isActive,
            'anomalies' => [],
        ], $this->repository()->all());
        $this->respond(['status' => true, 'data' => $columns, 'puede_escribir' => $this->can('u')]);
    }

    /**
     * POST id (none in Crear): the column, its neighbors and the payroll types.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $repository = $this->repository();
        $variables = array_map(static fn (Variable $variable): array => $variable->toArray(), $repository->variables());
        $id = (int) self::text('id');
        if ($id === 0) {
            $this->respond(['status' => true, 'variables' => $variables]);
        }

        $column = $repository->find($id);
        if ($column === null) {
            $this->respond(['status' => false, 'msg' => 'La columna no existe.']);
        }
        $this->respond(['status' => true, 'variables' => $variables, 'columna' => $column->toArray(), 'vecinos' => $repository->neighbors($id)]);
    }

    /**
     * POST codigo, nombre, variables (see ColumnaNominaForm::fromInput()).
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(fn (): array => [
            'id' => $this->recorder()->create(ColumnaNominaForm::fromInput($_POST), $this->audit()),
            'msg' => 'Datos guardados correctamente.',
        ]);
    }

    public function actualizar(): void
    {
        $this->requirePermission('u', json: true);

        $id = (int) self::text('id');
        $this->save(function () use ($id): array {
            $this->recorder()->update($id, ColumnaNominaForm::fromInput($_POST), $this->audit());

            return ['id' => $id, 'msg' => 'Datos actualizados correctamente.'];
        });
    }

    /**
     * POST id, estado (S or N).
     */
    public function cambiarEstado(): void
    {
        $this->requirePermission('u', json: true);
        $input = $this->validate($_POST, ['id' => 'required|integer', 'estado' => 'required|in:S,N']);

        $this->save(function () use ($input): array {
            $this->recorder()->setActive((int) $input['id'], $input['estado'] === 'S', $this->audit());

            return ['msg' => 'Estado actualizado.'];
        });
    }

    /**
     * POST id.
     */
    public function eliminar(): void
    {
        $this->requirePermission('d', json: true);
        $input = $this->validate($_POST, ['id' => 'required|integer']);

        $this->save(function () use ($input): array {
            $this->recorder()->delete((int) $input['id'], $this->audit());

            return ['msg' => 'Columna eliminada.'];
        });
    }

    private function recorder(): ColumnaNominaRecorder
    {
        return new ColumnaNominaRecorder(Database::connection(), $this->repository());
    }

    private function repository(): ColumnaNominaRepository
    {
        return new ColumnaNominaRepository(Database::connection());
    }
}
