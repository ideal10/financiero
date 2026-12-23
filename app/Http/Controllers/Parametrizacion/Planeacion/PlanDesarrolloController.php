<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Database;
use Modules\Planeacion\PlanDesarrollo\FiltrosPlanes;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrollo;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrolloRecorder;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrolloRepository;

/**
 * Parametrización > Planeación > Plan de desarrollo: buscar, crear y ver. La lógica está
 * en Modules\Planeacion (ver docs/es/planeacion/plan-desarrollo.md).
 * Permisos: r para buscar y ver, w para crear, u para editar y d para inactivar y reactivar.
 */
class PlanDesarrolloController extends PantallaPlaneacionController
{
    protected const string RUTA = 'parametrizacion/planeacion/plan-desarrollo';

    protected const string TITULO = 'Plan de desarrollo territorial';

    protected const string VISTAS = 'PlanDesarrollo/plan-desarrollo';

    protected const string SCRIPT = 'plan_desarrollo.js';

    /** Lo que se puede elegir al crear y en los filtros. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => ['periodos' => $this->repository()->periodos(), 'representante' => $this->repository()->representante()]]);
    }

    /** POST los filtros de FiltrosPlanes. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => $this->repository()->buscar(FiltrosPlanes::fromInput($_POST))]);
    }

    /** POST id: el registro, sus vecinos, lo que se puede elegir y dónde se usa. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = $this->id();
        $repository = $this->repository();
        $registro = $repository->encontrar($id);
        if ($registro === null) {
            $this->respond(['status' => false, 'msg' => 'El plan de desarrollo no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $registro->toArray(),
            'vecinos' => $repository->vecinos($id),
            'opciones' => ['periodos' => $repository->periodos($registro->periodoId)],
            'fijo' => $repository->motivoPeriodoFijo($id),
            'usos' => $repository->resumen($id),
        ]]);
    }

    /** POST id (0 para crear) y los campos de PlanDesarrollo::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $datos = PlanDesarrollo::fromInput($_POST);
            if ($id === 0) {
                return ['msg' => 'Plan de desarrollo creado.', 'id' => $this->recorder()->crear($datos, $this->audit(), self::TITULO.': crear')];
            }
            $guardado = $this->recorder()->editar($id, $datos, $this->audit(), self::TITULO.': editar');

            return ['msg' => $guardado ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = ($_POST['activo'] ?? '') === '1';
            if ($activar) {
                $this->recorder()->reactivar($this->id(), $this->audit(), self::TITULO.': reactivar');
            } else {
                $this->recorder()->inactivar($this->id(), $this->audit(), self::TITULO.': inactivar');
            }

            return ['msg' => $activar ? 'Plan de desarrollo reactivado.' : 'Plan de desarrollo inactivado.'];
        });
    }

    protected function existe(int $id): bool
    {
        return $this->repository()->encontrar($id) !== null;
    }

    protected function vecinos(int $id): array
    {
        return $this->repository()->vecinos($id);
    }

    private function repository(): PlanDesarrolloRepository
    {
        return new PlanDesarrolloRepository(Database::connection());
    }

    private function recorder(): PlanDesarrolloRecorder
    {
        return new PlanDesarrolloRecorder(Database::connection(), $this->repository());
    }
}
