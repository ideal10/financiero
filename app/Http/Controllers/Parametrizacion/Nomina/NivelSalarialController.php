<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\NivelSalarial\NivelSalarial;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRecorder;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\Norma\ConceptoNorma;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;

/**
 * Parametrización > Nómina > Nivel salarial: buscar, crear y ver. La lógica está en
 * Modules\GestionHumana\NivelSalarial (ver docs/es/gestion-humana/nivel-salarial.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
class NivelSalarialController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string RUTA = 'parametrizacion/nomina/nivel-salarial';

    protected const string TITULO = 'Nivel salarial';

    protected const string VISTAS = 'NivelSalarial/nivel-salarial';

    protected const string SCRIPT = 'nivel_salarial.js';

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST vigencia (el año del salario), texto (código o nombre) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $vigencia = $this->texto('vigencia');
        if (preg_match('/^20\d{2}$/', $vigencia) !== 1) {
            $this->respond(['status' => false, 'msg' => 'Escriba el año con cuatro cifras.']);
        }
        $filas = $this->repository()->buscar((int) $vigencia, $this->texto('texto'), $this->texto('estado'));
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1]]);
    }

    /** POST id: el nivel con su salario por año, sus vecinos y los cargos que lo tienen. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $nivel = $this->repository()->encontrar($this->id());
        if ($nivel === null) {
            $this->respond(['status' => false, 'msg' => 'El nivel salarial no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $nivel->toArray(),
            'vecinos' => $this->vecinos($this->id()),
            'opciones' => $this->opciones(),
            'fijo' => '',
            'usos' => $this->repository()->cargos($this->id()),
        ]]);
    }

    /** POST id (0 para crear) y los campos de NivelSalarial::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $nivel = NivelSalarial::fromInput($_POST);
            if ($id === 0) {
                $nuevo = $this->recorder()->crear($nivel, $this->audit());

                return ['msg' => "Creado el nivel salarial {$nuevo}.", 'id' => $nuevo];
            }

            return ['msg' => $this->recorder()->editar($id, $nivel, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->id(), $activar, $this->audit());

            return ['msg' => $activar ? 'Nivel reactivado.' : 'Nivel inactivado.'];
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

        return ['normas' => (new NormaRepository($db))->catalogo(ConceptoNorma::NivelSalarial)];
    }

    private function repository(): NivelSalarialRepository
    {
        return new NivelSalarialRepository(Database::connection());
    }

    private function recorder(): NivelSalarialRecorder
    {
        return new NivelSalarialRecorder(Database::connection());
    }
}
