<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * The cover images of the modules in the session navigation. The app ships
 * them as assets/img/modulo_<name>.webp; a tenant DB that has not synced its
 * menus since then (one imported from production before anyone logged in)
 * still names the retired .png files, which no longer exist.
 */
final class ModuleImages
{
    /**
     * A shipped module icon under its retired .png name. Images uploaded for a
     * module are named modulo_<12 hex digits>.png and stay valid.
     */
    private const string RETIRED = '~^modulo_(?![0-9a-f]{12}\.png$)[a-z0-9_]+\.png$~i';

    /**
     * Whether any of the $modules (the rows getPermisos() keeps in
     * $_SESSION['navegacion']) points at a retired .png icon.
     *
     * @param  mixed  $modules  list<array{img?: mixed}>, or whatever the session holds
     */
    public static function hasRetired(mixed $modules): bool
    {
        if (! is_array($modules)) {
            return false;
        }

        foreach ($modules as $module) {
            if (is_array($module) && preg_match(self::RETIRED, (string) ($module['img'] ?? '')) === 1) {
                return true;
            }
        }

        return false;
    }
}
