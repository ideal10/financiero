<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\CategoriaComprobante\Categorias;
use Modules\Contabilidad\CodigoNumerico;
use Modules\Contabilidad\TipoComprobante\TipoComprobante;
use Modules\Contabilidad\TipoComprobante\TipoComprobanteRecorder;
use Modules\Contabilidad\TipoComprobante\TiposComprobante;

/**
 * Parametrización > Contabilidad > Tipo Comprobantes: buscar, crear y ver. La
 * lógica está en Modules\Contabilidad\TipoComprobante
 * (docs/es/contabilidad/parametros-tipos-comprobantes.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
final class TipoComprobanteController extends ParametroContableController
{
    protected const string RUTA = 'parametrizacion/contabilidad/tipos-comprobantes';

    protected const string TITULO = 'Tipos de comprobante';

    protected const string UNO = 'tipo de comprobante';

    protected const string SCRIPT = 'TipoComprobante';

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => $this->opciones()]);
    }

    /** POST texto (código o nombre), estado, categoria y lista ("reversiones" o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->responderFilas(fn (string $estado): array => $this->tipos()->buscar($this->texto('texto'), $estado, $this->texto('categoria'), $this->texto('lista') === 'reversiones'));
    }

    /** POST id: el tipo y sus vecinos. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $tipo = $this->tipos()->formulario($this->codigo());
        if ($tipo === null) {
            $this->respond(['status' => false, 'msg' => 'El tipo de comprobante no existe.']);
        }

        $this->respond(['status' => true, 'data' => ['registro' => $tipo, 'vecinos' => $this->vecinos($this->id()), 'opciones' => $this->opciones(), 'fijo' => '', 'usos' => null]]);
    }

    /** POST id (vacío para crear), codigo (solo al crear) y los campos de TipoComprobante::fromInput(). */
    public function guardar(): void
    {
        $isNuevo = $this->texto('id') === '';
        $this->requireAction($isNuevo ? 'w' : 'u');

        $this->store(function () use ($isNuevo): array {
            if ($isNuevo) {
                $codigo = TipoComprobante::codigo($_POST);
                $this->recorder()->crear($codigo, TipoComprobante::fromInput($_POST, TipoComprobante::LARGO_NUEVO), $this->audit());

                return ['msg' => "Creado el tipo de comprobante {$codigo} y el que lo reversa.", 'id' => $codigo];
            }

            return ['msg' => $this->recorder()->editar($this->codigo(), TipoComprobante::fromInput($_POST), $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $this->id()];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->codigo(), $activar, $this->audit());

            return ['msg' => $activar ? 'Tipo de comprobante reactivado.' : 'Tipo de comprobante inactivado.'];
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

    /**
     * @return array{categorias: list<array{codigo: string, nombre: string, activo: bool}>}
     */
    private function opciones(): array
    {
        return ['categorias' => (new Categorias(Database::connection()))->opciones()];
    }

    /** El código del tipo de la petición; vacío, que no existe, si no lo hay. */
    private function codigo(): string
    {
        return $this->codigos()->codigo($this->id()) ?? '';
    }

    private function codigos(): CodigoNumerico
    {
        return new CodigoNumerico(Database::connection(), 'tipo_comprobante', 'codigo');
    }

    private function tipos(): TiposComprobante
    {
        return new TiposComprobante(Database::connection());
    }

    private function recorder(): TipoComprobanteRecorder
    {
        return new TipoComprobanteRecorder(Database::connection());
    }
}
