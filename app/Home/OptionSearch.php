<?php

declare(strict_types=1);

namespace App\Home;

/**
 * The menu options the user may open, for the home page search and its
 * favourites, built from `$_SESSION['opciones']` and the module names in
 * `$_SESSION['navegacion']`.
 */
final class OptionSearch
{
    /**
     * @param  mixed  $options  `$_SESSION['opciones']`
     * @param  mixed  $navigation  `$_SESSION['navegacion']`
     * @return list<array{id: int, name: string, url: string, module: string}>
     */
    public static function visible(mixed $options, mixed $navigation): array
    {
        if (! is_array($options)) {
            return [];
        }

        $moduleNames = [];
        foreach (is_array($navigation) ? $navigation : [] as $module) {
            if (is_array($module) && isset($module['id'])) {
                $moduleNames[(string) $module['id']] = (string) ($module['nombre'] ?? '');
            }
        }

        $visible = [];
        foreach ($options as $option) {
            if (! is_array($option) || empty($option['r']) || ! isset($option['id_opcion'])) {
                continue;
            }
            $id = (int) $option['id_opcion'];
            if (isset($visible[$id])) {
                continue;
            }
            $visible[$id] = [
                'id' => $id,
                'name' => trim((string) ($option['nom_opcion'] ?? '')),
                'url' => (string) ($option['url'] ?? ''),
                'module' => $moduleNames[(string) ($option['modulo'] ?? '')] ?? '',
            ];
        }

        return array_values($visible);
    }
}
