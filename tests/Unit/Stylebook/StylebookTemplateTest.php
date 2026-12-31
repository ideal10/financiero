<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The rules of docs/stylebook.md that a file can break without an error.
 */
final class StylebookTemplateTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../..';

    public function test_the_page_loads_no_shared_style_or_script_and_the_library_before_the_screen(): void
    {
        $template = $this->read('Vistas/Templates/stylebook.php');

        $this->assertDoesNotMatchRegularExpression('~css/style\.css|bootstrap|sweetalert|headerAdmin\.php|buttons\.css~i', $template);
        $this->assertLessThan(strpos($template, 'stylebook.global.js'), strpos($template, 'vue.global.prod.js'));
        $this->assertLessThan(strpos($template, "\$data['js']"), strpos($template, 'stylebook.global.js'));
        $this->assertLessThan(strpos($template, '<body>'), strpos($template, 'documentElement.dataset'));
    }

    /** A map after the first module, or a preload of another address, is ignored or loads the files twice. */
    public function test_the_map_of_versions_goes_before_every_module(): void
    {
        $template = $this->read('Vistas/Templates/stylebook.php');
        $map = strpos($template, 'type="importmap"');

        $this->assertIsInt($map);
        $this->assertLessThan(strpos($template, 'rel="modulepreload"'), $map);
        $this->assertLessThan(strpos($template, 'type="module"'), $map);
    }

    public function test_the_page_puts_every_choice_of_the_appearance_before_it_paints(): void
    {
        preg_match_all('~key: "(ui\w+)"~', $this->read('assets/js/stylebook/appearance.js'), $offered);
        preg_match('~\[([^\]]+)\]\.forEach~', $this->read('Vistas/Templates/stylebook.php'), $painted);

        $this->assertNotEmpty($offered[1]);
        $this->assertSame($offered[1], explode("', '", trim($painted[1], "'")));
    }

    public function test_the_styles_only_use_variables_the_library_has(): void
    {
        $library = self::ROOT.'/node_modules/@ideal10/stylebook/src/css/tokens.css';
        if (! is_file($library)) {
            $this->markTestSkipped('node_modules is not installed.');
        }
        preg_match_all('~var\((--ui-[a-z-]+)~', $this->read('css/stylebook.css'), $used);
        preg_match_all('~(--ui-[a-z-]+):~', (string) file_get_contents($library), $defined);

        $this->assertNotEmpty($used[1]);
        $this->assertSame([], array_values(array_diff(array_unique($used[1]), $defined[1])));
    }

    public function test_a_screen_imports_the_shared_pieces_only_from_the_index(): void
    {
        $scripts = self::ROOT.'/assets/js';
        $folders = [];
        $broken = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scripts, FilesystemIterator::SKIP_DOTS)) as $file) {
            $path = substr((string) $file, strlen($scripts));
            $source = str_ends_with($path, '.js') && ! str_starts_with($path, '/stylebook/') ? (string) file_get_contents((string) $file) : '';
            if (preg_match_all('~from "[^"]*/stylebook/([^"]+)"~', $source, $imports) === 0) {
                continue;
            }
            $folders[] = dirname($path);
            if (array_diff($imports[1], ['index.js']) !== [] || preg_match('~window\.Stylebook|swal|style="~i', $source) === 1) {
                $broken[] = $path;
            }
        }

        $this->assertContains('/Presupuesto/Procesos/SolicitudCdp', $folders);
        $this->assertSame([], $broken);
    }

    private function read(string $path): string
    {
        return (string) file_get_contents(self::ROOT.'/'.$path);
    }
}
