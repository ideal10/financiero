<?php

declare(strict_types=1);

namespace Tests\Unit;

use ErrorException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Renders Vistas/Templates/navButtons.php, turning every PHP warning,
 * notice or deprecation into a failure so the template stays PHP 8.5 clean.
 */
final class NavButtonsTemplateTest extends TestCase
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
    public function test_it_renders_without_menu_options_in_the_session(): void
    {
        $html = $this->render();

        $this->assertStringContainsString('id="searchInputOption"', $html);
        $this->assertStringNotContainsString('<li class="p-1 border-radius">', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_search_lists_only_the_options_the_user_can_read(): void
    {
        $_SESSION['opciones'] = [
            ['id_opcion' => '30', 'url' => 'https://demo.test/teso-ingresos.php', 'nom_opcion' => 'Ingresos', 'r' => 1],
            ['id_opcion' => '31', 'url' => 'https://demo.test/teso-egresos.php', 'nom_opcion' => 'Egresos', 'r' => 0],
            ['id_opcion' => '32', 'url' => 'https://demo.test/teso-sin-permiso.php', 'nom_opcion' => 'Sin permiso'],
        ];

        $html = $this->render();

        $this->assertStringContainsString('href="https://demo.test/teso-ingresos.php"><span class="menu-search-name">Ingresos</span>', $html);
        $this->assertStringNotContainsString('Egresos', $html);
        $this->assertStringNotContainsString('Sin permiso', $html);
    }

    #[RunInSeparateProcess]
    public function test_each_search_option_has_a_star_lit_when_the_user_pinned_it(): void
    {
        $_SESSION['id'] = '7';
        $_SESSION['favoriteOptionIds'] = ['user' => 7, 'ids' => [31]];
        $_SESSION['opciones'] = [
            ['id_opcion' => '30', 'url' => 'https://demo.test/teso-ingresos.php', 'nom_opcion' => 'Ingresos', 'r' => true],
            ['id_opcion' => '31', 'url' => 'https://demo.test/teso-egresos.php', 'nom_opcion' => 'Egresos', 'r' => true],
        ];

        $html = $this->render();

        $this->assertStringContainsString('<button type="button" class="menu-search-star" data-option-id="30" title="Agregar a favoritos" aria-pressed="false" onclick="toggleOptionFavorite(this)">', $html);
        $this->assertStringContainsString('<button type="button" class="menu-search-star is-on" data-option-id="31" title="Quitar de favoritos" aria-pressed="true"', $html);
        preg_match('~<ul class="menu-favorites-list">(.*?)</ul>~s', $html, $favourites);
        $this->assertStringContainsString('<a href="https://demo.test/teso-egresos.php"><span class="menu-favorites-name">Egresos</span><span class="menu-favorites-module"></span></a>', $favourites[1] ?? '');
        $this->assertStringNotContainsString('Ingresos', $favourites[1] ?? '');
        $this->assertStringContainsString('<p class="menu-favorites-empty d-none">', $html);
        $this->assertStringContainsString('<div class="menu-favorites-header">Favoritos <span class="menu-favorites-count">1</span></div>', $html);
        $this->assertStringNotContainsString('dropdown-content', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_delete_button_shows_only_on_the_screens_that_ask_for_it(): void
    {
        $this->assertStringNotContainsString('<span>Eliminar</span>', $this->render());

        $html = $this->render(['eliminar' => ['mostrar' => true, 'evento' => 'v-if="isAuxiliar" @click', 'funcion' => 'eliminar()']]);

        $this->assertStringContainsString('<button type="button" v-if="isAuxiliar" @click="eliminar()" class="btn btn-danger', $html);
    }

    #[RunInSeparateProcess]
    public function test_without_favourites_the_list_says_how_to_add_one_and_names_are_escaped(): void
    {
        $_SESSION['id'] = '7';
        $_SESSION['favoriteOptionIds'] = ['user' => 7, 'ids' => []];
        $_SESSION['opciones'] = [['id_opcion' => '30', 'url' => 'https://demo.test/x.php?a=1&b=2', 'nom_opcion' => '<b>Ingresos</b>', 'r' => 1]];

        $html = $this->render();

        $this->assertMatchesRegularExpression('~<ul class="menu-favorites-list">\s*</ul>~', $html);
        $this->assertStringContainsString('<span class="menu-favorites-count">0</span>', $html);
        $this->assertStringContainsString('<li class="menu-search-empty d-none">No hay opciones que coincidan.</li>', $html);
        $this->assertStringContainsString('<p class="menu-favorites-empty"><svg', $html);
        $this->assertStringContainsString('Marque una opción con la estrella del Buscar para tenerla aquí.</p>', $html);
        $this->assertStringContainsString('href="https://demo.test/x.php?a=1&amp;b=2"><span class="menu-search-name">&lt;b&gt;Ingresos&lt;/b&gt;</span>', $html);
    }

    public function test_the_search_results_grow_to_the_left_of_the_search_box_not_past_the_window(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/css/style.css');
        preg_match('~\n\.menu-search-container\{(.*?)\}~s', $css, $panel);

        $this->assertStringContainsString('right: 0;', $panel[1] ?? '');
        $this->assertStringNotContainsString('left:', $panel[1] ?? '');
        $this->assertStringContainsString('min-width: min(20rem, calc(100vw - 2rem));', $panel[1] ?? '');
    }

    public function test_the_search_results_close_on_a_click_outside_not_when_the_mouse_leaves(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/css/programas.js');

        $this->assertStringNotContainsString('"mouseleave"', $script);
        $this->assertStringContainsString("if (search && !search.contains(event.target)) {\n\t\tsearch.querySelector(\".menu-search-container\")?.classList.add(\"d-none\");", $script);
    }

    public function test_the_favourites_button_is_laid_out_like_the_other_toolbar_buttons(): void
    {
        $html = $this->render(['nuevo' => ['mostrar' => true, 'nombre' => '', 'url' => '']]);

        $this->assertMatchesRegularExpression('~<button type="button" [^>]*class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">\s*<span>Nuevo</span>\s*<svg~', $html);
        $this->assertMatchesRegularExpression('~<button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center h-100" title="Opciones favoritas"[^>]*>\s*<span>Favoritos</span>\s*<svg~', $html);
    }

    public function test_hidden_buttons_are_left_out_and_shown_ones_use_their_default_label(): void
    {
        $html = $this->render(['guardar' => ['mostrar' => true, 'nombre' => '', 'url' => '', 'funcion' => 'save()']]);

        $this->assertStringContainsString('@click="save()"', $html);
        $this->assertStringContainsString('<span>Guardar</span>', $html);
        $this->assertStringNotContainsString('<span>Nuevo</span>', $html);
    }

    #[RunInSeparateProcess]
    public function test_the_new_window_opens_the_module_of_the_current_option(): void
    {
        $_SESSION['permisos'] = ['ruta_modulo' => 'https://demo.test/principal/modulo/contabilidad', 'modulo' => 3];

        $html = $this->render(['ventana' => ['nombre' => '', 'url' => 'https://demo.test/teso-principal']]);

        $this->assertStringContainsString("window.open('https://demo.test/principal/modulo/contabilidad','','')", $html);
    }

    #[RunInSeparateProcess]
    public function test_the_new_window_falls_back_to_the_page_url_when_the_session_has_no_module_route(): void
    {
        // Entering a module right after login leaves only the module id.
        $_SESSION['permisos'] = ['modulo' => 3];

        $html = $this->render(['ventana' => ['nombre' => '', 'url' => 'https://demo.test/principal/modulo/contabilidad']]);

        $this->assertStringContainsString("window.open('https://demo.test/principal/modulo/contabilidad','','')", $html);
        $this->assertStringNotContainsString("window.open('',", $html);
    }

    #[RunInSeparateProcess]
    public function test_the_new_window_opens_the_home_page_when_nothing_names_a_module(): void
    {
        $html = $this->render();

        $this->assertStringContainsString("window.open('https://demo.test/principal/inicio','','')", $html);
    }

    /**
     * @param  array<string, array<string, mixed>>  $overrides
     */
    private function render(array $overrides = []): string
    {
        if (! defined('URL')) {
            define('URL', 'https://demo.test');
        }

        $buttons = ['nuevo', 'cargar', 'guardar', 'anular', 'estado', 'reflejar', 'buscar', 'duplicar_ventana', 'pdf', 'excel', 'csv', 'atras'];
        $data = ['botones' => ['ventana' => $overrides['ventana'] ?? ['nombre' => '', 'url' => ''], 'otros_botones' => []]];
        foreach ($buttons as $button) {
            $data['botones'][$button] = $overrides[$button] ?? ['mostrar' => false, 'nombre' => '', 'url' => ''];
        }

        /* A screen without it does not send the key. */
        if (isset($overrides['eliminar'])) {
            $data['botones']['eliminar'] = $overrides['eliminar'];
        }

        ob_start();
        try {
            require dirname(__DIR__, 2).'/Vistas/Templates/navButtons.php';
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
