<?php

declare(strict_types=1);

namespace App\Home;

use Closure;

/**
 * The module cards of the home page, built from the session navigation
 * getPermisos() leaves in `$_SESSION['navegacion']`. Every active module gets
 * a card; the ones the user may not open are shown greyed out.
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
            $cards[] = [
                'name' => (string) ($module['nombre'] ?? ''),
                'description' => (string) ($module['descripcion'] ?? ''),
                'imageUrl' => ($this->imageUrl)((string) ($module['img'] ?? '')),
                'href' => (string) ($module['full_ruta'] ?? ''),
                'canOpen' => ! empty($module['r']),
            ];
        }

        return $cards;
    }
}
