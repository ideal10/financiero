<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotificacionEmbargo;

use App\Storage;
use Modules\Tesoreria\NotificacionEmbargo\ArchivoEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\Embargo;
use Modules\Tesoreria\NotificacionEmbargo\InvalidNotificacionEmbargo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArchivoEmbargoTest extends TestCase
{
    private const string OLD = 'informacion/proyectos/temp/'; // @storage-path

    protected function setUp(): void
    {
        Storage::fake();
    }

    public function test_sin_archivo_no_hay_nada_que_guardar(): void
    {
        $this->assertNull($this->files()->store(null));
        $this->assertNull($this->files()->store(['error' => UPLOAD_ERR_NO_FILE, 'name' => '']));
    }

    #[DataProvider('refused')]
    public function test_no_recibe(string $contents, int $size, int $error, string $message): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'emb');
        file_put_contents($path, $contents);
        try {
            $this->files()->store(['name' => 'oficio.pdf', 'tmp_name' => $path, 'size' => $size, 'error' => $error]);
            $this->fail('Se guardó');
        } catch (InvalidNotificacionEmbargo $e) {
            $this->assertSame($message, $e->getMessage());
        } finally {
            unlink($path);
        }
    }

    /**
     * @return iterable<string, array{string, int, int, string}>
     */
    public static function refused(): iterable
    {
        yield 'uno que no es PDF aunque se llame así' => ['<?php echo 1;', 13, UPLOAD_ERR_OK, ArchivoEmbargo::NOT_PDF];
        yield 'uno muy grande' => ['%PDF-1.4', ArchivoEmbargo::MAX_BYTES + 1, UPLOAD_ERR_OK, ArchivoEmbargo::TOO_BIG];
        yield 'uno que pasa el límite del servidor' => ['', 0, UPLOAD_ERR_INI_SIZE, ArchivoEmbargo::TOO_BIG];
        yield 'uno a medias' => ['', 0, UPLOAD_ERR_PARTIAL, ArchivoEmbargo::NOT_STORED];
    }

    public function test_guarda_el_pdf_en_los_archivos_privados(): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'emb');
        file_put_contents($path, '%PDF-1.4');
        $name = $this->files()->store(['name' => str_repeat('oficio ', 30).'.pdf', 'tmp_name' => $path, 'size' => 8, 'error' => UPLOAD_ERR_OK]);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{12}-oficio.*\.pdf$/', (string) $name);
        $this->assertLessThanOrEqual(100, mb_strlen((string) $name));
        $this->assertTrue(Storage::private()->exists('embargos/'.$name));
        $this->assertSame([], Storage::uploads()->files(self::OLD));
    }

    public function test_encuentra_los_nuevos_y_los_de_antes(): void
    {
        Storage::private()->put('embargos/0123456789ab-oficio.pdf', '%PDF-nuevo');
        Storage::uploads()->put(self::OLD.'notificacion_1_901_2024-02-01.pdf', '%PDF-viejo');

        $this->assertSame('%PDF-nuevo', $this->read($this->embargo('0123456789ab-oficio.pdf')));
        $this->assertSame('%PDF-viejo', $this->read($this->embargo('notificacion_1_901_2024-02-01.pdf')));
        $this->assertNull($this->files()->locate($this->embargo('')));
        $this->assertNull($this->files()->locate($this->embargo('../../otro.pdf', number: 5)));
    }

    public function test_recupera_el_original_que_la_pantalla_anterior_perdia_al_editar(): void
    {
        Storage::uploads()->put(self::OLD.'notificacion_1_901_2024-02-01.pdf', '%PDF-original');
        Storage::uploads()->put(self::OLD.'notificacion_1_900_2024-02-01.pdf', '%PDF-de otro');

        $this->assertSame('%PDF-original', $this->read($this->embargo('notificacion_8_901_2024-03-01.pdf')));
        $this->assertNull($this->files()->locate($this->embargo('x.pdf', '90*')));

        Storage::uploads()->put(self::OLD.'notificacion_1_901_2024-04-01.pdf', '%PDF-otro');
        $this->assertNull($this->files()->locate($this->embargo('notificacion_8_901_2024-03-01.pdf')), 'con dos no se adivina');
    }

    public function test_borra_el_que_no_se_llego_a_registrar(): void
    {
        Storage::private()->put('embargos/a.pdf', '%PDF-');
        $this->files()->discard(null);
        $this->files()->discard('a.pdf');

        $this->assertFalse(Storage::private()->exists('embargos/a.pdf'));
        $this->assertSame('oficio 45.pdf', ArchivoEmbargo::displayName('0123456789ab-oficio 45.pdf'));
    }

    private function files(): ArchivoEmbargo
    {
        return new ArchivoEmbargo(Storage::private(), Storage::uploads());
    }

    private function read(Embargo $embargo): string
    {
        $file = $this->files()->locate($embargo);
        $this->assertNotNull($file);

        return $file['disk']->get($file['path']);
    }

    private function embargo(string $file, string $thirdParty = '901', int $number = 1): Embargo
    {
        return Embargo::fromRow(['id' => $number, 'cedula' => $thirdParty, 'fecha' => '2024-02-01', 'concepto' => 'x', 'ruta' => $file, 'estado' => 'S']);
    }
}
