<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Modules\GestionHumana\Contrato\InvalidContrato;
use Modules\GestionHumana\Contrato\TipoContrato;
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

    public function test_no_acepta_un_tipo_que_no_existe(): void
    {
        $this->expectException(InvalidContrato::class);
        TipoVinculacion::leer('T');
    }

    public function test_el_tipo_de_contrato_solo_se_escoge_para_el_trabajador_oficial(): void
    {
        $contratos = array_map(static fn (array $opcion): array => array_column($opcion['contratos'], 'nombre'), array_column(TipoVinculacion::opciones(), null, 'codigo'));

        $this->assertSame(['Indefinido', 'Fijo'], $contratos['trabajador_oficial']);
        $this->assertSame(['Aprendizaje'], $contratos['aprendiz']);
        foreach (['empleado_publico', 'eleccion_popular', 'pensionado'] as $sinContrato) {
            $this->assertSame(['No aplica'], $contratos[$sinContrato]);
        }
        $this->assertSame(['', 'trabajador_oficial', 'aprendiz'], TipoVinculacion::conContrato());
    }

    public function test_muestra_no_aplica_aunque_haya_un_tipo_guardado(): void
    {
        $this->assertSame(TipoContrato::NoAplica, TipoVinculacion::EmpleadoPublico->contrato(1));
        $this->assertSame(TipoContrato::Fijo, TipoVinculacion::TrabajadorOficial->contrato(2));
        $this->assertSame(TipoContrato::Indefinido, TipoVinculacion::PorDefinir->contrato(1));
    }
}
