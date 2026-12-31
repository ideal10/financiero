<?php

declare(strict_types=1);

namespace Tests\Unit;

use ErrorException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Renders the new interface templates legacy pages include through
 * getTemplateLegacy(), turning every PHP warning, notice or deprecation into
 * a failure. AppFrameTemplateTest has the menu and the top bar.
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

    public function test_the_first_paint_waits_for_the_top_bar_only_on_pages_that_print_it(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertStringContainsString('<div id="app-top-bar" hidden></div>', (string) file_get_contents($root.'/Vistas/Templates/Components/topBarMark.php'));
        $this->assertStringContainsString('<link rel="expect" href="#app-top-bar" blocking="render">', (string) file_get_contents($root.'/Vistas/Templates/headerAdmin.php'));
        $this->assertMatchesRegularExpression(
            "~link\\.href = '#app-top-bar';.*matches\\('div\\.d-flex'\\).*matches\\('\\.menu-sidebar'\\).*if \\(withoutSidebar\\) \\{\\s*link\\.remove\\(\\);~s",
            (string) file_get_contents($root.'/css/programas.js')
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
