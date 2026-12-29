<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Nomina;

use App\Database;
use App\Http\Controllers\Parametrizacion\PantallaParametroController;
use Modules\GestionHumana\ListaNomina\ElementoLista;
use Modules\GestionHumana\ListaNomina\ListaNomina;
use Modules\GestionHumana\ListaNomina\ListaNominaRecorder;
use Modules\GestionHumana\ListaNomina\ListaNominaRepository;
use Modules\GestionHumana\Norma\CopiaNormas;
use Modules\GestionHumana\Norma\NormaRepository;

/**
 * Lo que comparten Horas mensuales y Periodos: buscar, crear y ver, con las mismas
 * vistas. La lógica está en Modules\GestionHumana\ListaNomina (ver
 * docs/es/gestion-humana/horas-y-periodos.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
abstract class ListaNominaController extends PantallaParametroController
{
    protected const string CARPETA = 'Nomina';

    protected const string VISTAS = 'ListaNomina/lista-nomina';

    protected const ListaNomina LISTA = ListaNomina::HorasMensuales;

    /** Lo que dicen las vistas de cada una. */
    protected const string AYUDA_BUSCAR = '';

    protected const string AYUDA_FORMULARIO = '';

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST texto (número o nombre) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $filas = $this->repository()->buscar($this->texto('texto'), $this->texto('estado'));
        $this->respond(['status' => true, 'data' => ['filas' => $filas, 'total' => count($filas), 'pagina' => 1, 'paginas' => 1]]);
    }

    /** POST id: el registro, sus vecinos y quién lo usa. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $elemento = $this->repository()->encontrar($this->id());
        if ($elemento === null) {
            $this->respond(['status' => false, 'msg' => 'El registro no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $elemento->toArray(),
            'vecinos' => $this->vecinos($this->id()),
            'opciones' => $this->opciones(),
            'fijo' => '',
            'usos' => $this->repository()->uso($this->id()),
        ]]);
    }

    /** POST id (0 para crear) y los campos de ElementoLista::fromInput(). */
    public function guardar(): void
    {
        $id = $this->id();
        $this->requireAction($id > 0 ? 'u' : 'w');

        $this->store(function () use ($id): array {
            $elemento = ElementoLista::fromInput(static::LISTA, $_POST);
            if ($id === 0) {
                return ['msg' => 'Creado.', 'id' => $this->recorder()->crear($elemento, $this->audit())];
            }

            return ['msg' => $this->recorder()->editar($id, $elemento, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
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

    protected function page(string $name, int $type, string $view, array $buttons, array $extra): void
    {
        parent::page($name, $type, $view, $buttons, $extra + [
            'lista' => static::LISTA,
            'ayuda_buscar' => static::AYUDA_BUSCAR,
            'ayuda_formulario' => static::AYUDA_FORMULARIO,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function opciones(): array
    {
        $db = Database::connection();
        CopiaNormas::fromEnv($db)->actualizar($_SESSION, time());

        return ['normas' => (new NormaRepository($db))->catalogo(static::LISTA->norma())];
    }

    private function repository(): ListaNominaRepository
    {
        return new ListaNominaRepository(Database::connection(), static::LISTA);
    }

    private function recorder(): ListaNominaRecorder
    {
        return new ListaNominaRecorder(Database::connection(), static::LISTA);
    }
}
