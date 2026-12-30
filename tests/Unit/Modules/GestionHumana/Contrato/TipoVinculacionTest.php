<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use PHPUnit\Framework\TestCase;

final class TipoVinculacionTest extends TestCase
{
    public function test_la_lista_empieza_en_por_definir_y_cada_tipo_se_explica(): void
    {
        $opciones = TipoVinculacion::opciones();

        $this->assertSame(['Por definir', 'Empleado público', 'Trabajador oficial', 'Elección popular', 'Pensionado', 'Aprendiz'], array_column($opciones, 'nombre'));
        $this->assertSame('', $opciones[0]['codigo']);
        $this->assertNotContains('', array_column($opciones, 'ayuda'));
    }

    public function test_lee_lo_que_manda_el_formulario(): void
    {
        $this->assertSame(TipoVinculacion::EmpleadoPublico, TipoVinculacion::leer('empleado_publico', 1));
        $this->assertSame(TipoVinculacion::Aprendiz, TipoVinculacion::leer('aprendiz', 4));
        $this->assertSame(TipoVinculacion::PorDefinir, TipoVinculacion::leer('', 4));
    }

    public function test_no_acepta_un_tipo_que_no_existe(): void
    {
        $this->expectException(InvalidContrato::class);
        TipoVinculacion::leer('T', 1);
    }

    public function test_un_contrato_de_aprendizaje_solo_puede_ser_de_un_aprendiz(): void
    {
        $this->expectExceptionMessage('El contrato es de aprendizaje: el tipo de vinculación debe ser Aprendiz.');
        TipoVinculacion::leer('empleado_publico', 4);
    }
}
