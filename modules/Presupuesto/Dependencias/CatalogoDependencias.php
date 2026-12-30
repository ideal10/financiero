<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Dependencias;

use Illuminate\Database\Connection;

/**
 * Cómo se leen las dependencias desde las demás pantallas.
 *
 * `pptoseccion_presupuestal` tiene una fila por código y vigencia, pero lo que
 * la usa guarda solo el código: unirla o listarla sin más repite renglones y
 * opciones desde que un código existe en dos vigencias. Aquí cada código sale
 * una vez.
 */
final readonly class CatalogoDependencias
{
    /**
     * Subconsulta con las columnas de `pptoseccion_presupuestal` y una fila por
     * código: la activa y, entre varias, la de la vigencia más reciente. Va en
     * un FROM o un JOIN en lugar de la tabla, con su alias.
     */
    public const string UNA_POR_CODIGO = "(SELECT dep_u.* FROM pptoseccion_presupuestal dep_u WHERE dep_u.id = (
        SELECT dep_o.id FROM pptoseccion_presupuestal dep_o WHERE dep_o.id_seccion_presupuestal = dep_u.id_seccion_presupuestal
        ORDER BY dep_o.estado = 'S' DESC, dep_o.vigencia DESC, dep_o.id DESC LIMIT 1))";

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las dependencias activas de cualquier vigencia, cada código una vez y
     * por código.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function activas(): array
    {
        return $this->lista('dep.id_seccion_presupuestal');
    }

    /**
     * Las mismas, en el orden en que se creó cada código: así las muestran las
     * pantallas que las listaban por id.
     *
     * @return list<array{codigo: string, nombre: string}>
     */
    public function activasPorCreacion(): array
    {
        return $this->lista('(SELECT MIN(dep_c.id) FROM pptoseccion_presupuestal dep_c WHERE dep_c.id_seccion_presupuestal = dep.id_seccion_presupuestal)');
    }

    /**
     * Todas las dependencias por código, también las inactivas y las de otras
     * vigencias, para nombrar valores ya guardados: la fila de la vigencia
     * pedida y, si no hay, la activa más reciente o la última.
     *
     * @return array<array-key, array{codigo: string, nombre: string, unidad: string}>
     */
    public function paraVigencia(string $vigencia): array
    {
        $dependencias = [];
        foreach ($this->db->select("SELECT id_seccion_presupuestal AS codigo, nombre, id_unidad_ejecutora AS unidad FROM pptoseccion_presupuestal
            ORDER BY (vigencia = ?) DESC, (estado = 'S') DESC, vigencia DESC, id DESC", [$vigencia]) as $fila) {
            $dependencias[(string) $fila->codigo] ??= ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre, 'unidad' => (string) $fila->unidad];
        }

        return $dependencias;
    }

    /**
     * @return list<array{codigo: string, nombre: string}>
     */
    private function lista(string $orden): array
    {
        return array_map(
            static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre],
            $this->db->select('SELECT dep.id_seccion_presupuestal AS codigo, dep.nombre FROM '.self::UNA_POR_CODIGO." dep WHERE dep.estado = 'S' ORDER BY {$orden}"),
        );
    }
}
