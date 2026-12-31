<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Stylebook\ModuleGraph;
use PHPUnit\Framework\TestCase;

final class ModuleGraphTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir().'/module-graph-'.bin2hex(random_bytes(6));
        mkdir($this->root.'/js/shared', 0777, true);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), [...(array) glob($this->root.'/js/*.js'), ...(array) glob($this->root.'/js/shared/*.js')]);
        rmdir($this->root.'/js/shared');
        rmdir($this->root.'/js');
        rmdir($this->root);
    }

    public function test_it_follows_every_kind_of_import_once_even_in_a_circle(): void
    {
        $this->write('js/screen.js', "import {\n    a,\n    b,\n} from \"./shared/index.js\";\nimport './side.js';\nimport \"./shared/index.js\";");
        $this->write('js/shared/index.js', "export { a } from \"./a.js\";\nexport * from '../side.js';");
        $this->write('js/shared/a.js', 'import * as all from "./index.js";');
        $this->write('js/side.js', '');

        $this->assertSame(['js/shared/index.js', 'js/side.js', 'js/shared/a.js'], $this->graph('/js/screen.js'));
    }

    public function test_it_leaves_out_what_loads_later_what_is_missing_and_what_is_only_text(): void
    {
        $this->write('js/side.js', '');
        $this->write('js/screen.js', implode("\n", [
            'import "./missing.js";',
            'const later = () => import("./side.js");',
            '/** @param {import("./side.js").Side} side */',
            '// import "./side.js";',
            'export const path = "./side.js";',
        ]));

        $this->assertSame([], $this->graph('js/screen.js'));
        $this->assertSame([], $this->graph('js/missing.js'));
    }

    public function test_it_finds_the_shared_pieces_of_a_real_screen(): void
    {
        $imports = (new ModuleGraph(dirname(__DIR__, 3)))->importsOf('assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_buscar.js');

        $this->assertContains('assets/js/stylebook/index.js', $imports);
        $this->assertContains('assets/js/stylebook/frame.js', $imports);
    }

    /**
     * @return list<string>
     */
    private function graph(string $script): array
    {
        return (new ModuleGraph($this->root))->importsOf($script);
    }

    private function write(string $file, string $source): void
    {
        file_put_contents("{$this->root}/{$file}", $source);
    }
}
