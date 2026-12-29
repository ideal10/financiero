<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use Modules\GestionHumana\Norma\Cita;
use Modules\GestionHumana\Norma\InvalidCita;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CitaTest extends TestCase
{
    private const array ENTRADA = [
        'concepto' => 'uvt', 'vigencia' => '2027', 'norma' => " Resolución  1\nde 2026 ", 'articulo' => 'Artículo 1',
        'enlace' => 'https://normograma.dian.gov.co/a.htm', 'dice' => 'Fija la UVT.',
    ];

    public function test_guarda_los_textos_sin_espacios_de_mas_y_nace_activa(): void
    {
        $this->assertSame([
            'concepto' => 'uvt', 'vigencia' => 2027, 'norma' => 'Resolución 1 de 2026', 'articulo' => 'Artículo 1',
            'enlace' => 'https://normograma.dian.gov.co/a.htm', 'dice' => 'Fija la UVT.', 'estado' => 'S',
        ], Cita::fromInput(self::ENTRADA)->toRow());
        $this->assertNull(Cita::fromInput(['vigencia' => ''] + self::ENTRADA)->vigencia);
    }

    #[DataProvider('invalidas')]
    public function test_lo_que_no_sirve_dice_en_que_campo(array $cambios, string $campo, string $mensaje): void
    {
        try {
            Cita::fromInput($cambios + self::ENTRADA);
            $this->fail('Se aceptó.');
        } catch (InvalidCita $error) {
            $this->assertSame([$campo, $mensaje], [$error->campo, $error->getMessage()]);
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidas(): iterable
    {
        yield 'concepto que no existe' => [['concepto' => 'otro'], 'concepto', 'Escoja el concepto.'];
        yield 'vigencia corta' => [['vigencia' => '27'], 'vigencia', 'Escriba la vigencia con cuatro cifras, o déjela vacía si rige siempre.'];
        yield 'vigencia en lo que no cambia cada año' => [['concepto' => 'arl'], 'vigencia', 'Este concepto no cambia cada año: deje la vigencia vacía.'];
        yield 'sin norma' => [['norma' => ' '], 'norma', 'Norma: es obligatorio.'];
        yield 'arreglo' => [['articulo' => ['1']], 'articulo', 'Artículo: es obligatorio.'];
        yield 'muy largo' => [['dice' => str_repeat('ñ', 501)], 'dice', 'Qué dice: no puede pasar de 500 caracteres.'];
    }

    #[DataProvider('enlaces')]
    public function test_solo_acepta_paginas_oficiales(string $enlace, bool $oficial): void
    {
        if (! $oficial) {
            $this->expectException(InvalidCita::class);
        }

        $this->assertSame($enlace, Cita::fromInput(['enlace' => $enlace] + self::ENTRADA)->enlace);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function enlaces(): iterable
    {
        foreach ([
            'https://www.funcionpublica.gov.co/eva/gestornormativo/norma.php?i=1' => true,
            'http://www.secretariasenado.gov.co' => true,
            'HTTPS://WWW.DIAN.GOV.CO/a' => true,
            'https://normograma.sena.edu.co/a.htm#1' => true,
            'https://blog.com/norma' => false,
            'https://www.unal.edu.co/norma' => false,
            'https://gov.co.otro.com/norma' => false,
            'https://otrogov.co/norma' => false,
            'https://www.dian.gov.co@otro.com/norma' => false,
            'https://otro.com\\@www.dian.gov.co/norma' => false,
            'https://otro.com/www.dian.gov.co' => false,
            'javascript:alert(1)//www.dian.gov.co' => false,
            'www.dian.gov.co/norma' => false,
            'https://www.dian.gov.co/"onclick' => false,
        ] as $enlace => $oficial) {
            yield $enlace => [$enlace, $oficial];
        }
    }
}
