<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * headerAdmin.php reads the entity from the database, so these checks read
 * the template source instead of rendering it.
 */
final class HeaderAdminTemplateTest extends TestCase
{
    public function test_v_cloak_hides_elements_over_layout_rules_that_set_display(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/headerAdmin.php');

        $this->assertMatchesRegularExpression('~\[v-cloak\]\s*\{\s*display\s*:\s*none\s*!important\s*;?\s*\}~', $source);
    }

    public function test_the_content_box_and_toolbar_wait_for_vue_unless_the_page_opts_out(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/headerAdmin.php');

        $this->assertStringContainsString("\$cloak = (!isset(\$data['cloak']) || \$data['cloak']) ? ' v-cloak' : '';", $source);
        $this->assertMatchesRegularExpression('~<div class="page-content[^"]*"<\?= \$cloak \?>>~', $source);
        $this->assertStringContainsString("<div<?= \$cloak ?>><?php getTemplate('navButtons',\$data); ?></div>", $source);
    }

    public function test_the_home_page_paints_with_the_header_without_vue(): void
    {
        $root = dirname(__DIR__, 2);
        $controller = (string) file_get_contents($root.'/app/Http/Controllers/General/InicioController.php');
        $view = (string) file_get_contents($root.'/Vistas/General/inicio.php');

        preg_match('~public function inicio\(\).*?getView\(\$this,\s*"inicio",\s*\$data\);~s', $controller, $home);
        $this->assertStringContainsString("\$data['cloak'] = false;", $home[0] ?? '');
        $this->assertStringNotContainsString('v-cloak', $view);
        $this->assertStringNotContainsString('@click', $view);
        $this->assertStringNotContainsString('new Vue', (string) file_get_contents($root.'/assets/js/inicio.js'));
    }

    public function test_the_vue_page_sidebar_options_carry_their_url_to_find_the_current_one(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/Librerias/core/Helpers.php');
        preg_match('~function menuOpciones\(.*?\n\s*function ~s', $source, $match);

        $this->assertSame(2, substr_count($match[0] ?? '', '<li class="dropdown-item'));
        $this->assertStringNotContainsString("\$opcion['comando']", $match[0] ?? '');
        /* The two dropdown options and the direct link of a menu (Predial). */
        $this->assertSame(3, substr_count($match[0] ?? '', 'data-url="\'.htmlspecialchars(URL."/".$ruta, ENT_QUOTES, \'UTF-8\').\'"'));
    }

