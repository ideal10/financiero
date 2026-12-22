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
     * What a menu lists when it is opened: its readable options and sections
     * together, in alphabetical order, so a section is found by its name and
     * not after every option.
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
        usort($entries, static fn (array $a, array $b): int => strcmp(
            self::normalized($a['item']['nombre'] ?? ''),
            self::normalized($b['item']['nombre'] ?? ''),
        ));

        return $entries;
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
