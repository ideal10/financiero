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

        $this->assertStringContainsString('<a href="http://app/principal/modulo/tesoreria" class="home-card" title="Recaudo y pagos">', $html);
        $this->assertStringContainsString('<div class="home-card is-disabled" title="Nómina: sin acceso" aria-disabled="true">', $html);
        $this->assertStringNotContainsString('principal/modulo/nomina', $html);
        $this->assertSame(2, substr_count($html, '<h2 class="home-card-name">'));
    }

    public function test_module_text_is_escaped(): void
    {
        $html = $this->render(['modules' => [
            ['name' => '<b>Contabilidad</b>', 'description' => 'Balances "y" más', 'imageUrl' => '/img/a.webp?x=1&y=2', 'href' => 'http://app/m', 'canOpen' => true],
        ]]);

        $this->assertStringContainsString('<span>&lt;b&gt;Contabilidad&lt;/b&gt;</span>', $html);
        $this->assertStringContainsString('alt="&lt;b&gt;Contabilidad&lt;/b&gt;"', $html);
        $this->assertStringContainsString('src="/img/a.webp?x=1&amp;y=2"', $html);
        $this->assertStringContainsString('title="Balances &quot;y&quot; más"', $html);
        $this->assertStringNotContainsString('<b>Contabilidad</b>', $html);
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
