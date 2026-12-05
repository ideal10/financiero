<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Query;
use mysqli;

/**
 * Reads in a few queries every row getPermisos() and getPermisosLegacy()
 * read one module, level, section and option at a time. Values come back as
 * strings (null stays null), as the legacy connections returned them. Rows
 * keep the order the per-item queries gave: their ORDER BY, then the primary
 * key, which is also the row a LIMIT-less lookup returned first. The levels
 * are still read one module at a time: their ORDER BY orden has ties that
 * the server sorts in no reproducible order, and the menu shows them so.
 */
final class PermissionMenuRepository
{
    public function __construct(private readonly mysqli $connection)
    {
    }

    /**
     * The menu rows of the role $roleId.
     *
     * @return array{
     *     modules: list<array<string, ?string>>,
     *     modulesWithRole: list<string>,
     *     levels: list<array<string, ?string>>,
     *     levelPermissions: list<array<string, ?string>>,
     *     sections: list<array<string, ?string>>,
     *     sectionPermissions: list<array<string, ?string>>,
     *     options: list<array<string, ?string>>,
     *     optionPermissions: list<array<string, ?string>>
     * }
     */
    public function rows(string $roleId): array
    {
        $modules = $this->select(
            'SELECT id_modulo as id,nombre,img,descripcion, libre as ruta_temp FROM modulos WHERE estado = 1 ORDER BY nombre'
        );

        return [
            'modules' => $modules,
            'modulesWithRole' => array_column(
                $this->select('SELECT DISTINCT id_modulo FROM modulo_rol WHERE id_rol = ?', [$roleId]),
                'id_modulo'
            ),
            'levels' => array_merge([], ...array_map(
                fn (array $module): array => $this->select(
                    "SELECT id_nivel as id,id_modulo,nombre,orden FROM niveles WHERE id_modulo = ? AND (estado = 1 OR estado = 'S') ORDER BY orden",
                    [(string) $module['id']]
                ),
                $modules
            )),
            'levelPermissions' => $this->select(
                'SELECT nivel_id, usuario_id, r, w, u, d FROM modulos_niveles_permisos WHERE rol_id = ? ORDER BY id',
                [$roleId]
            ),
            'sections' => $this->select(
                'SELECT id_opcion as id, nom_opcion as nombre, menu_principal, modulo FROM opciones WHERE estado = 1 AND tipo = 2 ORDER BY menu_principal, modulo, nom_opcion, id_opcion'
            ),
            'sectionPermissions' => $this->select(
                'SELECT seccion_id, usuario_id, r, w, u, d FROM modulos_secciones_permisos WHERE rol_id = ? ORDER BY id',
                [$roleId]
            ),
            'options' => $this->select(
                'SELECT *,nom_opcion as nombre,ruta_opcion as ruta, id_opcion as id FROM opciones WHERE estado = 1 AND tipo = 1 ORDER BY nom_opcion, id_opcion'
            ),
            'optionPermissions' => $this->select(
                'SELECT id_opcion, usuario_id, r, w, u, d FROM rol_priv WHERE id_rol = ? ORDER BY id_rolpriv',
                [$roleId]
            ),
        ];
    }

    /**
     * @param  list<string>  $parameters
     * @return list<array<string, ?string>>
     */
    private function select(string $sql, array $parameters = []): array
    {
        return array_map(
            static fn (array $row): array => array_map(
                static fn (mixed $value): ?string => $value === null ? null : (string) $value,
                $row
            ),
            Query::select($this->connection, $sql, $parameters)
        );
    }
}
