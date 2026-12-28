<?php

declare(strict_types=1);

namespace App\Stylebook;

use App\Navigation\OptionBadges;
use App\Navigation\SidebarLevel;

/**
 * The menu of a module as the stylebook's <ui-sidebar> takes it, with the
 * option the page belongs to marked, and the names that lead to it for the
 * top bar.
 *
 * The page belongs to the option whose path is the page's or the longest
 * start of it or, when the option opens a crear or buscar page, to the one of
 * that same screen: `…/solicitud-cdp/crear` owns `…/solicitud-cdp/ver/12`.
 */
final readonly class ModuleMenu
{
    private string $current;

    /**
     * @param  array<string, mixed>  $module  the module as PermissionMenu builds it
     * @param  string  $url  the app root the links point at
     * @param  string  $page  path of the page under it, without its query
     */
    public function __construct(private array $module, private string $url, private OptionBadges $badges, string $page)
    {
        $this->current = self::owner(self::normalized($page), $this->routes());
    }

    /**
     * @return list<array<string, mixed>> items of <ui-sidebar>
     */
    public function items(): array
    {
        return [
            ['label' => 'Inicio', 'href' => $this->url.'/principal/inicio', 'icon' => 'home'],
            ...array_map($this->levelItem(...), $this->levels()),
            ['label' => 'Ayuda', 'href' => $this->url.'/principal/ayuda', 'icon' => 'help', 'target' => '_blank'],
        ];
    }

    /**
     * @return list<string> the menu, section and option of the page
     */
    public function trail(): array
    {
        return self::path($this->items());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function levels(): array
    {
        return array_values(array_filter($this->module['niveles']['data'] ?? [], static fn (array $level): bool => (bool) ($level['r'] ?? false)));
    }

    /**
     * @param  array<string, mixed>  $level
     * @return array<string, mixed>
     */
    private function levelItem(array $level): array
    {
        $direct = SidebarLevel::directOption($level);
        if ($direct !== null) {
            return $this->optionItem($direct);
        }

        return [
            'label' => trim((string) $level['nombre']),
            'badge' => $this->badges->levelLabel($level),
            'children' => array_map(
                fn (array $entry): array => $entry['isSection'] ? $this->sectionItem($entry['item']) : $this->optionItem($entry['item']),
                SidebarLevel::entries($level),
            ),
        ];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private function sectionItem(array $section): array
    {
        return ['label' => trim((string) $section['nombre']), 'children' => array_map($this->optionItem(...), self::readable($section))];
    }

    /**
     * @param  array<string, mixed>  $option
     * @return array<string, mixed>
     */
    private function optionItem(array $option): array
    {
        return [
            'label' => trim((string) $option['nombre']),
            'href' => $this->url.'/'.self::route($option),
            'badge' => $this->badges->optionLabel($option),
            'active' => $this->current !== '' && self::normalized(self::route($option)) === $this->current,
        ];
    }

    /**
     * @return list<string>
     */
    private function routes(): array
    {
        $options = [];
        foreach ($this->levels() as $level) {
            foreach (SidebarLevel::entries($level) as $entry) {
                $options = [...$options, ...($entry['isSection'] ? self::readable($entry['item']) : [$entry['item']])];
            }
        }

        return array_map(static fn (array $option): string => self::normalized(self::route($option)), $options);
    }

    /**
     * @param  list<string>  $routes
     */
    private static function owner(string $page, array $routes): string
    {
        $screen = static fn (string $route): string => (string) preg_replace('~/(crear|buscar)$~', '', $route);

        return in_array($page, $routes, true)
            ? $page
            : (self::longestStart($page, $routes, static fn (string $route): string => $route)
                ?: self::longestStart($page, array_filter($routes, static fn (string $route): bool => $screen($route) !== $route), $screen));
    }

    /**
     * @param  array<int, string>  $routes
     * @param  \Closure(string): string  $start  the part of a route the page has to begin with
     */
    private static function longestStart(string $page, array $routes, \Closure $start): string
    {
        $owners = array_filter($routes, static fn (string $route): bool => str_starts_with($page, $start($route).'/'));
        usort($owners, static fn (string $a, string $b): int => strlen($start($b)) <=> strlen($start($a)));

        return $owners[0] ?? '';
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<string>
     */
    private static function path(array $items): array
    {
        foreach ($items as $item) {
            if ($item['active'] ?? false) {
                return [$item['label']];
            }
            $inside = self::path($item['children'] ?? []);
            if ($inside !== []) {
                return [$item['label'], ...$inside];
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return list<array<string, mixed>>
     */
    private static function readable(array $section): array
    {
        return array_values(array_filter($section['opciones']['data'] ?? [], static fn (array $option): bool => (bool) ($option['r'] ?? false)));
    }

    /**
     * @param  array<string, mixed>  $option
     */
    private static function route(array $option): string
    {
        $route = trim((string) ($option['ruta'] ?? ''));

        return $route === '' ? 'inicio' : $route;
    }

    private static function normalized(string $path): string
    {
        return strtolower((string) preg_replace(['~/{2,}~', '~\.php$~i'], ['/', ''], trim($path, '/')));
    }
}
