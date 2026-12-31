<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CentroCostoSeccion;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Dependencias\CatalogoDependencias;

/**
 * Lee con qué sección presupuestal va cada centro de costo
 * (`centrocostos_seccionpresupuestal`). La sección se guarda como número y en
 * su catálogo es texto: aquí siempre va como está en el catálogo.
 */
final readonly class Uniones
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * En el orden en que se agregaron: varios procesos toman la primera. También
     * las de una sección o un centro que ya no existe.
     *
     * @return list<array{id: int, seccion: string, centro: string}>
     */
    public function todas(): array
    {
        $codigos = [];
        foreach ($this->secciones() as $seccion) {
            $codigos[(int) $seccion['codigo']] ??= $seccion['codigo'];
        }

        return $this->db->table('centrocostos_seccionpresupuestal')->orderBy('id')->get()
            ->map(static fn (object $fila): array => ['id' => (int) $fila->id, 'seccion' => $codigos[(int) $fila->id_sp] ?? (string) $fila->id_sp, 'centro' => (string) $fila->id_cc])->all();
    }

    /**
     * Cada sección una vez, aunque esté en varias vigencias.
     *
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    public function secciones(): array
    {
        return self::opciones($this->db->select('SELECT dep.id_seccion_presupuestal AS codigo, dep.nombre, dep.estado FROM '.CatalogoDependencias::UNA_POR_CODIGO.' dep ORDER BY dep.id_seccion_presupuestal'));
    }

    /**
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    public function centros(): array
    {
        return self::opciones($this->db->table('centrocosto')->orderBy('id_cc')->get(['id_cc AS codigo', 'nombre', 'estado']));
    }

    /**
     * @param  iterable<object>  $filas
     * @return list<array{codigo: string, nombre: string, activo: bool}>
     */
    private static function opciones(iterable $filas): array
    {
        $opciones = [];
        foreach ($filas as $fila) {
            $opciones[] = ['codigo' => (string) $fila->codigo, 'nombre' => trim((string) $fila->nombre), 'activo' => $fila->estado === 'S'];
        }

        return $opciones;
    }
}
