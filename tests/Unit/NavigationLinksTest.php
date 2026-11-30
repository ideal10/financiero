<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The module and option links kept in the session are built by
 * getPermisos() (Librerias/core/Helpers.php) and getPermisosLegacy()
 * (funciones.inc), which need a session and a database, so these checks
 * read their source.
 */
final class NavigationLinksTest extends TestCase
{
    public function test_get_permisos_builds_the_links_from_the_app_root(): void
    {
        $body = $this->functionBody('Librerias/core/Helpers.php', 'getPermisos');

        $this->assertStringContainsString('$appUrl = \App\Request::appBaseUrl(BASE_URL);', $body);
        $this->assertDoesNotMatchRegularExpression('~(?<![$\w])URL\s*\.~', $body);
    }

    public function test_get_permisos_legacy_builds_the_links_from_the_app_root(): void
    {
        $body = $this->functionBody('funciones.inc', 'getPermisosLegacy');

        $this->assertStringContainsString('$url = \App\Request::appBaseUrl(BASE_URL_LEGACY);', $body);
        $this->assertStringNotContainsString('dirname($_SERVER', $body);
    }

    public function test_the_home_page_rebuilds_module_links_outside_the_app_root(): void
    {
        $body = $this->functionBody('Controladores/General/Inicio.php', 'inicio');

        $this->assertMatchesRegularExpression(
            '~if \(empty\(\$navegacion\) \|\| !str_starts_with\(\(string\) \(\$primerModulo\[\'full_ruta\'\] \?\? \'\'\), URL\."/principal/modulo/"\)\) \{\s*getPermisos\(\);~',
            $body
        );
    }

    private function functionBody(string $file, string $function): string
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/'.$file);
        preg_match('~function '.$function.'\(.*?(?=\n\s*(?:public |private |protected )?function )~s', $source, $match);

        $this->assertNotEmpty($match, "function {$function}() not found in {$file}");

        return $match[0];
    }
}
