<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\ProgramacionContable\ActivoRecorder;
use Modules\Contabilidad\ProgramacionContable\ActivosContables;
use Modules\Contabilidad\ProgramacionContable\MenuProgramacion;
use Modules\Contabilidad\ProgramacionContable\TipoActivo;

/**
 * Programación contable > las cuentas de los activos fijos en su creación, su
 * depreciación y su deterioro: buscar, crear y ver, la misma pantalla para las
 * tres (`{tipo}` en la ruta). La lógica está en
 * Modules\Contabilidad\ProgramacionContable (docs/es/contabilidad/programacion-contable.md).
 * Permisos, los del menú: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
final class ActivosContablesController extends ParametroContableController
{
    protected const string RUTA = MenuProgramacion::RUTA.'/activos';

    protected const string TITULO = 'Cuentas de activos fijos';

    protected const string UNO = 'cuentas de un tipo de activo';

    protected const string SCRIPT = 'ActivosContables';

    protected const string ATRAS = '../../menu';

    private TipoActivo $tipo = TipoActivo::Creacion;

    /** @param  string  $tipo  TipoActivo; la ruta solo deja pasar los que existen, igual en las demás */
    public function buscar(string $tipo = ''): void
    {
        $this->escoger($tipo);
        parent::buscar();
    }

    public function crear(string $tipo = ''): void
    {
        $this->escoger($tipo);
        parent::crear();
    }

    public function ver(string $tipo = '', string $consecutivo = ''): void
    {
        $this->escoger($tipo);
        parent::ver($consecutivo);
    }

    public function getDatosIniciales(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->activos()->opciones()]);
    }

    /** POST texto (nombre o comienzo del código) y estado (S, N o vacío). */
    public function getBuscar(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $this->responderFilas(fn (string $estado): array => $this->activos()->buscar($this->texto('texto'), $estado));
    }

    /** POST id: el registro con sus cuentas y sus vecinos. */
    public function getDatos(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction('r');

        $registro = $this->activos()->formulario($this->id());
        if ($registro === null) {
            $this->respond(['status' => false, 'msg' => 'El registro no existe.']);
        }

        $this->respond(['status' => true, 'data' => [
            'registro' => $registro,
            'vecinos' => $this->activos()->vecinos($this->id()),
            'opciones' => $this->activos()->opciones(),
            'fijo' => '',
            'usos' => null,
        ]]);
    }

    /** POST buscar: las cuentas auxiliares activas. */
    public function cuentas(string $tipo = ''): void
    {
        $this->requireAction('r');

        $this->buscarCuentas(true);
    }

    /** POST id (vacío para crear) y los campos de ActivoRecorder::crear(). */
    public function guardar(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $id = $this->id();
        $this->requireAction($id === 0 ? 'w' : 'u');

        $this->store(function () use ($id): array {
            if ($id === 0) {
                $nuevo = $this->recorder()->crear($_POST, $this->audit());

                return ['msg' => "Creado el registro {$nuevo}.", 'id' => $nuevo];
            }

            return ['msg' => $this->recorder()->editar($id, $_POST, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $id];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(string $tipo = ''): void
    {
        $this->escoger($tipo);
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->id(), $activar, $this->audit());

            return ['msg' => $activar ? 'Registro reactivado.' : 'Registro inactivado.'];
        });
    }

    protected function opcion(): string
    {
        return MenuProgramacion::RUTA.'/menu';
    }

    protected function base(): string
    {
        return parent::base().'/'.$this->tipo->value;
    }

    protected function titulo(): string
    {
        return $this->tipo->nombre();
    }

    protected function pantalla(): array
    {
        $cuentas = $this->tipo->cuentas();

        return [
            'ruta' => self::RUTA.'/'.$this->tipo->value, 'tipo' => $this->tipo->nombre(), 'conDisposicion' => $this->tipo->conDisposicion(),
            'cuentas' => array_map(static fn (string $columna, string $nombre): array => ['key' => $columna, 'label' => $nombre], array_keys($cuentas), $cuentas),
        ];
    }

    protected function existe(int $id): bool
    {
        return $this->activos()->formulario($id) !== null;
    }

    protected function vecinos(int $id): array
    {
        return $this->activos()->vecinos($id);
    }

    private function escoger(string $ruta): void
    {
        $this->tipo = TipoActivo::fromRuta($ruta) ?? $this->tipo;
    }

    private function activos(): ActivosContables
    {
        return new ActivosContables(Database::connection(), $this->tipo);
    }

    private function recorder(): ActivoRecorder
    {
        return new ActivoRecorder(Database::connection(), $this->tipo);
    }
}
