<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal;

use App\Storage;
use Modules\Tesoreria\EgresoNoPresupuestal\ArchivoResolucion;
use Modules\Tesoreria\EgresoNoPresupuestal\InvalidEgresoNoPresupuestal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArchivoResolucionTest extends TestCase
{
    public function test_without_a_file_there_is_nothing_to_store(): void
    {
        Storage::fake();
        $files = new ArchivoResolucion(Storage::uploads());

        $this->assertNull($files->store(null));
        $this->assertNull($files->store(['error' => UPLOAD_ERR_NO_FILE, 'name' => '']));
        $this->assertNull($files->url(''));
        $this->assertNull($files->url('no-existe.pdf'));
    }

    /**
     * @param  array<string, mixed>  $file
     */
    #[DataProvider('refused')]
    public function test_it_refuses(array $file, string $message): void
    {
        Storage::fake();

        $this->expectException(InvalidEgresoNoPresupuestal::class);
        $this->expectExceptionMessage($message);
        (new ArchivoResolucion(Storage::uploads()))->store($file + ['error' => UPLOAD_ERR_OK, 'tmp_name' => '/tmp/x', 'size' => 10]);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'un programa' => [['name' => 'shell.php'], 'debe ser PDF'];
        yield 'sin extensión' => [['name' => 'resolucion'], 'debe ser PDF'];
        yield 'uno disfrazado' => [['name' => 'shell.php.pdf'], ArchivoResolucion::NOT_STORED];
        yield 'muy grande' => [['name' => 'r.pdf', 'size' => ArchivoResolucion::MAX_BYTES + 1], ArchivoResolucion::TOO_BIG];
        yield 'que no llegó por la petición' => [['name' => 'r.pdf'], ArchivoResolucion::NOT_STORED];
    }

    public function test_the_prefix_is_not_shown(): void
    {
        $this->assertSame('Resolución 045.pdf', ArchivoResolucion::displayName('0123456789ab-Resolución 045.pdf'));
        $this->assertSame('RESOL.pdf', ArchivoResolucion::displayName('RESOL.pdf'));
    }
}
