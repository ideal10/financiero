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

    public function test_the_page_loads_no_style_sheet_but_the_one_of_the_library(): void
    {
        $template = $this->read('Vistas/Templates/stylebook.php');
        preg_match_all('~<link rel="stylesheet" href="([^"]*"[^"]*"[^"]*)"~', $template, $sheets);

        $this->assertSame(['<?= $asset("{$library}/stylebook.min.css") ?>'], $sheets[1]);
        $this->assertSame(1, substr_count($template, 'rel="stylesheet"'));
        $this->assertStringNotContainsString('<style', $template);
        $this->assertStringContainsString('<body class="ui-root">', $template, 'the library takes the margin of the browser away');
    }

    public function test_the_page_loads_the_library_before_the_screen_and_waits_for_the_screen_to_paint(): void
    {
        $template = $this->read('Vistas/Templates/stylebook.php');

        $this->assertDoesNotMatchRegularExpression('~bootstrap|sweetalert|headerAdmin\.php~i', $template);
        $this->assertLessThan(strpos($template, 'stylebook.global.js'), strpos($template, 'vue.global.prod.js'));
        /* A module runs after the classic scripts, wherever it is; only in the head can it hold the first paint. */
        $this->assertStringContainsString('<script type="module" blocking="render" src="<?= $asset("assets/js/{$data[\'js\']}") ?>"></script>', $template);
        $this->assertLessThan(strpos($template, '</head>'), strpos($template, 'type="module"'));
        $this->assertMatchesRegularExpression('~<script src="[^>]*frame_state\.js~', $template);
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

    public function test_every_page_puts_the_choices_of_the_appearance_before_it_paints(): void
    {
        $stylebook = $this->read('Vistas/Templates/stylebook.php');
        $appFrame = $this->read('Vistas/Templates/Components/appFrame.php');

        $this->assertLessThan(strpos($stylebook, '</head>'), strpos($stylebook, '/Components/appearance.php'));
        $this->assertLessThan(strpos($appFrame, '<ui-frame<?='), strpos($appFrame, '/appearance.php'));
        $this->assertSame(['uiFont', 'uiColors', 'uiText', 'uiDensity'], $this->paintedChoices());
    }

    public function test_the_choices_of_the_appearance_are_the_ones_the_library_offers(): void
    {
        $library = self::ROOT.'/node_modules/@ideal10/stylebook';
        if (! is_dir($library)) {
            $this->markTestSkipped('node_modules is not installed.');
        }
        $this->assertFileExists($library.'/dist/stylebook.frame.js');
        $this->assertFileExists($library.'/src/components/UiAppearance.vue');
        preg_match_all('~key: [\'"](ui\w+)[\'"]~', (string) file_get_contents($library.'/src/components/UiAppearance.vue'), $offered);

        $this->assertSame($offered[1], $this->paintedChoices());
    }

    /** Before 0.8.0 the library has no stylebook.frame.js nor UiAppFrame, and no page would have a menu. */
    public function test_the_version_of_the_library_has_the_frame(): void
    {
        foreach (['package.json', 'package-lock.json'] as $file) {
            $this->assertSame(1, preg_match('~"@ideal10/stylebook": "[^"]+/v(\d+\.\d+\.\d+)\.tar\.gz"~', $this->read($file), $version), $file);
            $this->assertTrue(version_compare($version[1], '0.8.0', '>='), "{$file} has the library {$version[1]}, and the menu of every page needs 0.8.0");
        }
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

    /**
     * @return list<string>
     */
    private function paintedChoices(): array
    {
        preg_match('~\[([^\]]+)\]\.forEach~', $this->read('Vistas/Templates/Components/appearance.php'), $painted);

        return explode("', '", trim($painted[1], "'"));
    }

    private function read(string $path): string
    {
        return (string) file_get_contents(self::ROOT.'/'.$path);
    }
}
