<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Planeacion;

use App\Database;
use Modules\Planeacion\PeriodosGobierno\FiltrosPeriodos;
use Modules\Planeacion\PeriodosGobierno\PeriodoGobierno;
use Modules\Planeacion\PeriodosGobierno\PeriodosGobiernoRecorder;
use Modules\Planeacion\PeriodosGobierno\PeriodosGobiernoRepository;

/**
 * Parametrización > Planeación > Periodos de gobierno: buscar, crear y ver. La lógica está
 * en Modules\Planeacion (ver docs/es/planeacion/periodos-gobierno.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, inactivar y reactivar.
 */
class PeriodosGobiernoController extends PantallaPlaneacionController
{
    protected const string RUTA = 'parametrizacion/planeacion/periodos-gobierno';

    protected const string TITULO = 'Periodos de gobierno';

    protected const string VISTAS = 'PeriodosGobierno/periodos-gobierno';

    protected const string SCRIPT = 'periodos_gobierno.js';

    protected const string PERMISO_ESTADO = 'u';

    /** Lo que se puede elegir al crear y en los filtros. */
    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => []]);
    }

    /** POST los filtros de FiltrosPeriodos. */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'data' => $this->repository()->buscar(FiltrosPeriodos::fromInput($_POST))]);
    }

    /** POST id: el registro, sus vecinos, lo que se puede elegir y dónde se usa. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $id = $this->id();
        $repository = $this->repository();
        $registro = $repository->encontrar($id);
        if ($registro === null) {
            $this->respond(['status' => false, 'msg' => 'El periodo de gobierno no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $registro->toArray(),
            'vecinos' => $repository->vecinos($id),
            'opciones' => [],
            'fijo' => $repository->motivoAniosFijos($id),
            'usos' => $repository->planes($id),
        ]]);
    }

    /** POST id (0 para crear) y los campos de PeriodoGobierno::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $datos = PeriodoGobierno::fromInput($_POST);
            if ($id === 0) {
                return ['msg' => 'Periodo de gobierno creado.', 'id' => $this->recorder()->crear($datos, $this->audit(), self::TITULO.': crear')];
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
            $this->recorder()->cambiarEstado($this->id(), $activar, $this->audit(), self::TITULO.': '.($activar ? 'reactivar' : 'inactivar'));

            return ['msg' => $activar ? 'Periodo de gobierno reactivado.' : 'Periodo de gobierno inactivado.'];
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

    private function repository(): PeriodosGobiernoRepository
    {
        return new PeriodosGobiernoRepository(Database::connection());
    }

    private function recorder(): PeriodosGobiernoRecorder
    {
        return new PeriodosGobiernoRecorder(Database::connection(), $this->repository());
    }
}
