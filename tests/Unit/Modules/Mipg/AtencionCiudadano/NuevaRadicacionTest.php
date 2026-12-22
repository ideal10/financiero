<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use Modules\Mipg\AtencionCiudadano\InvalidRadicacion;
use Modules\Mipg\AtencionCiudadano\NuevaRadicacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevaRadicacionTest extends TestCase
{
    private const array INPUT = [
        'tipo' => '3', 'descripcion' => 'Queja', 'escrita' => '1', 'folios' => '2', 'recepcion' => 'O', 'nombre' => 'MARIA',
        'responsables' => '[{"documento":"100","cargo":10,"tipo":"E"},{"documento":"200","cargo":20,"tipo":"LN"}]',
    ];

    public function test_it_reads_the_form(): void
    {
        $new = NuevaRadicacion::fromInput([...self::INPUT, 'original' => '200', 'archivos_quitados' => '[4,"5"]']);

        $this->assertSame('AN', $new->initialStatus());
        $this->assertSame([['document' => '100', 'position' => 10, 'kind' => 'E'], ['document' => '200', 'position' => 20, 'kind' => 'LN']], $new->responsibles);
        $this->assertSame(['200', [4, 5]], [$new->original, $new->removedFiles]);
    }

    public function test_the_original_is_kept_by_a_responsible_or_nobody(): void
    {
        $this->assertSame('', NuevaRadicacion::fromInput([...self::INPUT, 'original' => '999'])->original);
    }

    public function test_without_an_answer_it_is_only_to_be_read(): void
    {
        $new = NuevaRadicacion::fromInput([...self::INPUT, 'escrita' => '0', 'responsables' => '[{"documento":"200","cargo":20,"tipo":"LN"}]']);

        $this->assertSame('LN', $new->initialStatus());
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('refused')]
    public function test_it_refuses(array $changes, string $message): void
    {
        $this->expectException(InvalidRadicacion::class);
        $this->expectExceptionMessage($message);

        NuevaRadicacion::fromInput([...self::INPUT, ...$changes]);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function refused(): iterable
    {
        yield 'no type' => [['tipo' => ''], 'tipo de radicación'];
        yield 'no sender' => [['nombre' => ' '], 'tercero'];
        yield 'no description' => [['descripcion' => ''], 'descripción'];
        yield 'a long description' => [['descripcion' => str_repeat('a', 201)], '200 caracteres'];
        yield 'no folios' => [['folios' => ''], 'folios'];
        yield 'no responsible' => [['responsables' => '[]'], 'Falta agregar un responsable'];
        yield 'a repeated responsible' => [['responsables' => '[{"documento":"1","cargo":1,"tipo":"E"},{"documento":"1","cargo":2,"tipo":"LN"}]'], 'repetido'];
        yield 'nobody answers' => [['responsables' => '[{"documento":"1","cargo":1,"tipo":"LN"}]'], 'Debe asignar un responsable'];
        yield 'two answer' => [['responsables' => '[{"documento":"1","cargo":1,"tipo":"E"},{"documento":"2","cargo":1,"tipo":"E"}]'], 'Solo un responsable'];
        yield 'one answers what needs no answer' => [['escrita' => '0'], 'Solo lectura'];
    }
}
