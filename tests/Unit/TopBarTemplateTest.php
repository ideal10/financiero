<?php

declare(strict_types=1);

namespace Tests\Unit;

use ErrorException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Renders Vistas/Templates/Components/topBar.php, the top bar headerAdmin.php
 * and legacyHeader.php share, turning every PHP warning into a failure.
 */
final class TopBarTemplateTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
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
    public function test_the_module_is_the_title_under_a_small_ideal_10(): void
    {
        $html = $this->render(['usuario' => 'IDEAL10', 'perfil' => 'ADMINISTRADOR']);

        $this->assertStringContainsString('<span class="top-bar-product">IDEAL 10</span>', $html);
        $this->assertStringContainsString('<span class="top-bar-module">Tesorería</span>', $html);
        $this->assertStringNotContainsString('Informacion Digital', $html);
    }

    #[RunInSeparateProcess]
    public function test_without_a_module_the_title_is_ideal_10_alone(): void
    {
        $html = $this->render(['usuario' => 'IDEAL10', 'perfil' => 'ADMINISTRADOR'], module: '');

        $this->assertStringContainsString('<span class="top-bar-module">IDEAL 10</span>', $html);
        $this->assertStringNotContainsString('top-bar-product', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_entity_reads_in_title_case_with_its_nit(): void
    {
        $html = $this->render(['usuario' => 'IDEAL10', 'perfil' => 'ADMINISTRADOR']);

        $this->assertStringContainsString('<span class="top-bar-name">Municipio de Cubarral</span>', $html);
        $this->assertStringContainsString('<span class="top-bar-detail">NIT 892000812</span>', $html);
        $this->assertStringContainsString('title="Municipio de Cubarral · NIT 892000812"', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_user_shows_the_profile_without_the_word_perfil_and_opens_the_user_menu(): void
    {
        $html = $this->render(['usuario' => 'IDEAL10', 'perfil' => 'ADMINISTRADOR']);

        $this->assertStringContainsString('<span class="top-bar-name">Ideal10</span>', $html);
        $this->assertStringContainsString('<span class="top-bar-detail">Administrador</span>', $html);
        $this->assertStringNotContainsString('Perfil Administrador', $html);
        $this->assertStringContainsString('<ul class="user-menu">', $html);
        $this->assertStringContainsString('location.href=&#039;http://demo.test/financiero/auth/logout&#039;', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_menu_toggle_shows_only_on_pages_with_the_sidebar(): void
    {
        $this->assertStringContainsString('onclick="toggleMenu()"', $this->render(['usuario' => 'a', 'perfil' => 'b']));
        $this->assertStringNotContainsString('toggleMenu()', $this->render(['usuario' => 'a', 'perfil' => 'b'], menuToggle: false));
    }

    #[RunInSeparateProcess]
    public function test_a_closed_session_offers_to_log_in_again(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('Sesión cerrada', $html);
        $this->assertStringContainsString("window.location.href='http://demo.test/financiero/auth/login'", $html);
        $this->assertStringNotContainsString('user-menu', $html);
    }

    #[RunInSeparateProcess]
    public function test_texts_are_escaped(): void
    {
        $html = $this->render(['usuario' => '<b>x</b>', 'perfil' => 'b'], module: '<i>m</i>', entity: 'A & B');

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<i>', $html);
        $this->assertStringContainsString('&lt;i&gt;m&lt;/i&gt;', $html);
        $this->assertStringContainsString('A &amp; B', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_trail_after_the_module_is_filled_from_the_sidebar(): void
    {
        $html = $this->render(['usuario' => 'a', 'perfil' => 'b']);

        $this->assertMatchesRegularExpression('~<span class="top-bar-module">Tesorería</span>\s*<span class="top-bar-trail" hidden></span>\s*<script>~', $html);
        $this->assertStringContainsString('window.menuSidebarTrail', $html);
        $this->assertStringContainsString('item.textContent = name;', $html);
        $this->assertStringNotContainsString('innerHTML', $html);
    }

    public function test_the_sidebar_leaves_the_names_of_the_current_option_for_the_bar(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/Components/sidebarState.php');

        $this->assertStringContainsString('trail.unshift(label(node.previousElementSibling));', $script);
        $this->assertStringContainsString('trail.push(label(current));', $script);
        $this->assertStringContainsString('window.menuSidebarTrail = trail.filter(', $script);
    }

    public function test_the_sidebar_matches_the_other_pages_of_an_option_that_opens_crear_or_buscar(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/Components/sidebarState.php');

        $this->assertStringContainsString("const screen = normalize(option.dataset.url).replace(/\\/(crear|buscar)\$/, '');", $script);
        $this->assertStringContainsString("page.startsWith(screen + '/')", $script);
        $this->assertLessThan(
            strpos($script, 'let memory = { pages: [], click: null };'),
            strpos($script, 'const screen = normalize('),
            'the same-screen match runs before what the tab remembers'
        );
    }

    public function test_a_page_outside_the_menu_highlights_the_option_it_declares(): void
    {
        $root = dirname(__DIR__, 2);
        $script = (string) file_get_contents($root.'/Vistas/Templates/Components/sidebarState.php');
        $header = (string) file_get_contents($root.'/Vistas/Templates/headerAdmin.php');
        $controller = (string) file_get_contents($root.'/app/Http/Controllers/Contabilidad/Procesos/ConciliacionBancariaController.php');

        $this->assertStringContainsString(
            "data-option=\"<?= !empty(\$data['menu_option']) ? htmlspecialchars(URL.'/'.\$data['menu_option'], ENT_QUOTES, 'UTF-8') : '' ?>\"",
            $header
        );
        $this->assertStringContainsString('const declared = normalize(sidebar.dataset.option);', $script);
        $this->assertLessThan(
            strpos($script, 'let memory = { pages: [], click: null };'),
            strpos($script, 'const declared = normalize('),
            'the declared option wins over what the tab remembers, which a new window ignores'
        );
        $this->assertGreaterThan(
            strpos($script, "const screen = normalize("),
            strpos($script, 'const declared = normalize('),
            'a page that is in the menu keeps its own option'
        );
        /* Opened from the Informe conciliación in a new window; its own option is hidden. */
        $this->assertStringContainsString("\$data['menu_option'] = self::OPTION;", $controller);
        $this->assertStringContainsString("private const string OPTION = 'contabilidad/reportes/informe-conciliacion';", $controller);
    }

    /** They hang from a menu page and open in windows of their own, for example from the trial balance. */
    public function test_the_ledgers_and_official_books_declare_the_option_they_hang_from(): void
    {
        $options = [
            'contabilidad/reportes/auxiliares/menu' => ['AuxiliarCuenta', 'AuxiliarCuentas', 'AuxiliarCuentaTercero', 'AuxiliarTercero', 'AuxiliarTerceroCuenta', 'BalancePruebaTerceros', 'MovimientosPeriodo'],
            'contabilidad/reportes/libros-oficiales/menu' => ['LibroDiario', 'LibroMayor'],
        ];
        foreach ($options as $option => $screens) {
            foreach ($screens as $screen) {
                $controller = (string) file_get_contents(dirname(__DIR__, 2)."/app/Http/Controllers/Contabilidad/Reportes/{$screen}Controller.php");
                $this->assertStringContainsString("private const string OPTION = '{$option}';", $controller, $screen);
                $this->assertMatchesRegularExpression("~'menu_option'(\] =| =>) self::OPTION~", $controller, $screen);
            }
        }
    }

    #[RunInSeparateProcess]
    public function test_the_help_button_asks_for_the_help_of_the_pages_module(): void
    {
        $html = $this->render(['usuario' => 'a', 'perfil' => 'b']);

        $this->assertStringContainsString('onclick="toggleTopBarHelp(this)" data-url="http://demo.test/financiero/principal/ayuda-rapida?modulo=14"', $html);
        $this->assertStringContainsString('data-home-url="http://demo.test/financiero/principal/ayuda"', $html);
        $this->assertStringContainsString('<div class="top-bar-panel d-none">', $html);
    }

    #[RunInSeparateProcess]
    public function test_outside_a_module_the_help_button_asks_for_the_general_help(): void
    {
        $html = $this->render(['usuario' => 'a', 'perfil' => 'b'], moduleId: null);

        $this->assertStringContainsString('data-url="http://demo.test/financiero/principal/ayuda-rapida"', $html);
    }

    #[RunInSeparateProcess]
    public function test_a_closed_session_has_no_help_button(): void
    {
        $this->assertStringNotContainsString('toggleTopBarHelp', $this->render([]));
    }

    public function test_the_help_panel_writes_its_texts_without_html(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/css/programas.js');
        preg_match('~function toggleTopBarHelp\(.*?\n}\n\nfunction renderTopBarHelp\(.*?\n}~s', $script, $match);

        $this->assertNotSame([], $match);
        $this->assertStringNotContainsString('innerHTML', $match[0]);
        $this->assertStringContainsString('anchor.textContent = article.title;', $match[0]);
        $this->assertStringContainsString('anchor.rel = "noopener";', $match[0]);
    }

    public function test_a_long_entity_name_gives_way_to_its_acronym_and_stays_in_the_tooltip(): void
    {
        $html = $this->render(['nickusu' => 'x'], entity: 'INSTITUTO MUNICIPAL DE DEPORTE, RECREACIÓN, CULTURA Y TURISMO DE PUERTO LÓPEZ');

        $this->assertStringContainsString('<span class="top-bar-name">IMDERCUT</span>', $html);
        $this->assertStringContainsString('title="Instituto Municipal de Deporte, Recreación, Cultura y Turismo de Puerto López · NIT 892000812"', $html);
        $this->assertStringContainsString('<span class="top-bar-name">Municipio de Cubarral</span>', $this->render(['nickusu' => 'x']));
    }

    public function test_both_headers_print_the_shared_bar(): void
    {
        $root = dirname(__DIR__, 2);

        foreach (['headerAdmin', 'legacyHeader'] as $template) {
            $source = (string) file_get_contents($root.'/Vistas/Templates/'.$template.'.php');
            $this->assertStringContainsString("require __DIR__.'/Components/topBar.php';", $source);
            $this->assertStringContainsString("\$topBarModuleId = isset(\$arrModulo['id']) ? (int) \$arrModulo['id'] : null;", $source);
            $this->assertStringContainsString('SELECT razonsocial,nit,sigla FROM configbasica', $source);
            $this->assertStringContainsString('$topBarAcronym = ', $source);
            $this->assertStringNotContainsString('<header', $source);
        }
    }

    /**
     * @param  array<string, string>  $session
     */
    private function render(array $session, string $module = 'Tesorería', string $entity = 'MUNICIPIO DE CUBARRAL', bool $menuToggle = true, ?int $moduleId = 14): string
    {
        $_SESSION = $session;
        $topBarModuleId = $moduleId;
        $topBarUrl = 'http://demo.test/financiero';
        $topBarModule = $module;
        $topBarEntity = $entity;
        $topBarNit = '892000812';
        $topBarAcronym = 'IMDERCUT';
        $topBarLogo = 'http://demo.test/financiero/assets/img/escudo.png';
        $topBarPhoto = 'http://demo.test/financiero/assets/img/foto.png';
        $topBarMenuToggle = $menuToggle;

        ob_start();
        require dirname(__DIR__, 2).'/Vistas/Templates/Components/topBar.php';

        return (string) ob_get_clean();
    }

    public function test_the_module_cover_page_takes_no_option_from_the_page_before_it(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/Components/sidebarState.php');

        $this->assertStringContainsString('const isModuleCover = /\/principal\/modulo(\/|$)/.test(page);', $script);
        $this->assertStringContainsString('if (!current && !isModuleCover) {', $script);
    }
}
