<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotificacionEmbargo;

use Modules\Tesoreria\NotificacionEmbargo\DatosEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\InvalidNotificacionEmbargo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatosEmbargoTest extends TestCase
{
    private const array VALID = ['tercero' => '900', 'fecha' => '2026-12-27', 'entidad' => '  Juzgado  2 ', 'observacion' => " Línea 1\nLínea 2 "];

    public function test_conserva_el_texto_y_lo_opcional_queda_vacio(): void
    {
        $this->assertSame(
            ['cedula' => '900', 'fecha' => '2026-12-27', 'entidad' => 'Juzgado 2', 'oficio' => '', 'proceso' => '', 'limite' => '0', 'concepto' => "Línea 1\nLínea 2"],
            DatosEmbargo::fromInput(self::VALID, '2026-12-27')->toRow(),
        );
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('refused')]
    public function test_no_acepta(array $input, string $message): void
    {
        $this->expectException(InvalidNotificacionEmbargo::class);
        $this->expectExceptionMessage($message);
        DatosEmbargo::fromInput($input + self::VALID, '2026-12-27');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refused(): iterable
    {
        yield 'sin tercero' => [['tercero' => ' '], 'Elija el tercero'];
        yield 'el tercero como lista' => [['tercero' => ['900']], 'Elija el tercero'];
        yield 'sin fecha' => [['fecha' => ''], 'Escriba la fecha'];
        yield 'una fecha que no existe' => [['fecha' => '2026-02-30'], 'Escriba la fecha'];
        yield 'una fecha futura' => [['fecha' => '2026-12-28'], 'posterior a hoy'];
        yield 'sin quién lo ordena' => [['entidad' => ''], 'Escriba el juzgado'];
        yield 'un oficio muy largo' => [['oficio' => str_repeat('1', 51)], 'no puede pasar de 50'];
        yield 'un valor con letras' => [['limite' => 'mil'], 'El valor del embargo'];
        yield 'un valor que no cabe' => [['limite' => str_repeat('9', 16)], 'El valor del embargo'];
        yield 'sin observación' => [['observacion' => ''], 'Escriba la observación'];
    }
}
