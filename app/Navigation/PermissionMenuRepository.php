<?php

declare(strict_types=1);

namespace App\Navigation;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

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
    public function __construct(private readonly Connection $db)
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
        $modules = $this->strings(
            $this->db->table('modulos')
                ->select('id_modulo as id', 'nombre', 'img', 'descripcion', 'libre as ruta_temp')
                ->where('estado', 1)
                ->orderBy('nombre')
        );

        return [
            'modules' => $modules,
            'modulesWithRole' => array_column(
                $this->strings($this->db->table('modulo_rol')->select('id_modulo')->distinct()->where('id_rol', $roleId)),
                'id_modulo'
            ),
            'levels' => array_merge([], ...array_map(
                fn (array $module): array => $this->strings(
                    $this->db->table('niveles')
                        ->select('id_nivel as id', 'id_modulo', 'nombre', 'orden')
                        ->where('id_modulo', (string) $module['id'])
                        ->where(static fn (Builder $query): Builder => $query->where('estado', 1)->orWhere('estado', 'S'))
                        ->orderBy('orden')
                ),
                $modules
            )),
            'levelPermissions' => $this->strings(
                $this->db->table('modulos_niveles_permisos')
                    ->select('nivel_id', 'usuario_id', 'r', 'w', 'u', 'd')
                    ->where('rol_id', $roleId)
                    ->orderBy('id')
            ),
            'sections' => $this->strings(
                $this->db->table('opciones')
                    ->select('id_opcion as id', 'nom_opcion as nombre', 'menu_principal', 'modulo', 'orden')
                    ->where('estado', 1)
                    ->where('tipo', 2)
                    ->orderBy('menu_principal')
                    ->orderBy('modulo')
                    ->orderBy('nom_opcion')
                    ->orderBy('id_opcion')
            ),
            'sectionPermissions' => $this->strings(
                $this->db->table('modulos_secciones_permisos')
                    ->select('seccion_id', 'usuario_id', 'r', 'w', 'u', 'd')
                    ->where('rol_id', $roleId)
                    ->orderBy('id')
            ),
            'options' => $this->strings(
                $this->db->table('opciones')
                    ->select('*', 'nom_opcion as nombre', 'ruta_opcion as ruta', 'id_opcion as id')
                    ->where('estado', 1)
                    ->where('tipo', 1)
                    ->orderBy('nom_opcion')
                    ->orderBy('id_opcion')
            ),
            'optionPermissions' => $this->strings(
                $this->db->table('rol_priv')
                    ->select('id_opcion', 'usuario_id', 'r', 'w', 'u', 'd')
                    ->where('id_rol', $roleId)
                    ->orderBy('id_rolpriv')
            ),
        ];
    }

    /**
     * @return list<array<string, ?string>>
     */
    private function strings(Builder $query): array
    {
        return $query->get()
            ->map(static fn (object $row): array => array_map(
                static fn (mixed $value): ?string => $value === null ? null : (string) $value,
                (array) $row
            ))
            ->all();
    }
}
