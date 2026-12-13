<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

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

    public function test_each_panel_lists_its_first_five_and_links_to_all_when_there_are_more(): void
    {
        $tasks = array_map(
            static fn (int $n): array => ['date' => '2026-12-0'.$n, 'description' => "Tarea {$n}", 'url' => "plan-actareasresponder.php?idradicado={$n}&idresponsable=1"],
            range(1, 6)
        );

        $html = $this->render([
            'tasks' => $tasks,
            'eventos' => [(object) ['date' => '2026-12-15', 'startTime' => '14:30:00', 'typeCode' => 'R', 'priorityCode' => 'A', 'description' => 'Comité <fiscal>']],
            'tiposEvento' => ['R' => (object) ['label' => 'Reunión']],
            'prioridadesEvento' => ['A' => (object) ['color' => 'red']],
            'publications' => [['id' => 9, 'date' => '2026-12-01', 'title' => 'Cierre fiscal', 'imageFile' => 'cierre.webp']],
            'publicationImageUrl' => static fn (string $file): string => "/uploads/{$file}",
        ]);

        $this->assertSame(5, substr_count($html, 'href="plan-actareasresponder.php?'));
        $this->assertStringContainsString('<a href="plan-actareasresponder.php?idradicado=1&amp;idresponsable=1" target="_blank"><span class="home-panel-date">01/12/2026</span><span class="home-panel-text">Tarea 1</span></a>', $html);
        $this->assertStringNotContainsString('Tarea 6', $html);
        $this->assertStringContainsString('<a class="home-panel-more" href="http://app/plan-actareasbusca.php" target="_blank">Ver todo (6)</a>', $html);
        $this->assertStringContainsString('Reunión - Comité &lt;fiscal&gt;', $html);
        $this->assertStringContainsString('href="http://app/plan-agenda.php?fecha=2026-12-15"', $html);
        $this->assertStringContainsString('@click.prevent="loadContentIntoModal(9)"', $html);
        $this->assertStringContainsString('<img src="/uploads/cierre.webp" alt="" loading="lazy">', $html);
        $this->assertSame(1, substr_count($html, 'home-panel-more'));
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
