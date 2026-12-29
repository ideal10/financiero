<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use Modules\GestionHumana\Norma\Cita;
use Modules\GestionHumana\Norma\InvalidCita;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CitaTest extends TestCase
{
    private const array DATO = [
        'id' => 20, 'concepto' => 'uvt', 'vigencia' => 2027, 'norma' => " Resolución  1\nde 2026 ", 'articulo' => 'Artículo 1',
        'enlace' => 'https://normograma.dian.gov.co/a.htm', 'dice' => 'Fija la UVT.',
    ];

    public function test_lee_una_norma_sin_espacios_de_mas(): void
    {
        $fila = Cita::fromApi(self::DATO)->toRow();
        ksort($fila);

        $this->assertSame([
            'articulo' => 'Artículo 1', 'concepto' => 'uvt', 'dice' => 'Fija la UVT.', 'enlace' => 'https://normograma.dian.gov.co/a.htm',
            'id' => 20, 'norma' => 'Resolución 1 de 2026', 'vigencia' => 2027,
        ], $fila);
        $this->assertNull(Cita::fromApi(['vigencia' => null] + self::DATO)->vigencia);
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('invalidas')]
    public function test_la_que_no_se_puede_mostrar_dice_por_que(array $cambios, string $mensaje): void
    {
        $this->expectExceptionObject(new InvalidCita($mensaje));

        Cita::fromApi($cambios + self::DATO);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidas(): iterable
    {
        yield 'sin id' => [['id' => null], 'no tiene id'];
        yield 'concepto de una versión más nueva' => [['concepto' => 'otro'], 'esta versión no tiene el concepto "otro"'];
        yield 'vigencia corta' => [['vigencia' => 27], 'la vigencia no tiene cuatro cifras'];
        yield 'vigencia en lo que no cambia cada año' => [['concepto' => 'arl'], 'el concepto no cambia cada año y trae vigencia'];
        yield 'sin norma' => [['norma' => ' '], 'norma está vacío o pasa de 150 caracteres'];
        yield 'arreglo' => [['articulo' => ['1']], 'articulo está vacío o pasa de 100 caracteres'];
        yield 'muy largo' => [['dice' => str_repeat('ñ', 501)], 'dice está vacío o pasa de 500 caracteres'];
    }

    #[DataProvider('enlaces')]
    public function test_solo_acepta_paginas_oficiales(string $enlace, bool $oficial): void
    {
        if (! $oficial) {
            $this->expectException(InvalidCita::class);
        }

        $this->assertSame($enlace, Cita::fromApi(['enlace' => $enlace] + self::DATO)->enlace);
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
