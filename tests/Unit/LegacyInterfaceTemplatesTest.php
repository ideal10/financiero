<?php

declare(strict_types=1);

namespace Tests\Unit;

use ErrorException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Renders the new interface templates legacy pages include through
 * getTemplateLegacy(), turning every PHP warning, notice or deprecation into
 * a failure. legacyHeader.php reads the entity from the database and is left
 * to the browser.
 */
final class LegacyInterfaceTemplatesTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
        $_SERVER['HTTP_HOST'] = 'demo.test';
        $_SERVER['SCRIPT_NAME'] = '/financiero/teso-egreso-ccpet.php';
        $_SERVER['REQUEST_URI'] = '/financiero/teso-egreso-ccpet.php';
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
    }

    protected function tearDown(): void
    {
        restore_error_handler();
        $_SESSION = [];
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_lists_the_readable_options_of_the_page_module(): void
    {
        $_SESSION['navegacion'] = [[
            'id' => 7,
            'ruta_temp' => 'teso-principal',
            'niveles' => ['data' => [
                [
                    'r' => 1,
                    'nombre' => 'Procesos',
                    'opciones' => ['data' => [
                        ['r' => 1, 'ruta' => 'teso-egreso-ccpet', 'nombre' => 'Orden de pago', 'comando' => 'TE1'],
                        ['r' => 0, 'ruta' => 'teso-oculta', 'nombre' => 'Oculta', 'comando' => ''],
                    ]],
                    'secciones' => ['data' => [[
                        'r' => 1,
                        'nombre' => 'Recaudos',
                        'opciones' => ['data' => [['r' => 1, 'ruta' => '', 'nombre' => 'Sin ruta', 'comando' => '']]],
                    ]]],
                ],
                ['r' => 0, 'nombre' => 'Nivel oculto', 'opciones' => ['data' => []], 'secciones' => ['data' => []]],
            ]],
        ]];

        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertStringContainsString('class="bg-white shadow menu-sidebar p-2 text-left" data-module="7"', $html);
        $this->assertStringContainsString("location.href='http://demo.test/financiero/teso-egreso-ccpet'", $html);
        $this->assertStringContainsString('<span>Recaudos</span>', $html);
        $this->assertStringContainsString("location.href='http://demo.test/financiero/inicio'", $html);
        $this->assertStringNotContainsString('TE1', $html);
        $this->assertStringNotContainsString('Oculta', $html);
        $this->assertStringNotContainsString('Nivel oculto', $html);
    }

    #[RunInSeparateProcess]
    public function test_a_menu_whose_only_option_has_its_name_is_a_plain_link_instead_of_a_dropdown(): void
    {
        $_SESSION['navegacion'] = [[
            'id' => 7,
            'ruta_temp' => 'teso-principal',
            'niveles' => ['data' => [
                [
                    'r' => 1,
                    'nombre' => 'Predial',
                    'opciones' => ['data' => [
                        ['r' => 1, 'ruta' => 'ams-treasury', 'nombre' => 'Predial', 'comando' => 'TFA'],
                        ['r' => 0, 'ruta' => 'teso-oculta', 'nombre' => 'Oculta', 'comando' => ''],
                    ]],
                    'secciones' => ['data' => []],
                ],
                [
                    'r' => 1,
                    'nombre' => 'Procesos',
                    'opciones' => ['data' => [
                        ['r' => 1, 'ruta' => 'teso-a', 'nombre' => 'A', 'comando' => ''],
                        ['r' => 1, 'ruta' => 'teso-b', 'nombre' => 'B', 'comando' => ''],
                    ]],
                    'secciones' => ['data' => []],
                ],
            ]],
        ]];

        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertStringContainsString("location.href='http://demo.test/financiero/ams-treasury'", $html);
        /* Wrapped like the dropdowns: the separator padding stays outside the button's hover background. */
        $this->assertMatchesRegularExpression('~<div>\s*<button type="button" data-url="http://demo\.test/financiero/ams-treasury" onClick="location\.href=\'http://demo\.test/financiero/ams-treasury\'"~', $html);
        $this->assertMatchesRegularExpression('~<div><button[^>]*/principal/ayuda[^>]*>Ayuda</button></div>~', $html);
        /* Highlighted like a dropdown option while its page is open. */
        $this->assertMatchesRegularExpression(
            '~\.menu-sidebar \.dropdown-item\.is-current,\s*\.menu-sidebar \.btn-dropdown\.is-current\{~',
            (string) file_get_contents(dirname(__DIR__, 2).'/css/style.css')
        );
        /* And still bold like the other menus. */
        $this->assertMatchesRegularExpression(
            '~\.menu-sidebar > div > div > \.btn-dropdown\{\s*font-weight: 600;~',
            (string) file_get_contents(dirname(__DIR__, 2).'/css/style.css')
        );
        $this->assertSame(1, substr_count($html, 'onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center"'));
    }

    #[RunInSeparateProcess]
    public function test_a_menu_with_one_option_of_another_name_stays_a_dropdown(): void
    {
        $_SESSION['navegacion'] = [[
            'id' => 13,
            'ruta_temp' => 'acti-principal',
            'niveles' => ['data' => [[
                'r' => 1,
                'nombre' => 'Procesos',
                'opciones' => ['data' => [
                    ['r' => 1, 'ruta' => 'acti-gestiondelosactivos', 'nombre' => 'Gestion de los activos', 'comando' => ''],
                ]],
                'secciones' => ['data' => []],
            ]]],
        ]];

        $html = $this->render('legacySidebar', ['modulo' => 'acti']);

        $this->assertSame(1, substr_count($html, 'onclick="showDropdown(this)" class="btn btn-dropdown d-flex align-items-center"'));
        $this->assertStringContainsString('<span>Gestion de los activos</span>', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_renders_without_a_module(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertStringContainsString('/principal/inicio', $html);
        $this->assertStringContainsString('/principal/ayuda', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_restores_the_fold_of_its_own_module_right_after_its_markup(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertStringContainsString('data-module=""', $html);
        $this->assertMatchesRegularExpression(
            '~</div>\s*<script>.*previousElementSibling.*localStorage\.getItem\(\'menuSidebarCollapsedModule\'\).*=== sidebar\.dataset\.module.*classList\.add\(\'toggle\'\).*</script>\s*<div class="menu-sidebar-edge">~s',
            $html
        );
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_options_carry_their_url_to_find_the_current_one(): void
    {
        $_SESSION['navegacion'] = [[
            'id' => 7,
            'ruta_temp' => 'teso-principal',
            'niveles' => ['data' => [[
                'r' => 1,
                'nombre' => 'Procesos',
                'opciones' => ['data' => [['r' => 1, 'ruta' => 'teso-egreso-ccpet', 'nombre' => 'Orden de pago', 'comando' => '']]],
                'secciones' => ['data' => [[
                    'r' => 1,
                    'nombre' => 'Recaudos',
                    'opciones' => ['data' => [['r' => 1, 'ruta' => 'tesoreria/recaudos/buscar', 'nombre' => 'Buscar', 'comando' => '']]],
                ]]],
            ]]],
        ]];

        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertStringContainsString('data-url="http://demo.test/financiero/teso-egreso-ccpet" onclick="location.href=\'http://demo.test/financiero/teso-egreso-ccpet\'"', $html);
        $this->assertStringContainsString('data-url="http://demo.test/financiero/tesoreria/recaudos/buscar" onclick="location.href=\'http://demo.test/financiero/tesoreria/recaudos/buscar\'"', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_opens_and_highlights_the_option_of_the_page(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertMatchesRegularExpression(
            '~<script>.*querySelectorAll\(\'li\[data-url\], \.btn-dropdown\[data-url\]\'\).*page\.startsWith\(url \+ \'/\'\).*sessionStorage\.getItem\(storageKey\).*optionOf\(page\).*memory\.click\.from === referrer.*optionOf\(referrer\).*memory\.click = null.*memory\.pages\.push\(\{ page: page, option: .*\}\).*classList\.add\(\'is-current\'\).*classList\.remove\(\'d-none\'\).*memory\.click = \{ from: page, option: .*</script>~s',
            $html
        );
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_keeps_its_scroll_between_pages_of_the_tab(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertMatchesRegularExpression(
            '~<script>.*classList\.add\(\'is-current\'\).*JSON\.parse\(sessionStorage\.getItem\(stateKey\).*saved\.module === module.*sidebar\.scrollTop = saved\.scroll.*addEventListener\(\'pagehide\'.*sessionStorage\.setItem\(stateKey, JSON\.stringify\(\{ module: module, scroll: sidebar\.scrollTop \}\)\).*</script>~s',
            $html
        );
        $this->assertStringNotContainsString('saved.open', $html);
    }

    #[RunInSeparateProcess]
    public function test_opening_a_sidebar_group_closes_the_others_beside_it(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertMatchesRegularExpression(
            '~<script>.*closest\(\'\.dropdown-container > \.btn-dropdown\'\).*container\.parentElement\.children.*sibling !== container.*other\.classList\.add\(\'d-none\'\).*</script>~s',
            $html
        );
    }

    #[RunInSeparateProcess]
    public function test_a_new_window_ignores_the_sidebar_state_copied_from_its_opener(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertMatchesRegularExpression(
            '~<script>.*const firstPageOfTab = window\.history\.length <= 1;.*const referrer = firstPageOfTab \? \'\' : normalize\(document\.referrer\);.*if \(saved && !firstPageOfTab && .*</script>~s',
            $html
        );
    }

    public function test_the_first_paint_waits_for_the_top_bar_only_on_pages_that_print_it(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertStringContainsString('<header class="header-content" id="app-top-bar">', (string) file_get_contents($root.'/Vistas/Templates/legacyHeader.php'));
        $this->assertStringContainsString('<header class="header-content" id="app-top-bar">', (string) file_get_contents($root.'/Vistas/Templates/headerAdmin.php'));
        $this->assertStringContainsString('<link rel="expect" href="#app-top-bar" blocking="render">', (string) file_get_contents($root.'/Vistas/Templates/headerAdmin.php'));
        $this->assertMatchesRegularExpression(
            "~link\\.href = '#app-top-bar';.*matches\\('div\\.d-flex'\\).*matches\\('\\.menu-sidebar'\\).*if \\(withoutSidebar\\) \\{\\s*link\\.remove\\(\\);~s",
            (string) file_get_contents($root.'/css/programas.js')
        );
    }

    #[RunInSeparateProcess]
    public function test_the_sidebar_ends_with_an_edge_handle_that_folds_it(): void
    {
        $html = $this->render('legacySidebar', ['modulo' => 'teso']);

        $this->assertMatchesRegularExpression(
            '~<div class="menu-sidebar-edge">\s*<button type="button" class="menu-sidebar-handle" onclick="toggleMenu\(\)"[^>]*aria-label="Recoger o mostrar el menú">.*</button>\s*</div>\s*$~s',
            $html
        );
    }

    #[RunInSeparateProcess]
    public function test_the_menu_search_lists_only_the_options_the_user_can_read(): void
    {
        $_SESSION['opciones'] = [
            ['id_opcion' => '30', 'url' => 'https://demo.test/teso-ingresos.php', 'nom_opcion' => 'Ingresos', 'r' => 1],
            ['id_opcion' => '31', 'url' => 'https://demo.test/teso-egresos.php', 'nom_opcion' => 'Egresos', 'r' => 0],
            ['id_opcion' => '32', 'url' => 'https://demo.test/teso-sin-permiso.php', 'nom_opcion' => 'Sin permiso'],
        ];

        $html = $this->render('legacyMenuSearch');

        $this->assertStringContainsString('id="searchInputOption"', $html);
        $this->assertStringContainsString('href="https://demo.test/teso-ingresos.php"><span class="menu-search-name">Ingresos</span>', $html);
        $this->assertStringNotContainsString('Egresos', $html);
        $this->assertStringNotContainsString('Sin permiso', $html);
    }

    #[RunInSeparateProcess]
    public function test_each_menu_search_option_has_a_star_lit_when_the_user_pinned_it(): void
    {
        $_SESSION['id'] = '7';
        $_SESSION['favoriteOptionIds'] = ['user' => 7, 'ids' => [31]];
        $_SESSION['opciones'] = [
            ['id_opcion' => '30', 'url' => 'https://demo.test/teso-ingresos.php', 'nom_opcion' => 'Ingresos', 'r' => 1],
            ['id_opcion' => '31', 'url' => 'https://demo.test/teso-egresos.php', 'nom_opcion' => 'Egresos', 'r' => 1],
        ];

        $html = $this->render('legacyMenuSearch');

        $this->assertStringContainsString('href="https://demo.test/teso-ingresos.php"><span class="menu-search-name">Ingresos</span><span class="menu-search-module"></span></a><button type="button" class="menu-search-star" data-option-id="30" title="Agregar a favoritos" aria-pressed="false" onclick="toggleOptionFavorite(this)">', $html);
        $this->assertStringContainsString('<button type="button" class="menu-search-star is-on" data-option-id="31" title="Quitar de favoritos" aria-pressed="true"', $html);
        preg_match('~<ul class="menu-favorites-list">(.*?)</ul>~s', $html, $favourites);
        $this->assertStringContainsString('<a href="https://demo.test/teso-egresos.php"><span class="menu-favorites-name">Egresos</span><span class="menu-favorites-module"></span></a>', $favourites[1] ?? '');
        $this->assertStringNotContainsString('Ingresos', $favourites[1] ?? '');
        $this->assertStringContainsString('<p class="menu-favorites-empty d-none">', $html);
        $this->assertStringContainsString('<div class="menu-favorites-header">Favoritos <span class="menu-favorites-count">1</span></div>', $html);
        $this->assertStringNotContainsString('dropdown-content', $html);
    }

    #[RunInSeparateProcess]
    public function test_without_favourites_the_list_says_how_to_add_one_and_names_are_escaped(): void
    {
        $_SESSION['id'] = '7';
        $_SESSION['favoriteOptionIds'] = ['user' => 7, 'ids' => []];
        $_SESSION['opciones'] = [['id_opcion' => '30', 'url' => 'https://demo.test/x.php?a=1&b=2', 'nom_opcion' => '<b>Ingresos</b>', 'r' => 1]];

        $html = $this->render('legacyMenuSearch');

        $this->assertMatchesRegularExpression('~<ul class="menu-favorites-list">\s*</ul>~', $html);
        $this->assertStringContainsString('<span class="menu-favorites-count">0</span>', $html);
        $this->assertStringContainsString('<li class="menu-search-empty d-none">No hay opciones que coincidan.</li>', $html);
        $this->assertStringContainsString('<p class="menu-favorites-empty"><svg', $html);
        $this->assertStringContainsString('Marque una opción con la estrella del Buscar para tenerla aquí.</p>', $html);
        $this->assertStringContainsString('href="https://demo.test/x.php?a=1&amp;b=2"><span class="menu-search-name">&lt;b&gt;Ingresos&lt;/b&gt;</span>', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_menu_search_renders_without_options_in_the_session(): void
    {
        $html = $this->render('legacyMenuSearch');

        $this->assertStringContainsString('menu-search-container', $html);
        $this->assertStringNotContainsString('<li><a', $html);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $template, array $data = []): string
    {
        ob_start();
        try {
            require dirname(__DIR__, 2).'/Vistas/Templates/'.$template.'.php';
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
