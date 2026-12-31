<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\CuentaSearch;
use Modules\Contabilidad\ParametroDestino\Destino;
use Modules\Contabilidad\ParametroDestino\DestinoRecorder;
use Modules\Contabilidad\ParametroDestino\DestinoRepository;
use Modules\Contabilidad\ParametroDestino\ListaDestinos;

/**
 * Parametrización > Contabilidad > Destino de compra: buscar, crear y ver. Tiene
 * dos listas, cada una con sus rutas y la misma opción del menú: esta y la de
 * DestinoSalidaAlmacenController. La lógica está en
 * Modules\Contabilidad\ParametroDestino (docs/es/contabilidad/parametros-destino-compra.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
class DestinoCompraController extends ParametroContableController
{
    protected const string RUTA = 'parametrizacion/contabilidad/destino-compra';

    protected const string TITULO = 'Destinos de compra';

    protected const string UNO = 'destino de compra';

    protected const string SCRIPT = 'DestinoCompra';

    protected const ListaDestinos LISTA = ListaDestinos::Compra;

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => []]);
    }

    /** POST texto (código o nombre) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->responderFilas(fn (string $estado): array => $this->repository()->buscar($this->texto('texto'), $estado));
    }

    /** POST id: el destino con sus cuentas y sus vecinos. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $codigo = $this->repository()->codigo($this->id());
        $destino = $codigo === null ? null : $this->repository()->encontrar($codigo);
        if ($destino === null) {
            $this->respond(['status' => false, 'msg' => 'El destino no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $this->repository()->formulario($codigo, $destino),
            'vecinos' => $this->repository()->vecinos($this->id()),
            'opciones' => [],
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    /** POST buscar y desde (opcional): las cuentas del plan que tienen auxiliares, y ellas, de esa cuenta en adelante. */
    public function cuentas(): void
    {
        $this->requireAction('r');

        $desde = $this->texto('desde');
        $cuentas = array_values(array_filter(
            (new CuentaSearch(Database::connection()))->searchAuxiliaryWithParents($this->texto('buscar')),
            static fn (array $cuenta): bool => strcmp($cuenta['code'], $desde) >= 0,
        ));
        $this->responderCuentas($cuentas);
    }

    /** POST id (vacío para crear: el 0 es el destino 00) y los campos de Destino::fromInput(). */
    public function guardar(): void
    {
        $isNuevo = $this->texto('id') === '';
        $this->requireAction($isNuevo ? 'w' : 'u');

        $this->store(function () use ($isNuevo): array {
            $destino = Destino::fromInput($_POST, static::LISTA);
            if ($isNuevo) {
                $codigo = $this->recorder()->crear($destino, $this->audit());

                return ['msg' => "Creado el destino {$codigo}.", 'id' => (int) $codigo];
            }

            return ['msg' => $this->recorder()->editar($this->codigo(), $destino, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $this->id()];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->codigo(), $activar, $this->audit());

            return ['msg' => $activar ? 'Destino reactivado.' : 'Destino inactivado.'];
        });
    }

    protected function opcion(): string
    {
        return self::RUTA.'/buscar';
    }

    protected function pantalla(): array
    {
        return ['ruta' => static::RUTA, 'conFecha' => static::LISTA->conFecha()];
    }

    protected function existe(int $id): bool
    {
        return $this->repository()->codigo($id) !== null;
    }

    protected function vecinos(int $id): array
    {
        return array_map(intval(...), $this->repository()->vecinos($id));
    }

    /** El código del destino de la petición; vacío, que no existe, si no lo hay. */
    private function codigo(): string
    {
        return $this->repository()->codigo($this->id()) ?? '';
    }

    private function repository(): DestinoRepository
    {
        return new DestinoRepository(Database::connection(), static::LISTA);
    }

    private function recorder(): DestinoRecorder
    {
        return new DestinoRecorder(Database::connection(), static::LISTA);
    }
}
