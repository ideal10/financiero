<?php

declare(strict_types=1);

namespace App\Home;

use Closure;

/**
 * The module cards of the home page, built from the session navigation
 * getPermisos() leaves in `$_SESSION['navegacion']`. Every active module gets
 * a card; the ones the user may not open are shown greyed out. The module
 * cover page (principal/modulo) shows the card of one of them.
 */
final class HomeModules
{
    /**
     * @param  Closure(string): string  $imageUrl  URL of a module cover, given its file name
     */
    public function __construct(private readonly Closure $imageUrl)
    {
    }

    /**
     * @param  mixed  $navigation  `$_SESSION['navegacion']`
     * @return list<array{name: string, description: string, imageUrl: string, href: string, canOpen: bool}>
     */
    public function cards(mixed $navigation): array
    {
        if (! is_array($navigation)) {
            return [];
        }

        $cards = [];
        foreach ($navigation as $module) {
            if (! is_array($module)) {
                continue;
            }
            $cards[] = $this->card($module);
        }

        return $cards;
    }

    /**
     * The card of one module, as the home page lists it and its cover page
     * (principal/modulo) shows it.
     *
     * @param  array<string, mixed>  $module  a module of `$_SESSION['navegacion']`
     * @return array{name: string, description: string, imageUrl: string, href: string, canOpen: bool}
     */
    public function card(array $module): array
    {
        return [
            'name' => (string) ($module['nombre'] ?? ''),
            'description' => (string) ($module['descripcion'] ?? ''),
            'imageUrl' => ($this->imageUrl)((string) ($module['img'] ?? '')),
            'href' => (string) ($module['full_ruta'] ?? ''),
            'canOpen' => ! empty($module['r']),
        ];
    }

    /**
     * The module of the navigation whose path is the slug of
     * principal/modulo/{slug} (e.g. contabilidad, gestion-humana), as
     * PermissionMenu builds it from the module name; null when no active
     * module has it.
     *
     * @param  mixed  $navigation  `$_SESSION['navegacion']`
     * @return array<string, mixed>|null
     */
    public static function find(mixed $navigation, string $slug): ?array
    {
        if (! is_array($navigation) || $slug === '') {
            return null;
        }

        foreach ($navigation as $module) {
            if (is_array($module) && ($module['ruta'] ?? null) === $slug) {
                return $module;
            }
        }

        return null;
    }
}
