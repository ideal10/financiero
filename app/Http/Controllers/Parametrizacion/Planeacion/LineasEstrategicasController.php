<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Database;
use Modules\Planeacion\LineasEstrategicas\FiltrosLineas;
use Modules\Planeacion\LineasEstrategicas\LineaEstrategica;
use Modules\Planeacion\LineasEstrategicas\LineasEstrategicasRecorder;
use Modules\Planeacion\LineasEstrategicas\LineasEstrategicasRepository;

/**
 * Parametrización > Planeación > Líneas estratégicas: buscar, crear y ver. La lógica está
 * en Modules\Planeacion (ver docs/es/planeacion/lineas-estrategicas.md).
 * Permisos: r para buscar y ver, w para crear, u para editar y d para inactivar y reactivar.
 */
class LineasEstrategicasController extends PantallaPlaneacionController
{
    protected const string RUTA = 'parametrizacion/planeacion/lineas-estrategicas';

    protected const string TITULO = 'Líneas estratégicas';

    protected const string VISTAS = 'LineasEstrategicas/lineas-estrategicas';

    protected const string SCRIPT = 'lineas_estrategicas.js';

    /** Lo que se puede elegir al crear y en los filtros. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => ['planes' => $this->repository()->planes(), 'prioridades' => LineaEstrategica::PRIORIDADES]]);
    }

    /** POST los filtros de FiltrosLineas. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => $this->repository()->buscar(FiltrosLineas::fromInput($_POST))]);
    }

    /** POST id: el registro, sus vecinos, lo que se puede elegir y dónde se usa. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = $this->id();
        $repository = $this->repository();
        $registro = $repository->encontrar($id);
        if ($registro === null) {
            $this->respond(['status' => false, 'msg' => 'La línea estratégica no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $registro->toArray(),
            'vecinos' => $repository->vecinos($id),
            'opciones' => ['planes' => $repository->planes($registro->planId), 'prioridades' => LineaEstrategica::PRIORIDADES],
            'fijo' => $repository->motivoPlanFijo($id),
            'usos' => $repository->planesIndicativos($id),
        ]]);
    }

    /** POST id (0 para crear) y los campos de LineaEstrategica::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $datos = LineaEstrategica::fromInput($_POST);
            if ($id === 0) {
                return ['msg' => 'Línea estratégica creada.', 'id' => $this->recorder()->crear($datos, $this->audit(), self::TITULO.': crear')];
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

            return ['msg' => $activar ? 'Línea estratégica reactivada.' : 'Línea estratégica inactivada.'];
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

    private function repository(): LineasEstrategicasRepository
    {
        return new LineasEstrategicasRepository(Database::connection());
    }

    private function recorder(): LineasEstrategicasRecorder
    {
        return new LineasEstrategicasRecorder(Database::connection(), $this->repository());
    }
}
