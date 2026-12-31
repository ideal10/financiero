<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\CentroCosto\CentroCosto;
use Modules\Contabilidad\CentroCosto\CentroCostoRecorder;
use Modules\Contabilidad\CentroCosto\CentrosCosto;
use Modules\Contabilidad\CodigoNumerico;

/**
 * Parametrización > Contabilidad > Centro Costos: buscar, crear y ver. La lógica
 * está en Modules\Contabilidad\CentroCosto (docs/es/contabilidad/parametros-centro-costo.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
final class CentroCostoController extends ParametroContableController
{
    protected const string RUTA = 'parametrizacion/contabilidad/centro-costo';

    protected const string TITULO = 'Centros de costo';

    protected const string UNO = 'centro de costo';

    protected const string SCRIPT = 'CentroCosto';

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => []]);
    }

    /** POST texto (código o nombre), estado y tipo (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->responderFilas(fn (string $estado): array => (new CentrosCosto(Database::connection()))->buscar($this->texto('texto'), $estado, $this->texto('tipo')));
    }

    /** POST id: el centro y sus vecinos. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $centro = (new CentrosCosto(Database::connection()))->formulario($this->codigo());
        if ($centro === null) {
            $this->respond(['status' => false, 'msg' => 'El centro de costo no existe.']);
        }

        $this->respond(['status' => true, 'data' => ['registro' => $centro, 'vecinos' => $this->codigos()->vecinos($this->id()), 'opciones' => [], 'fijo' => '', 'usos' => null]]);
    }

    /** POST buscar: las auxiliares de patrimonio. */
    public function cuentas(): void
    {
        $this->requireAction('r');

        $this->buscarCuentas(true, '3');
    }

    /** POST id (vacío para crear), codigo (solo al crear) y los campos de CentroCosto::fromInput(). */
    public function guardar(): void
    {
        $isNuevo = $this->texto('id') === '';
        $this->requireAction($isNuevo ? 'w' : 'u');

        $this->store(function () use ($isNuevo): array {
            if ($isNuevo) {
                $codigo = CentroCosto::codigo($_POST);
                $this->recorder()->crear($codigo, CentroCosto::fromInput($_POST), $this->audit());

                return ['msg' => "Creado el centro de costo {$codigo}.", 'id' => (int) $codigo];
            }

            return ['msg' => $this->recorder()->editar($this->codigo(), CentroCosto::fromInput($_POST), $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $this->id()];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->codigo(), $activar, $this->audit());

            return ['msg' => $activar ? 'Centro de costo reactivado.' : 'Centro de costo inactivado.'];
        });
    }

    protected function existe(int $id): bool
    {
        return $this->codigos()->codigo($id) !== null;
    }

    protected function vecinos(int $id): array
    {
        return array_map(intval(...), $this->codigos()->vecinos($id));
    }

    /** El código del centro de la petición; vacío, que no existe, si no lo hay. */
    private function codigo(): string
    {
        return $this->codigos()->codigo($this->id()) ?? '';
    }

    private function codigos(): CodigoNumerico
    {
        return new CodigoNumerico(Database::connection(), 'centrocosto', 'id_cc');
    }

    private function recorder(): CentroCostoRecorder
    {
        return new CentroCostoRecorder(Database::connection());
    }
}
