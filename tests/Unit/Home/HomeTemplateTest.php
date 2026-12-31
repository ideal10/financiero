<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use App\Home\Publications\Importance;
use App\Home\Publications\Publication;
use App\Home\Publications\PublicationSource;
use Modules\Mipg\Agenda\Evento;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Renders Vistas/General/inicio.php with stand-ins for the layout helpers,
 * in a process of its own since they are global functions.
 */
#[RunTestsInSeparateProcesses]
final class HomeTemplateTest extends TestCase
{
    public function test_modules_the_user_may_open_are_links_and_the_rest_stay_greyed_out(): void
    {
        $html = $this->render(['modules' => [
            ['name' => 'Tesorería', 'description' => 'Recaudo y pagos', 'imageUrl' => '/img/teso.webp', 'href' => 'http://app/principal/modulo/tesoreria', 'canOpen' => true],
            ['name' => 'Nómina', 'description' => 'Liquidación', 'imageUrl' => '/img/nomina.webp', 'href' => 'http://app/principal/modulo/nomina', 'canOpen' => false],
        ]]);

        $this->assertStringContainsString('<a href="http://app/principal/modulo/tesoreria" class="home-module" title="Recaudo y pagos">', $html);
        $this->assertStringContainsString('<div class="home-module is-disabled" title="Liquidación" aria-disabled="true">', $html);
        $this->assertStringNotContainsString('principal/modulo/nomina', $html);
        $this->assertSame(2, substr_count($html, '<div class="home-module-overlay"><h2>'));
        $this->assertSame(1, substr_count($html, '<span class="btn btn-primary">Entrar</span>'));
    }

    public function test_every_module_gets_a_card_even_past_two_rows_of_seven(): void
    {
        $modules = array_map(
            static fn (int $n): array => ['name' => "Módulo {$n}", 'description' => '', 'imageUrl' => "/img/{$n}.webp", 'href' => "http://app/m{$n}", 'canOpen' => true],
            range(1, 16)
        );

        $html = $this->render(['modules' => $modules]);

        $this->assertSame(16, substr_count($html, 'class="home-module"'));
    }

    public function test_module_text_is_escaped(): void
    {
        $html = $this->render(['modules' => [
            ['name' => '<b>Contabilidad</b>', 'description' => 'Balances "y" más', 'imageUrl' => '/img/a.webp?x=1&y=2', 'href' => 'http://app/m', 'canOpen' => true],
        ]]);

        $this->assertStringContainsString('<h2>&lt;b&gt;Contabilidad&lt;/b&gt;</h2>', $html);
        $this->assertStringContainsString('alt="&lt;b&gt;Contabilidad&lt;/b&gt;"', $html);
        $this->assertStringContainsString('src="/img/a.webp?x=1&amp;y=2"', $html);
        $this->assertStringContainsString('title="Balances &quot;y&quot; más"', $html);
        $this->assertStringNotContainsString('<b>Contabilidad</b>', $html);
    }

    public function test_each_panel_lists_its_first_ten_in_a_scrolling_window_and_links_to_all_when_there_are_more_and_always_for_publications(): void
    {
        $tasks = array_map(
            static fn (int $n): array => ['date' => sprintf('2026-12-%02d', $n), 'description' => "Tarea {$n}", 'url' => "mipg/procesos/tareas/buscar?tarea={$n}"],
            range(1, 11)
        );

        $html = $this->render([
            'tasks' => $tasks,
            'eventos' => [new Evento('2026-12-15', '14:30:00', '15:30:00', 'R', 'A', 'Comité <fiscal>', id: 7)],
            'tiposEvento' => ['R' => (object) ['label' => 'Reunión']],
            'prioridadesEvento' => ['A' => (object) ['color' => 'red']],
            'publications' => [new Publication(PublicationSource::Entity, 9, 'Cierre <fiscal>', '2026-12-01', null, Importance::Normal, '/uploads/cierre.webp', '<p>x</p>', null)],
        ]);

        $this->assertSame(10, substr_count($html, 'href="http://app/mipg/procesos/tareas/buscar?tarea='));
        $this->assertSame(3, substr_count($html, '<div class="home-panel-viewport" data-ticker>'."\n".'            <ul class="home-panel-list">'));
        $this->assertStringContainsString('<a href="http://app/mipg/procesos/tareas/buscar?tarea=1" target="_blank"><span class="home-panel-date">01/12/2026</span><span class="home-panel-text">Tarea 1</span></a>', $html);
        $this->assertStringNotContainsString('Tarea 11', $html);
        $this->assertStringContainsString('<a class="home-panel-more" href="http://app/mipg/procesos/tareas/buscar" target="_blank">Ver todo (11)</a>', $html);
        $this->assertStringContainsString('Reunión - Comité &lt;fiscal&gt;', $html);
        $this->assertStringContainsString('href="http://app/mipg/procesos/agenda?evento=7"', $html);
        // 15:30 in Bogotá: inicio.js takes the event off the panel then.
        $this->assertStringContainsString('<li data-ends-at="'.gmmktime(20, 30, 0, 12, 15, 2026).'">', $html);
        $this->assertStringContainsString('<a href="http://app/principal/publicaciones/entidad/9" data-publication-dialog="publication-entidad-9">', $html);
        $this->assertStringContainsString('<img src="/uploads/cierre.webp" alt="" loading="lazy">', $html);
        $this->assertStringContainsString('Cierre &lt;fiscal&gt;', $html);
        $this->assertStringNotContainsString('Crear +</a>', $html);
        $this->assertStringNotContainsString('id="publication-announcement"', $html);
        $this->assertStringContainsString('<a class="home-panel-more" href="http://app/principal/publicaciones">Ver todo (1)</a>', $html);
        $this->assertSame(2, substr_count($html, 'home-panel-more'));
    }