    public function test_pages_swap_with_a_view_transition_that_keeps_the_sidebar_still(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 2).'/css/style.css');

        $this->assertMatchesRegularExpression('~@view-transition\s*\{\s*navigation:\s*auto;\s*\}~', $css);
        $this->assertMatchesRegularExpression('~\.menu-sidebar\s*\{\s*view-transition-name:\s*menu-sidebar;\s*\}~', $css);
    }

    public function test_pages_without_the_sidebar_skip_the_view_transition(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/headerAdmin.php');

        $this->assertStringContainsString(
            "<?php if(!\$isMenu){ ?><script> window.addEventListener('pagereveal', function (event) { if (event.viewTransition) { event.viewTransition.skipTransition(); } }); </script><?php } ?>",
            $source,
        );
        $this->assertLessThan(strpos($source, '</head>'), strpos($source, "addEventListener('pagereveal'"));
    }

    public function test_a_click_outside_closes_dropdowns_but_not_the_sidebar_groups(): void
    {
        $script = (string) file_get_contents(dirname(__DIR__, 2).'/css/programas.js');

        $this->assertStringContainsString(
            'document.querySelectorAll(".dropdown-container:not(.menu-sidebar .dropdown-container)")',
            $script
        );
    }

    public function test_the_module_cover_text_stays_under_the_fixed_header(): void
    {
        $root = dirname(__DIR__, 2);
        $view = (string) file_get_contents($root.'/Vistas/General/modulo.php');
        $css = (string) file_get_contents($root.'/css/style.css');

        $this->assertStringContainsString('class="position-absolute top-0 start-0 p-4 text-white module-cover-text"', $view);
        $this->assertDoesNotMatchRegularExpression('~class="[^"]*\bz-1\b~', $view);
        $this->assertMatchesRegularExpression('~\.module-cover \.module-cover-text\s*\{\s*z-index:\s*1;\s*\}~', $css);
    }

    public function test_the_page_title_is_centered(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/headerAdmin.php');

        $this->assertStringContainsString('<h2 class="titulos m-0 text-center"><?=$strTitulo?></h2>', $source);
    }

    public function test_only_a_screen_that_asks_for_the_stylebook_loads_it_after_the_shared_styles(): void
    {
        $root = dirname(__DIR__, 2);
        $header = (string) file_get_contents($root.'/Vistas/Templates/headerAdmin.php');
        $footer = (string) file_get_contents($root.'/Vistas/Templates/footerAdmin.php');

        $this->assertMatchesRegularExpression('~css/style\.css.*if\(!empty\(\$data\[\'stylebook\'\]\)\).*stylebook\.min\.css.*css/stylebook\.css.*<\?php } \?>~s', $header);
        $this->assertStringContainsString("<html lang=es<?= empty(\$data['stylebook']) ? '' : ' data-ui-density=\"compact\"' ?>>", $header);
        $this->assertMatchesRegularExpression('~vue\.global\.js"></script>\s*<\?php if\(!empty\(\$data\[\'stylebook\'\]\)\)\{ \?><script src="[^\n]*stylebook\.global\.js~', $footer);
        $this->assertLessThan(strpos($footer, "\$data['js']"), strpos($footer, 'stylebook.global.js'));
    }

    public function test_the_stylebook_bridge_only_uses_variables_the_library_has(): void
    {
        $root = dirname(__DIR__, 2);
        $library = $root.'/node_modules/@ideal10/stylebook/src/css/tokens.css';
        if (! is_file($library)) {
            $this->markTestSkipped('node_modules is not installed.');
        }
        preg_match_all('~var\((--ui-[a-z-]+)~', (string) file_get_contents($root.'/css/stylebook.css'), $used);
        preg_match_all('~(--ui-[a-z-]+):~', (string) file_get_contents($library), $defined);

        $this->assertNotEmpty($used[1]);
        $this->assertSame([], array_values(array_diff(array_unique($used[1]), $defined[1])));
    }

    public function test_a_search_or_create_screen_opens_with_the_card_of_its_form(): void
    {
        $card = $this->card(['titulo_pagina' => 'Recaudo de <prueba>'], ['seccion' => 'Tesorería › Recaudo', 'accion' => 'Buscar']);

        $this->assertStringContainsString('<h1>Recaudo de &lt;prueba&gt;</h1>', $card);
        $this->assertStringContainsString('<strong class="identidad-documento__accion">Buscar</strong>', $card);
        $this->assertStringNotContainsString(':class', $card);
        $this->assertStringNotContainsString('identidad-documento__datos', $card);
        $this->assertStringContainsString("if(!empty(\$data['seccion']))", (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/headerAdmin.php'));
    }

    public function test_the_card_of_a_document_takes_the_color_of_its_status(): void
    {
        $card = html_entity_decode($this->card(['titulo_pagina' => 'CDP'], [
            'seccion' => 'Presupuesto › Procesos',
            'listo' => 'objCdp.number',
            'numero' => ['nombre' => 'CDP', 'ir' => 'ir', 'anterior' => 'intAnterior', 'siguiente' => 'intSiguiente', 'texto' => 'intNumero'],
            'estado' => ['texto' => 'objCdp.statusName', 'clase' => 'strClase'],
            'datos' => ['Valor' => 'objCdp.total'],
        ]), ENT_QUOTES);

        $this->assertStringContainsString("<header class=\"identidad-documento\" :class=\"objCdp.number ? 'identidad-documento' + String(strClase).replace('badge-', '--') : ''\">", $card);
        $this->assertStringContainsString("<dd :class=\"String(strClase).replace('badge-', 'text-')\">{{ objCdp.statusName }}</dd>", $card);
        $this->assertStringContainsString(':disabled="!(intAnterior)" @click="ir(intAnterior)"', $card);
        $this->assertStringContainsString('<dt>Valor</dt><dd>{{ objCdp.total }}</dd>', $card);
        $this->assertStringNotContainsString('identidad-documento__accion', $card);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $identidad
     */
    private function card(array $data, array $identidad): string
    {
        ob_start();
        require dirname(__DIR__, 2).'/Vistas/Templates/identidad.php';

        return (string) ob_get_clean();
    }

    public function test_the_automatic_loading_wraps_fetch_before_the_screen_script_and_replaces_the_vue_one(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__, 2).'/Vistas/Templates/headerAdmin.php');

        $this->assertLessThan(strpos($source, '</head>'), strpos($source, '/js/utils/cargando.js'));
        /* Fuera de #myapp: Vue no lo compila y se ve aunque la pantalla no haya montado. */
        $this->assertLessThan(strpos($source, 'id="myapp"'), strpos($source, 'id="cargando-ideal"'));
        $this->assertMatchesRegularExpression('~if\(!\$cargandoAutomatico\)\{ \?>\s*<div class="loading-container" v-show="isLoading"~', $source);
    }
}
