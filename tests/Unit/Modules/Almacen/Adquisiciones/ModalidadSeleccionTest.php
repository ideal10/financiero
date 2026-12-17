<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\ModalidadSeleccion;
use PHPUnit\Framework\TestCase;

final class ModalidadSeleccionTest extends TestCase
{
    public function test_it_names_the_known_methods(): void
    {
        $this->assertSame('Contratación directa', ModalidadSeleccion::label('CONTRATACION_DIRECTA'));
        $this->assertSame('Contratación de mínima cuantía', ModalidadSeleccion::label(' contratacion_minima_cuantia '));
        $this->assertSame('Licitación pública de obra pública', ModalidadSeleccion::label('LICITACION OBRA PUBLICA'));
    }

    public function test_an_unknown_method_reads_as_a_sentence(): void
    {
        $this->assertSame('Convenio interadministrativo', ModalidadSeleccion::label('CONVENIO__INTERADMINISTRATIVO'));
        $this->assertSame('Mínima cuantía', ModalidadSeleccion::label('Mínima cuantía'));
        $this->assertSame('', ModalidadSeleccion::label(''));
    }
}
