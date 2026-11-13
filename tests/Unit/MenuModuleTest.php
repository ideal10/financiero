<?php

declare(strict_types=1);

namespace Tests\Unit;

use AMS\MenuModule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MenuModuleTest extends TestCase
{
    private const HOST = 'http://san-juan-alcal.localhost';

    /** @var array<int, array<string, mixed>> */
    private array $navigation;

    /** @var array<string, array<string, mixed>> */
    private array $options;

    /** @var array<string, array<string, mixed>> */
    private array $urls;

    protected function setUp(): void
    {
        $this->navigation = [
            ['id' => 1, 'nombre' => 'Tesoreria', 'ruta_temp' => 'teso-principal'],
            ['id' => 2, 'nombre' => 'Contabilidad', 'ruta_temp' => 'cont-principal'],
            ['id' => 7, 'nombre' => 'Presupuesto CCPET', 'ruta_temp' => 'ccp-principal'],
            ['id' => 9, 'nombre' => 'Planeacion', 'ruta_temp' => 'plan-principal'],
            ['id' => 13, 'nombre' => 'Parametrizacion', 'ruta_temp' => 'para-principal'],
        ];
        $this->options = [
            'teso-egreso' => ['modulo' => 1, 'ruta' => 'teso-egreso'],
            'cont-auxiliar' => ['modulo' => 2, 'ruta' => 'cont-auxiliar'],
            'contabilidad/herramientas/reflejar/aprobar-nomina/buscar' => ['modulo' => 2],
            'contabilidad/reportes/balance' => ['modulo' => 2],
            'planeacion/proyectos/buscar' => ['modulo' => 9],
            'planeacion/proyectos/crear' => ['modulo' => 9],
            'planeacion/parametros/buscar' => ['modulo' => 13],
            'planeacion/metas/buscar' => ['modulo' => 9],
        ];
        $this->urls = [
            self::HOST.'/teso-egreso.php' => ['modulo' => 1],
            self::HOST.'/cont-auxiliar.php' => ['modulo' => 2],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function requestUris(): array
    {
        return [
            'plain' => ['/teso-egreso.php'],
            'query string' => ['/teso-egreso.php?id=1&x=2'],
            'fragment' => ['/teso-egreso.php#top'],
            'double slash' => ['//teso-egreso.php'],
        ];
    }

    #[DataProvider('requestUris')]
    public function test_the_route_decides_whatever_the_request_looks_like(string $uri): void
    {
        $result = $this->resolve('/teso-egreso.php', $uri, ['modulo' => 2]);

        $this->assertSame(1, $result['module']['id']);
        $this->assertSame('route', $result['step']);
    }

    public function test_a_stale_session_module_from_another_tab_is_ignored_when_the_route_matches(): void
    {
        $first = $this->resolve('/teso-egreso.php', '/teso-egreso.php', ['modulo' => 2]);
        $second = $this->resolve('/cont-auxiliar.php', '/cont-auxiliar.php', ['modulo' => 1]);

        $this->assertSame(1, $first['module']['id']);
        $this->assertSame(2, $second['module']['id']);
    }

    #[DataProvider('requestUris')]
    public function test_the_url_matches_when_the_script_is_not_an_option_route(string $uri): void
    {
        $result = $this->resolve('/index.php', $uri, null);

        $this->assertSame(1, $result['module']['id']);
        $this->assertSame('url', $result['step']);
    }

    public function test_a_page_that_is_not_a_menu_option_resolves_by_its_module_code(): void
    {
        $result = $this->resolve('/teso-egreso-editar.php', '/teso-egreso-editar.php?id=4', ['modulo' => 2], 'ccp');

        $this->assertSame(7, $result['module']['id']);
        $this->assertSame('code', $result['step']);
    }

    public function test_a_code_that_differs_from_the_landing_page_prefix_resolves_through_its_alias(): void
    {
        $result = $this->resolve('/ccp-nueva.php', '/ccp-nueva.php', null, 'ccpet');

        $this->assertSame(7, $result['module']['id']);
        $this->assertSame('code', $result['step']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function routedSubpages(): array
    {
        return [
            'search page' => ['/contabilidad/herramientas/reflejar/egreso-nomina/buscar'],
            'detail page with id' => ['/contabilidad/herramientas/reflejar/egreso-nomina/ver/7160'],
            'upper case and query' => ['/Contabilidad/Herramientas/Reflejar/Egreso-Nomina/buscar?x=1'],
        ];
    }

    #[DataProvider('routedSubpages')]
    public function test_a_routed_page_that_is_not_a_menu_option_resolves_by_its_path_over_a_stale_session(string $uri): void
    {
        $result = $this->resolve('/index.php', $uri, ['modulo' => 1]);

        $this->assertSame(2, $result['module']['id']);
        $this->assertSame('path', $result['step']);
    }

    public function test_a_routed_page_resolves_by_its_path_after_inicio_cleared_the_session_module(): void
    {
        $result = $this->resolve('/index.php', '/contabilidad/herramientas/reflejar/egreso-nomina/ver/7160', ['r' => true]);

        $this->assertSame(2, $result['module']['id']);
    }

    public function test_the_longest_shared_path_decides_between_modules_of_one_section(): void
    {
        $this->assertSame(13, $this->resolve('/index.php', '/planeacion/parametros/editar/3', null)['module']['id']);
        $this->assertSame(9, $this->resolve('/index.php', '/planeacion/proyectos/editar/3', null)['module']['id']);
    }

    public function test_a_path_tied_between_modules_falls_back_to_the_session(): void
    {
        $result = $this->resolve('/index.php', '/planeacion/indicadores/buscar', ['modulo' => 1]);

        $this->assertSame(1, $result['module']['id']);
        $this->assertSame('session', $result['step']);
    }

    public function test_a_single_segment_legacy_page_never_resolves_by_path(): void
    {
        $result = $this->resolve('/contabilidad.php', '/contabilidad.php', ['modulo' => 1]);

        $this->assertSame('session', $result['step']);
    }

    public function test_the_session_module_is_the_last_resort(): void
    {
        $result = $this->resolve('/unknown.php', '/unknown.php', ['modulo' => 2], 'nope');

        $this->assertSame(2, $result['module']['id']);
        $this->assertSame('session', $result['step']);
    }

    /**
     * @return array<string, array{array<string, mixed>|null}>
     */
    public static function unusableSessionModules(): array
    {
        return [
            'unset' => [null],
            'id not in the navigation' => [['modulo' => 99]],
            'no modulo key' => [['r' => true]],
            'empty id' => [['modulo' => '']],
        ];
    }

    #[DataProvider('unusableSessionModules')]
    public function test_nothing_resolves_without_a_usable_session_module(?array $permissions): void
    {
        $result = $this->resolve('/unknown.php', '/unknown.php', $permissions);

        $this->assertNull($result['module']);
        $this->assertSame('none', $result['step']);
    }

    public function test_an_empty_navigation_resolves_nothing_without_failing(): void
    {
        $result = MenuModule::resolve([], [], [], null, '/teso-egreso.php', self::HOST.'/teso-egreso.php', 'teso');

        $this->assertNull($result['module']);
    }

    public function test_a_module_the_user_cannot_read_still_resolves(): void
    {
        $this->navigation[0]['r'] = false;

        $result = $this->resolve('/teso-egreso.php', '/teso-egreso.php', null);

        $this->assertSame(1, $result['module']['id']);
        $this->assertFalse($result['module']['r']);
    }

    public function test_ids_compare_as_strings_so_database_strings_match_integers(): void
    {
        $this->options['teso-egreso']['modulo'] = '1';

        $this->assertSame(1, $this->resolve('/teso-egreso.php', '/teso-egreso.php', null)['module']['id']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function urls(): array
    {
        return [
            'query' => ['http://h/a/b.php?x=1', 'http://h/a/b.php'],
            'fragment' => ['http://h/a/b.php#x', 'http://h/a/b.php'],
            'double slash' => ['http://h//a//b.php', 'http://h/a/b.php'],
            'trailing slash' => ['http://h/a/', 'http://h/a'],
        ];
    }

    #[DataProvider('urls')]
    public function test_urls_are_normalised(string $url, string $expected): void
    {
        $this->assertSame($expected, MenuModule::normalizeUrl($url));
    }

    /**
     * @param  array<string, mixed>|null  $permissions
     * @return array{module: array<string, mixed>|null, step: string}
     */
    private function resolve(string $script, string $uri, ?array $permissions, string $code = ''): array
    {
        return MenuModule::resolve($this->navigation, $this->options, $this->urls, $permissions, $script, self::HOST.$uri, $code);
    }
}
