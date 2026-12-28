<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Parametrizacion;

use Modules\Tesoreria\Parametrizacion\Anomalia;
use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\Parametrizacion\Situacion;
use PHPUnit\Framework\TestCase;

final class FiltroListadoTest extends TestCase
{
    public function test_el_texto_se_busca_en_cualquier_parte_del_codigo_o_del_nombre_sin_mayusculas_ni_tildes(): void
    {
        $filtro = FiltroListado::fromInput(['texto' => ' EDUCACION ']);

        $this->assertTrue($filtro->matches('07', 'Estampilla educación', true, []));
        $this->assertTrue((new FiltroListado('07'))->matches('07', 'ICA', true, []));
        $this->assertFalse($filtro->matches('07', 'ICA', true, []));
        $this->assertFalse((new FiltroListado('%'))->matches('07', 'ICA', true, []));
    }

    public function test_cada_uno_tiene_una_sola_situacion_y_un_inactivo_no_cuenta_como_error(): void
    {
        $error = new Anomalia('Sin fuente', 'x', true);
        $aviso = new Anomalia('Sin definir', 'y', false);

        $this->assertSame(Situacion::Error, Situacion::de(true, [$aviso, $error]));
        $this->assertSame(Situacion::Aviso, Situacion::de(true, [$aviso]));
        $this->assertSame(Situacion::Completa, Situacion::de(true, []));
        $this->assertSame(Situacion::Inactiva, Situacion::de(false, [$error]));
    }

    public function test_filtra_por_situacion_y_por_tipo_de_anomalia(): void
    {
        $anomalias = [new Anomalia('Sin fuente', 'x', true)];

        $this->assertTrue(FiltroListado::fromInput(['situacion' => 'error', 'anomalia' => 'Sin fuente'])->matches('1', 'A', true, $anomalias));
        $this->assertFalse(FiltroListado::fromInput(['situacion' => 'completa'])->matches('1', 'A', true, $anomalias));
        $this->assertFalse(FiltroListado::fromInput(['anomalia' => 'Sin detalle'])->matches('1', 'A', true, $anomalias));
        $this->assertNull(FiltroListado::fromInput(['situacion' => 'otra', 'texto' => ['x']])->situacion);
    }

    public function test_los_filtros_propios_son_el_valor_exacto_de_un_dato_de_la_fila(): void
    {
        $filtro = FiltroListado::fromInput(['bank' => ' 800 ', 'type' => '', 'otro' => 'x'], ['bank', 'type']);

        $this->assertSame(['bank' => '800'], $filtro->propios);
        $this->assertTrue($filtro->matches('1', 'A', true, [], ['bank' => '800']));
        $this->assertFalse($filtro->matches('1', 'A', true, [], ['bank' => '8001']));
        $this->assertFalse($filtro->matches('1', 'A', true, []));
        $this->assertSame('Banco: AGRARIO', $filtro->label(['Banco' => 'AGRARIO', 'Tipo' => '']));
    }

    public function test_el_titulo_dice_los_filtros(): void
    {
        $this->assertSame('Sin filtros', (new FiltroListado())->label());
        $this->assertSame('Texto: ica   ·   Situación: Con error   ·   Anomalía: Sin fuente', (new FiltroListado('ica', Situacion::Error, 'Sin fuente'))->label());
    }
}
