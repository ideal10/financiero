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

    private static function sameName(mixed $option, mixed $level): bool
    {
        $normalize = static fn (mixed $name): string => mb_strtolower(trim(PermissionMenu::withoutAccents((string) $name)));

        return $normalize($option) !== '' && $normalize($option) === $normalize($level);
    }
}
