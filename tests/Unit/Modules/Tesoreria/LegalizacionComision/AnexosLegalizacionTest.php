<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\LegalizacionComision;

use App\Storage;
use Modules\Tesoreria\LegalizacionComision\AnexosLegalizacion;
use Modules\Tesoreria\LegalizacionComision\InvalidLegalizacionComision;
use PHPUnit\Framework\TestCase;

final class AnexosLegalizacionTest extends TestCase
{
    /** @var list<string> */
    private array $paths = [];

    protected function tearDown(): void
    {
        array_map(unlink(...), array_filter($this->paths, is_file(...)));
    }

    public function test_they_are_optional(): void
    {
        $files = $this->files();

        $this->assertSame([], $files->store(null, null));
        $this->assertSame([], $files->store(['name' => 'uno.pdf'], ['x']));
        $this->assertNull($files->url('anexos/legalizaciones/no-existe.pdf'));
        $this->assertNull($files->url('../../.env'));
    }

    public function test_it_refuses_what_is_not_a_named_pdf(): void
    {
        $pdf = $this->file('%PDF-1.7 ...');
        $php = $this->file('<?php echo 1;');
        foreach ([
            [$pdf, ' ', [], 'Escriba el nombre'],
            [$pdf, str_repeat('a', AnexosLegalizacion::NAME_LENGTH + 1), [], 'Escriba el nombre'],
            [$pdf, 'Factura', ['size' => [AnexosLegalizacion::MAX_BYTES + 1]], 'no puede pasar de 20 MB'],
            [$pdf, 'Factura', ['error' => [UPLOAD_ERR_INI_SIZE]], 'no puede pasar de 20 MB'],
            [$pdf, 'Factura', ['error' => [UPLOAD_ERR_PARTIAL]], 'No se pudo cargar'],
            // Se llama .pdf, pero no lo es.
            [$php, 'Factura', [], 'no es un PDF'],
            // El disco no admite una extensión que se pueda ejecutar.
            [$pdf, 'Factura', ['name' => ['shell.php.pdf']], 'No se pudo guardar'],
        ] as [$path, $name, $changes, $message]) {
            try {
                $this->files()->store($changes + ['name' => ['factura.pdf'], 'tmp_name' => [$path], 'error' => [UPLOAD_ERR_OK], 'size' => [10]], [$name]);
                $this->fail('Lo aceptó: '.$message);
            } catch (InvalidLegalizacionComision $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_it_stores_each_one_with_its_own_name_and_discards_them(): void
    {
        $files = $this->files();
        $stored = $files->store([
            'name' => ['factura.pdf', '../../informe final.pdf'],
            'tmp_name' => [$this->file('%PDF-1.7 a'), $this->file('%PDF-1.7 b')],
            'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
            'size' => [10, 10],
        ], ['Factura hotel', 'Informe']);

        $this->assertSame(['Factura hotel', 'Informe'], array_column($stored, 'name'));
        $this->assertMatchesRegularExpression('#^anexos/legalizaciones/[0-9a-f]{12}-factura\.pdf$#', $stored[0]['path']);
        $this->assertMatchesRegularExpression('#^anexos/legalizaciones/[0-9a-f]{12}-[^/]*\.pdf$#', $stored[1]['path']);
        $this->assertNotNull($files->url($stored[0]['path']));

        $files->discard($stored);
        $this->assertNull($files->url($stored[0]['path']));
    }

    private function files(): AnexosLegalizacion
    {
        Storage::fake();

        return new AnexosLegalizacion(Storage::uploads());
    }

    private function file(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'anexo');
        file_put_contents($path, $content);
        $this->paths[] = $path;

        return $path;
    }
}
