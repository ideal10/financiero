<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use App\Storage;
use App\Storage\Zone;
use Modules\GestionHumana\Contrato\ArchivoContrato;
use Modules\GestionHumana\Contrato\InvalidContrato;
use PHPUnit\Framework\TestCase;

final class ArchivoContratoTest extends TestCase
{
    private ArchivoContrato $archivos;

    protected function setUp(): void
    {
        Storage::fake();
        ini_set('error_log', '/dev/null');
        $this->archivos = new ArchivoContrato(Storage::forTenant('01JBCD2V8Q4R7S9T1W3X5Y7Z9A', Zone::Uploads));
    }

    public function test_guarda_un_pdf_con_un_nombre_que_no_repite_y_se_puede_descartar(): void
    {
        $nombre = $this->archivos->guardar($this->archivo('%PDF-1.7'));

        $this->assertMatchesRegularExpression('/^contrato_[0-9a-f]{24}\.pdf$/', $nombre);
        $this->assertNotNull($this->archivos->url($nombre));
        $this->archivos->descartar($nombre);
        $this->assertNull($this->archivos->url($nombre));
    }

    public function test_adjuntarlo_no_es_obligatorio(): void
    {
        $this->assertSame('', $this->archivos->guardar(null));
        $this->assertSame('', $this->archivos->guardar(['error' => UPLOAD_ERR_NO_FILE]));
        $this->assertNull($this->archivos->url(''));
    }

    public function test_no_acepta_otra_cosa_aunque_se_llame_pdf(): void
    {
        $this->expectException(InvalidContrato::class);
        $this->archivos->guardar($this->archivo('<?php echo 1;'));
    }

    public function test_no_acepta_uno_de_mas_de_10_mb(): void
    {
        $this->expectExceptionMessage('El máximo es 10 MB.');
        $this->archivos->guardar(['size' => 11 * 1024 * 1024] + $this->archivo('%PDF-1.7'));
    }

    /** @return array{name: string, tmp_name: string, error: int, size: int} */
    private function archivo(string $contenido): array
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'contrato');
        file_put_contents($ruta, $contenido);

        return ['name' => 'firmado.pdf', 'tmp_name' => $ruta, 'error' => UPLOAD_ERR_OK, 'size' => strlen($contenido)];
    }
}
