<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * A menu (nivel) of the module sidebar, as both sidebars render it: the one
 * of the Vue screens (menuOpciones() in Librerias/core/Helpers.php) and the
 * one of the legacy pages (Vistas/Templates/legacySidebar.php).
 */
final class SidebarLevel
{
    /**
     * The option a menu opens directly, as a plain link instead of a
     * dropdown: only when its one readable option has the menu's own name,
     * like Tesorería's "Predial" menu with its "Predial" option. A menu that
     * merely has one option (Activos Fijos' "Procesos" with "Gestión de los
     * activos") stays a dropdown, so its option's name is still shown and
     * the menu does not look empty.
     *
     * @param  array{nombre?: mixed, opciones?: array{data?: list<array<string, mixed>>}, secciones?: array{data?: list<array<string, mixed>>}}  $level
     * @return array<string, mixed>|null the option to link to, or null for a dropdown
     */
    public static function directOption(array $level): ?array
    {
        $options = array_values(array_filter($level['opciones']['data'] ?? [], static fn (array $option): bool => (bool) ($option['r'] ?? false)));
        $sections = array_filter($level['secciones']['data'] ?? [], static fn (array $section): bool => (bool) ($section['r'] ?? false));

        if (count($options) !== 1 || $sections !== []) {
            return null;
        }

        return self::sameName($options[0]['nombre'] ?? '', $level['nombre'] ?? '') ? $options[0] : null;
    }

    /**
     * Lo que lista un menú al abrirse: sus opciones y secciones legibles,
     * juntas y en el orden del proceso (`orden` en Variables.php): la
     * liquidación, luego su recaudo, luego su reversión. Las hojas de estilo
     * las numeran por su posición (.menu-sidebar en css/style.css).
     *
     * @param  array{opciones?: array{data?: list<array<string, mixed>>}, secciones?: array{data?: list<array<string, mixed>>}}  $level
     * @return list<array{isSection: bool, item: array<string, mixed>}>
     */
    public static function entries(array $level): array
    {
        $entries = [];
        foreach (['opciones' => false, 'secciones' => true] as $key => $isSection) {
            foreach ($level[$key]['data'] ?? [] as $item) {
                if ($item['r'] ?? false) {
                    $entries[] = ['isSection' => $isSection, 'item' => $item];
                }
            }
        }
        usort($entries, static fn (array $a, array $b): int => self::compare($a['item'], $b['item']));

        return $entries;
    }

    /**
     * Las opciones legibles de una sección, en el mismo orden del proceso.
     *
     * @param  array{opciones?: array{data?: list<array<string, mixed>>}}  $section
     * @return list<array<string, mixed>>
     */
    public static function sectionOptions(array $section): array
    {
        return array_column(self::entries(['opciones' => $section['opciones'] ?? []]), 'item');
    }

    /**
     * Por `orden` y, si empatan, por nombre. Lo que no tiene orden (opciones
     * sin llave de una entidad, o una sesión abierta antes de que las
     * secciones lo trajeran) va al final.
     *
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private static function compare(array $a, array $b): int
    {
        return [self::position($a), self::normalized($a['nombre'] ?? '')] <=> [self::position($b), self::normalized($b['nombre'] ?? '')];
    }

    /** @param  array<string, mixed>  $item */
    private static function position(array $item): int
    {
        $order = (int) ($item['orden'] ?? 0);

        return $order > 0 ? $order : PHP_INT_MAX;
    }

    private static function sameName(mixed $option, mixed $level): bool
    {
        return self::normalized($option) !== '' && self::normalized($option) === self::normalized($level);
    }

    private static function normalized(mixed $name): string
    {
        return mb_strtolower(trim(PermissionMenu::withoutAccents((string) $name)));
    }
}