    public function test_only_who_can_assign_tasks_gets_the_link_to_create_one(): void
    {
        $this->assertStringContainsString('http://app/mipg/procesos/tareas/crear', $this->render(['canCreateTask' => true]));
        $this->assertStringNotContainsString('mipg/procesos/tareas/crear', $this->render([]));
    }

    public function test_empty_panels_say_so(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('No tiene tareas pendientes.', $html);
        $this->assertStringContainsString('No tiene eventos próximos.', $html);
        $this->assertStringContainsString('No hay publicaciones.', $html);
        $this->assertStringNotContainsString('home-panel-list', $html);
        $this->assertStringNotContainsString('marquee', $html);
    }

    public function test_the_home_page_leaves_the_favourites_and_the_search_to_the_toolbar(): void
    {
        $html = $this->render([]);

        $this->assertStringContainsString('<div class="home">', $html);
        $this->assertStringNotContainsString('favorites', $html);
        $this->assertStringNotContainsString('type="search"', $html);
        $this->assertStringContainsString('<div class="home-modules" v-pre>', $html);
    }

    public function test_short_cards_shrink_the_name_band_with_its_padding_so_the_description_stays_hidden(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 3).'/css/style.css');
        preg_match('~\n\.home-module-overlay\{(.*?)\}~s', $css, $overlay);
        preg_match('~@container home-module \(max-height: 190px\)\{\s*\.home-module-overlay\{\s*--module-gap: 0\.25rem;~', $css, $shortCards);

        $this->assertStringContainsString('--module-band: calc(1.25rem + 2 * var(--module-gap));', $overlay[1] ?? '');
        $this->assertStringContainsString('transform: translateY(calc(100% - var(--module-band)));', $overlay[1] ?? '');
        $this->assertNotEmpty($shortCards);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function test_general_and_standing_out_publications_are_marked_and_creating_needs_permission(): void
    {
        $html = $this->render([
            'publications' => [
                new Publication(PublicationSource::General, 4, 'Cierre de vigencia', '2026-12-15', null, Importance::Important, null, '<p>g</p>', null),
            ],
            'canCreatePublication' => true,
        ]);

        $this->assertStringContainsString('<li class="is-important"><a href="http://app/principal/publicaciones/general/4" data-publication-dialog="publication-general-4">', $html);
        $this->assertStringContainsString('<dialog class="publication-dialog is-important" id="publication-general-4"', $html);
        $this->assertStringContainsString('<span class="publication-source">General</span>', $html);
        $this->assertStringContainsString('<span class="publication-importance is-important">Importante</span>', $html);
        $this->assertStringContainsString('<a class="btn btn-primary" href="http://app/mipg/procesos/publicaciones/crear">Crear +</a>', $html);
    }

    public function test_urgent_publications_are_announced_in_a_dialog(): void
    {
        $html = $this->render([
            'announcements' => [
                new Publication(PublicationSource::General, 4, 'Cierre <hoy>', '2026-12-15', null, Importance::Urgent, 'https://ideal-10.com/c.jpg', '<p><strong>Atención</strong></p>', 'https://ideal-10.com/cierre'),
            ],
        ]);

        $this->assertStringContainsString('<dialog class="publication-dialog is-urgent" id="publication-announcement"', $html);
        $this->assertStringContainsString('data-acknowledge-url="http://app/General/Inicio/entendido"', $html);
        $this->assertStringContainsString('<span>Anuncio importante</span>', $html);
        $this->assertStringContainsString('Cierre &lt;hoy&gt;</h2>', $html);
        $this->assertStringContainsString('<p><strong>Atención</strong></p>', $html);
        $this->assertStringContainsString('href="https://ideal-10.com/cierre" target="_blank" rel="noopener noreferrer"', $html);
    }

    private function render(array $data): string
    {
        if (! defined('URL')) {
            define('URL', 'http://app');
        }
        if (! function_exists('headerAdmin')) {
            eval('function headerAdmin($data) {} function footerAdmin($data) {}');
        }

        ob_start();
        require dirname(__DIR__, 3).'/Vistas/General/inicio.php';

        return (string) ob_get_clean();
    }
}
