<?php

namespace AMS;

/**
 * Picks the module whose menu the legacy navigation bar shows.
 *
 * The page being served decides first; the session's "last visited module"
 * is shared by every tab of the user, so it is only a last resort.
 */
class MenuModule
{
    /**
     * Module codes the pages pass that differ from the prefix of the module's
     * landing page (Presupuesto CCPET lands on ccp-principal).
     */
    private const CODE_ALIASES = ['ccpet' => 'ccp', 'ccplet' => 'ccp'];

    /**
     * @param  array<int, array<string, mixed>>  $navigation  $_SESSION['navegacion']
     * @param  array<string, array<string, mixed>>  $optionPermissions  $_SESSION['opciones_permisos'], keyed by route without ".php"
     * @param  array<string, array<string, mixed>>  $urlPermissions  $_SESSION['url_permisos'], keyed by absolute URL
     * @param  array<string, mixed>|null  $sessionPermissions  $_SESSION['permisos']
     * @return array{module: array<string, mixed>|null, step: string}
     */
    public static function resolve(
        array $navigation,
        array $optionPermissions,
        array $urlPermissions,
        ?array $sessionPermissions,
        string $scriptName,
        string $requestUri,
        string $moduleCode = ''
    ): array {
        $steps = [
            'route' => fn () => self::byRoute($navigation, $optionPermissions, $scriptName),
            'url' => fn () => self::byUrl($navigation, $urlPermissions, $requestUri),
            'code' => fn () => self::byCode($navigation, $moduleCode),
            'session' => fn () => self::findById($navigation, $sessionPermissions['modulo'] ?? null),
        ];

        foreach ($steps as $step => $attempt) {
            $module = $attempt();
            if ($module !== null) {
                return ['module' => $module, 'step' => $step];
            }
        }

        return ['module' => null, 'step' => 'none'];
    }

    /**
     * Collapses repeated slashes and drops the query string, the fragment and
     * a trailing slash, keeping the scheme separator.
     */
    public static function normalizeUrl(string $url): string
    {
        $url = preg_replace('/[?#].*$/', '', $url) ?? $url;
        $url = preg_replace('#(?<!:)/{2,}#', '/', $url) ?? $url;

        return rtrim($url, '/');
    }

    private static function byRoute(array $navigation, array $optionPermissions, string $scriptName): ?array
    {
        $route = basename($scriptName, '.php');
        if ($route === '' || ! isset($optionPermissions[$route])) {
            return null;
        }

        return self::findById($navigation, $optionPermissions[$route]['modulo'] ?? null);
    }

    private static function byUrl(array $navigation, array $urlPermissions, string $requestUri): ?array
    {
        $target = self::normalizeUrl($requestUri);
        foreach ($urlPermissions as $url => $option) {
            if (self::normalizeUrl((string) $url) === $target) {
                return self::findById($navigation, $option['modulo'] ?? null);
            }
        }

        return null;
    }

    private static function byCode(array $navigation, string $moduleCode): ?array
    {
        $moduleCode = strtolower(trim($moduleCode));
        $moduleCode = self::CODE_ALIASES[$moduleCode] ?? $moduleCode;
        if ($moduleCode === '') {
            return null;
        }

        foreach ($navigation as $module) {
            $landing = strtolower((string) ($module['ruta_temp'] ?? ''));
            if ($landing !== '' && explode('-', $landing)[0] === $moduleCode) {
                return $module;
            }
        }

        return null;
    }

    private static function findById(array $navigation, mixed $id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }

        foreach ($navigation as $module) {
            if (isset($module['id']) && (string) $module['id'] === (string) $id) {
                return $module;
            }
        }

        return null;
    }
}
