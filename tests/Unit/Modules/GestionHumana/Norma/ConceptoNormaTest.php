<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Norma;

use Modules\GestionHumana\Norma\ConceptoNorma;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConceptoNormaTest extends TestCase
{
    /** Las páginas de las entidades que publican normas. */
    private const string OFICIAL = '~^https?://(www\.funcionpublica\.gov|www\.secretariasenado\.gov|normograma\.dian\.gov|normograma\.mintic\.gov|normograma\.sena\.edu)\.co/~';

    #[DataProvider('conceptos')]
    public function test_cada_concepto_dice_por_que_y_donde_leerlo_en_una_pagina_oficial(ConceptoNorma $concepto): void
    {
        $norma = $concepto->norma();

        $this->assertNotSame('', $norma->titulo);
        $this->assertNotSame('', $norma->porque);
        $this->assertNotSame([], $norma->citas);
        foreach ($norma->citas as $cita) {
            $this->assertMatchesRegularExpression(self::OFICIAL, $cita->enlace);
            $this->assertStringStartsWith('Artículo', $cita->articulo);
            $this->assertNotSame('', $cita->dice);
        }
    }

    /** Si no, la ventana diría que falta la norma del año aunque no cambie. */
    #[DataProvider('conceptos')]
    public function test_solo_las_que_cambian_cada_anio_llevan_vigencia(ConceptoNorma $concepto): void
    {
        $norma = $concepto->norma();
        $vigencias = array_filter(array_column($norma->toArray()['citas'], 'vigencia'));

        $this->assertSame($norma->cambiaCadaAnio, $vigencias !== []);
    }

    /**
     * @return iterable<string, array{ConceptoNorma}>
     */
    public static function conceptos(): iterable
    {
        foreach (ConceptoNorma::cases() as $concepto) {
            yield $concepto->value => [$concepto];
        }
    }

    public function test_el_catalogo_trae_solo_los_conceptos_pedidos(): void
    {
        $catalogo = ConceptoNorma::catalogo(ConceptoNorma::Uvt, ConceptoNorma::Arl);

        $this->assertSame(['uvt', 'arl'], array_keys($catalogo));
        $this->assertSame(2026, $catalogo['uvt']['citas'][0]['vigencia']);
        $this->assertFalse($catalogo['arl']['cambia_cada_anio']);
    }
}
