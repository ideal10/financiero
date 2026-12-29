<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;
use Modules\GestionHumana\PeriodoPago\PeriodoPago;
use Modules\GestionHumana\PeriodoPago\PeriodoPagoRecorder;
use Modules\GestionHumana\PeriodoPago\PeriodoPagoRepository;

/**
 * Parametrización > Nómina > Periodos: cada cuántos días se paga un contrato. La
 * lógica está en Modules\GestionHumana\PeriodoPago (ver
 * docs/es/gestion-humana/periodos.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
class PeriodosController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/periodos';

    protected const string TITULO = 'Periodos';

    protected const string VISTAS = 'Periodos/periodos';

    protected const string SCRIPT = 'periodos.js';

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST texto (nombre o días) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $filas = $this->repository()->buscar($this->texto('texto'), $this->texto('estado'));
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1]]);
    }

    /** POST id: el periodo, sus vecinos y quién lo usa. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $periodo = $this->repository()->encontrar($this->id());
        if ($periodo === null) {
            $this->respond(['status' => false, 'msg' => 'El periodo no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $periodo->toArray(),
            'vecinos' => $this->vecinos($this->id()),
            'opciones' => $this->opciones(),
            'fijo' => '',
            'usos' => $this->repository()->uso($this->id()),
        ]]);
    }

    /** POST id (0 para crear) y los campos de PeriodoPago::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $periodo = PeriodoPago::fromInput($_POST);
            if ($id === 0) {
                return ['msg' => 'Creado.', 'id' => $this->recorder()->crear($periodo, $this->audit())];
            }

            return ['msg' => $this->recorder()->editar($id, $periodo, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(static::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->id(), $activar, $this->audit());

            return ['msg' => $activar ? 'Reactivado.' : 'Inactivado.'];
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

    /**
     * @return array<string, mixed>
     */
    private function opciones(): array
    {
        $db = Database::connection();
        CopiaNormas::fromEnv($db)->actualizar($_SESSION, time());

        return ['normas' => (new NormaRepository($db))->catalogo(ConceptoNorma::PeriodoPago)];
    }

    private function repository(): PeriodoPagoRepository
    {
        return new PeriodoPagoRepository(Database::connection());
    }

    private function recorder(): PeriodoPagoRecorder
    {
        return new PeriodoPagoRecorder(Database::connection());
    }
}
