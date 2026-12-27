<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * The module menu and permissions a user keeps in the session
 * ($_SESSION['navegacion'], ['opciones'], ['opciones_permisos'] and
 * ['url_permisos']), built from the rows PermissionMenuRepository reads.
 *
 * It reproduces, key by key, the arrays getPermisos() (MVC screens) and
 * getPermisosLegacy() (legacy pages) built with one query per item. The two
 * differ in two places, kept as they were:
 * - getPermisos() gives a section the permissions of its options, and
 *   getPermisosLegacy() keeps the section's own, unless nobody has set
 *   them yet, as in a section added after the roles were saved;
 * - the summary flags of a level's sections ('secciones' r/w/u/d) come from
 *   its sections in getPermisos() and from its direct options in
 *   getPermisosLegacy().
 *
 * One difference is deliberate: a level with sections also shows when the
 * user may open one of its direct options. They looked only at the sections,
 * so adding one to a menu hid the whole menu from whoever had no access to it.
 */
final readonly class PermissionMenu
{
    private const array FLAGS = ['r', 'w', 'u', 'd'];

    private function __construct(private bool $forMvcScreens)
    {
    }

    /** The arrays getPermisos() built for the MVC screens. */
    public static function forMvcScreens(): self
    {
        return new self(true);
    }

    /** The arrays getPermisosLegacy() built for the legacy pages. */
    public static function forLegacyPages(): self
    {
        return new self(false);
    }

    /**
     * @param  array{
     *     modules: list<array<string, ?string>>,
     *     modulesWithRole: list<string>,
     *     levels: list<array<string, ?string>>,
     *     levelPermissions: list<array<string, ?string>>,
     *     sections: list<array<string, ?string>>,
     *     sectionPermissions: list<array<string, ?string>>,
     *     options: list<array<string, ?string>>,
     *     optionPermissions: list<array<string, ?string>>
     * }  $rows  from PermissionMenuRepository::rows()
     * @param  mixed  $userId  $_SESSION['id']
     * @param  bool  $isSuperUser  $_SESSION['id'] == 1: every level, section and option is allowed
     * @param  string  $appUrl  the app root links point at
     * @return array{
     *     navigation: list<array<string, mixed>>,
     *     options: list<array<string, mixed>>,
     *     optionPermissions: array<string, array<string, mixed>>,
     *     urlPermissions: array<string, array<string, mixed>>
     * }
     */
    public function build(array $rows, mixed $userId, bool $isSuperUser, string $appUrl): array
    {
        $modulesWithRole = array_fill_keys($rows['modulesWithRole'], true);
        $levelsByModule = self::groupBy($rows['levels'], static fn (array $row): string => (string) $row['id_modulo']);
        $sectionsByLevel = self::groupBy($rows['sections'], static fn (array $row): string => $row['menu_principal'].'|'.$row['modulo']);
        $sectionOptions = self::groupBy($rows['options'], static fn (array $row): string => $row['orden_sub_menu'].'|'.$row['modulo']);
        $levelOptions = self::groupBy(
            array_filter($rows['options'], static fn (array $row): bool => $row['orden_sub_menu'] === '0'),
            static fn (array $row): string => $row['niv_opcion'].'|'.$row['modulo']
        );
        $levelPermissions = self::permissions($rows['levelPermissions'], 'nivel_id', $userId);
        $sectionPermissions = self::permissions($rows['sectionPermissions'], 'seccion_id', $userId);
        $optionPermissions = self::permissions($rows['optionPermissions'], 'id_opcion', $userId);

        $sessionOptions = [];
        $permissionsByPath = [];
        $permissionsByUrl = [];
        $modules = [];

        foreach ($rows['modules'] as $module) {
            $module['etiqueta'] = str_replace(' ', '', (string) $module['nombre']);
            $module['ruta'] = str_replace(' ', '-', strtolower(self::withoutAccents((string) $module['nombre'])));
            $module['full_ruta'] = $appUrl.'/principal/modulo/'.$module['ruta'];
            if (isset($modulesWithRole[(string) $module['id']])) {
                /* Placed here, as the module_rol row placed them; the levels overwrite the values below. */
                foreach (self::FLAGS as $flag) {
                    $module[$flag] = false;
                }
            }

            $levels = [];
            foreach ($levelsByModule[(string) $module['id']] ?? [] as $level) {
                $level['etiqueta'] = str_replace(' ', '', (string) $level['nombre']);
                $level = self::withFlags($level, $levelPermissions[(string) $level['id']] ?? null, $isSuperUser);

                $sections = [];
                foreach ($sectionsByLevel[$level['id'].'|'.$module['id']] ?? [] as $section) {
                    $section = ['id' => $section['id'], 'nombre' => $section['nombre'], 'orden' => $section['orden']];
                    $section['etiqueta'] = str_replace(' ', '', (string) $section['nombre']);
                    $section = self::withFlags($section, $sectionPermissions[(string) $section['id']] ?? null, $isSuperUser);

                    $options = [];
                    foreach ($sectionOptions[$section['id'].'|'.$module['id']] ?? [] as $option) {
                        $option = $this->option($option, $module, $optionPermissions, $isSuperUser, $appUrl);
                        $permissionsByPath[$option['ruta']] = $option;
                        $permissionsByUrl[$option['url']] = $option;
                        $sessionOptions[] = $option;
                        $options[] = $option;
                    }

                    $section['opciones']['data'] = $options;
                    if ($this->forMvcScreens || ! isset($sectionPermissions[(string) $section['id']])) {
                        $section = self::withAnyOf($section, $options);
                    }
                    $sections[] = $section;
                }

                $options = [];
                foreach ($levelOptions[$level['id'].'|'.$module['id']] ?? [] as $option) {
                    $option = $this->option($option, $module, $optionPermissions, $isSuperUser, $appUrl);
                    $permissionsByPath[$option['ruta']] = $option;
                    $permissionsByUrl[$option['url']] = $option;
                    $sessionOptions[] = $option;
                    $options[] = $option;
                }

                $level['secciones']['data'] = $sections;
                $level['secciones'] = self::withAnyOf($level['secciones'], $this->forMvcScreens ? $sections : $options);
                $level['opciones']['data'] = $options;
                $level['opciones'] = self::withAnyOf($level['opciones'], $options);
                $level = self::withAnyOf($level, [...$sections, ...$options]);
                $levels[] = $level;
            }

            $module['niveles']['data'] = $levels;
            $module['niveles'] = self::withAnyOf($module['niveles'], $levels);
            foreach (self::FLAGS as $flag) {
                $module[$flag] = $module['niveles'][$flag];
            }

            $module['ruta_temp'] = str_replace('.php', '', (string) $module['ruta_temp']);
            $module['url'] = $appUrl.'/modulo/'.$module['ruta'];
            $module['url_temp'] = $appUrl.'/'.$module['ruta_temp'];
            $permissionsByUrl[$module['url']] = $module;
            $permissionsByUrl[$module['url_temp']] = $module;
            $permissionsByUrl[$module['full_ruta']] = $module;
            $modules[] = $module;
        }

        return [
            'navigation' => $modules,
            'options' => $sessionOptions,
            'optionPermissions' => $permissionsByPath,
            'urlPermissions' => $permissionsByUrl,
        ];
    }

    /**
     * replaceChar() / replaceCaracter() in the legacy helpers.
     */
    public static function withoutAccents(string $text): string
    {
        return str_replace(
            ['Á', 'À', 'Â', 'Ä', 'á', 'à', 'ä', 'â', 'ª', 'É', 'È', 'Ê', 'Ë', 'é', 'è', 'ë', 'ê', 'Í', 'Ì', 'Ï', 'Î', 'í', 'ì', 'ï', 'î', 'Ó', 'Ò', 'Ö', 'Ô', 'ó', 'ò', 'ö', 'ô', 'Ú', 'Ù', 'Û', 'Ü', 'ú', 'ù', 'ü', 'û', 'Ñ', 'ñ', 'Ç', 'ç', ',', ';'],
            ['A', 'A', 'A', 'A', 'a', 'a', 'a', 'a', 'a', 'E', 'E', 'E', 'E', 'e', 'e', 'e', 'e', 'I', 'I', 'I', 'I', 'i', 'i', 'i', 'i', 'O', 'O', 'O', 'O', 'o', 'o', 'o', 'o', 'U', 'U', 'U', 'U', 'u', 'u', 'u', 'u', 'N', 'n', 'C', 'c', '', ''],
            $text
        );
    }

    /**
     * @param  array<string, ?string>  $option
     * @param  array<string, mixed>  $module
     * @param  array<string, array<string, ?string>>  $permissions
     * @return array<string, mixed>
     */
    private function option(array $option, array $module, array $permissions, bool $isSuperUser, string $appUrl): array
    {
        $option['ruta'] = str_replace(' ', '', (string) $option['ruta']);
        $option['etiqueta'] = str_replace(' ', '', (string) $option['nombre']);
        $option['modulo'] = $module['id'];
        $option = self::withFlags($option, $permissions[(string) $option['id']] ?? null, $isSuperUser);
        $option['url'] = $appUrl.'/'.$option['ruta'];
        $option['ruta_modulo'] = $module['full_ruta'];
        $option['ruta'] = str_replace('.php', '', $option['ruta']);

        return $option;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, ?string>|null  $permission
     * @return array<string, mixed>
     */
    private static function withFlags(array $item, ?array $permission, bool $isSuperUser): array
    {
        foreach (self::FLAGS as $flag) {
            $item[$flag] = $isSuperUser || ($permission !== null && (bool) $permission[$flag]);
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private static function withAnyOf(array $item, array $children): array
    {
        foreach (self::FLAGS as $flag) {
            $item[$flag] = array_any($children, static fn (array $child): bool => (bool) $child[$flag]);
        }

        return $item;
    }

    /**
     * The permission row each item got: the first of the user's own, else
     * the first of the role's.
     *
     * @param  list<array<string, ?string>>  $rows
     * @return array<string, array<string, ?string>>
     */
    private static function permissions(array $rows, string $key, mixed $userId): array
    {
        $own = [];
        $role = [];
        foreach ($rows as $row) {
            $item = (string) $row[$key];
            $role[$item] ??= $row;
            if ($row['usuario_id'] !== null && is_numeric($userId) && (float) $row['usuario_id'] === (float) $userId) {
                $own[$item] ??= $row;
            }
        }

        return $own + $role;
    }

    /**
     * @template T of array
     *
     * @param  iterable<T>  $rows
     * @param  callable(T): string  $key
     * @return array<string, list<T>>
     */
    private static function groupBy(iterable $rows, callable $key): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[$key($row)][] = $row;
        }

        return $groups;
    }
}
