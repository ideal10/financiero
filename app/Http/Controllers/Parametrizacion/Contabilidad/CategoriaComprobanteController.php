<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parametrizacion\Contabilidad;

use App\Database;
use Modules\Contabilidad\CategoriaComprobante\CategoriaRecorder;
use Modules\Contabilidad\CategoriaComprobante\Categorias;
use Modules\Contabilidad\CodigoNumerico;

/**
 * Parametrización > Contabilidad > Categoria Comprobantes: buscar, crear y ver.
 * La lógica está en Modules\Contabilidad\CategoriaComprobante
 * (docs/es/contabilidad/parametros-categorias-comprobantes.md).
 * Permisos: r para buscar y ver, w para crear, u para editar, d para inactivar.
 */
final class CategoriaComprobanteController extends ParametroContableController
{
    protected const string RUTA = 'parametrizacion/contabilidad/categorias-comprobantes';

    protected const string TITULO = 'Categorías de comprobantes';

    protected const string UNO = 'categoría de comprobantes';

    protected const string SCRIPT = 'CategoriaComprobante';

    public function getDatosIniciales(): void
    {
        $this->requireAction('r');

        $this->respond(['status' => true, 'opciones' => []]);
    }

    /** POST texto (código o nombre) y estado (S, N o vacío). */
    public function getBuscar(): void
    {
        $this->requireAction('r');

        $this->responderFilas(fn (string $estado): array => $this->categorias()->buscar($this->texto('texto'), $estado));
    }

    /** POST id: la categoría, sus tipos de comprobante y sus vecinas. */
    public function getDatos(): void
    {
        $this->requireAction('r');

        $categoria = $this->categorias()->formulario($this->id());
        if ($categoria === null) {
            $this->respond(['status' => false, 'msg' => 'La categoría no existe.']);
        }

        $this->respond(['status' => true, 'data' => ['registro' => $categoria, 'vecinos' => $this->vecinos($this->id()), 'opciones' => [], 'fijo' => '', 'usos' => $this->categorias()->tiposDe($this->id())]]);
    }

    /** POST id (vacío para crear) y nombre. */
    public function guardar(): void
    {
        $isNuevo = $this->texto('id') === '';
        $this->requireAction($isNuevo ? 'w' : 'u');

        $this->store(function () use ($isNuevo): array {
            if ($isNuevo) {
                $id = $this->recorder()->crear($_POST, $this->audit());

                return ['msg' => "Creada la categoría {$id}.", 'id' => $id];
            }

            return ['msg' => $this->recorder()->editar($this->id(), $_POST, $this->audit()) ? 'Cambios guardados.' : 'No había cambios que guardar.', 'id' => $this->id()];
        });
    }

    /** POST id y activo (1 reactiva, 0 inactiva). */
    public function cambiarEstado(): void
    {
        $this->requireAction(self::PERMISO_ESTADO);

        $this->store(function (): array {
            $activar = $this->texto('activo') === '1';
            $this->recorder()->cambiarEstado($this->id(), $activar, $this->audit());

            return ['msg' => $activar ? 'Categoría reactivada.' : 'Categoría inactivada.'];
        });
    }

    protected function existe(int $id): bool
    {
        return $this->categorias()->formulario($id) !== null;
    }

    protected function vecinos(int $id): array
    {
        return array_map(intval(...), (new CodigoNumerico(Database::connection(), 'categoria_compro', 'id'))->vecinos($id));
    }

    private function categorias(): Categorias
    {
        return new Categorias(Database::connection());
    }

    private function recorder(): CategoriaRecorder
    {
        return new CategoriaRecorder(Database::connection());
    }
}
