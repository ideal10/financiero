<?php

declare(strict_types=1);

namespace Tests\Unit\Home;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * Renders Vistas/General/modulo.php, the module cover page, with stand-ins
 * for the layout helpers, in a process of its own since they are global
 * functions.
 */
#[RunTestsInSeparateProcesses]
final class ModuleCoverTemplateTest extends TestCase
{
    public function test_it_shows_the_module_cover_name_and_description(): void
    {
        $html = $this->render(['name' => 'Contabilidad', 'description' => 'Comprobantes y estados financieros', 'imageUrl' => '/img/modulo_cont.webp']);

        $this->assertStringContainsString('src="/img/modulo_cont.webp" alt="Contabilidad"', $html);
        $this->assertStringContainsString('<h1>Contabilidad</h1>', $html);
        $this->assertStringContainsString('<p class="fs-4">Comprobantes y estados financieros</p>', $html);
        $this->assertStringContainsString('<a id="website" href="https://ideal-10.com/enlaces_de_interes" target="_blank" rel="noopener"', $html);
    }

    public function test_the_module_text_is_escaped(): void
    {
        $html = $this->render(['name' => '<b>Almacén</b>', 'description' => 'Entradas "y" salidas', 'imageUrl' => '/img/a.webp?x=1&y=2']);

        $this->assertStringContainsString('<h1>&lt;b&gt;Almacén&lt;/b&gt;</h1>', $html);
        $this->assertStringContainsString('alt="&lt;b&gt;Almacén&lt;/b&gt;"', $html);
        $this->assertStringContainsString('src="/img/a.webp?x=1&amp;y=2"', $html);
        $this->assertStringContainsString('<p class="fs-4">Entradas &quot;y&quot; salidas</p>', $html);
        $this->assertStringNotContainsString('<b>Almacén</b>', $html);
    }

    /**
     * @param  array{name: string, description: string, imageUrl: string}  $cover
     */
    private function render(array $cover): string
    {
        if (! function_exists('headerAdmin')) {
            eval('function headerAdmin($data) {} function footerAdmin($data) {}');
        }

        $data = ['cover' => $cover];
        ob_start();
        require dirname(__DIR__, 3).'/Vistas/General/modulo.php';

        return (string) ob_get_clean();
    }
}
