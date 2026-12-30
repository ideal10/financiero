<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\AvisoContrato;
use Modules\GestionHumana\Contrato\ContratoEncontrado;
use Modules\GestionHumana\Contrato\ContratoSearch;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use PHPUnit\Framework\TestCase;

final class ContratoSearchTest extends TestCase
{
    public function test_el_numero_exacto_no_mira_los_demas_filtros(): void
    {
        $search = ContratoSearch::fromInput(['numero' => '7', 'texto' => 'otro', 'estado' => 'TERMINADO', 'aviso' => 'sin_retiro']);

        $this->assertTrue($search->encuentra($this->contrato()));
        $this->assertTrue($search->enEstado($this->contrato()));
        $this->assertFalse($search->encuentra($this->contrato(id: 8)));
        $this->assertSame('Contrato: 7', $search->label());
    }

    public function test_el_texto_busca_todas_las_palabras_sin_tildes_ni_fechas(): void
    {
        $desde = ['fecha_inicial' => '2027-01-01'];

        $this->assertTrue(ContratoSearch::fromInput(['texto' => 'peña jose', ...$desde])->encuentra($this->contrato()));
        $this->assertTrue(ContratoSearch::fromInput(['texto' => 'PENA  tecnico'])->encuentra($this->contrato()));
        $this->assertTrue(ContratoSearch::fromInput(['texto' => '1010'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['texto' => 'jose alcalde'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput($desde)->encuentra($this->contrato()));
    }

    public function test_las_fechas_son_las_de_ingreso_con_sus_extremos(): void
    {
        $this->assertTrue(ContratoSearch::fromInput(['fecha_inicial' => '2026-02-01', 'fecha_final' => '2026-02-01'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['fecha_final' => '2026-01-31'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['fecha_final' => '2026-12-31'])->encuentra($this->contrato(ingreso: null)));
    }

    public function test_filtra_por_vinculacion_contrato_y_cargo(): void
    {
        $this->assertTrue(ContratoSearch::fromInput(['vinculacion' => 'sin'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['vinculacion' => 'aprendiz'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['vinculacion' => 'sin'])->encuentra($this->contrato(vinculacion: TipoVinculacion::Aprendiz)));
        $this->assertTrue(ContratoSearch::fromInput(['contrato' => '2', 'cargo' => '4'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['contrato' => '0'])->encuentra($this->contrato()));
        $this->assertFalse(ContratoSearch::fromInput(['cargo' => '5'])->encuentra($this->contrato()));
    }

    public function test_lo_que_no_esta_en_las_listas_no_filtra(): void
    {
        $this->assertEquals(new ContratoSearch(porPagina: 25), ContratoSearch::fromInput(['vinculacion' => 'x', 'contrato' => '9', 'aviso' => 'x', 'estado' => 'x', 'fecha_inicial' => 'ayer', 'por_pagina' => '25']));
    }

    public function test_el_excel_dice_los_filtros(): void
    {
        $label = ContratoSearch::fromInput(['vinculacion' => 'sin', 'cargo' => '4', 'aviso' => 'por_clasificar', 'estado' => 'ACTIVO', 'fecha_inicial' => '2026-01-01'])->label('Técnico');

        $this->assertSame('Vinculación: Por definir   ·   Cargo: Técnico   ·   Pendiente: Por clasificar   ·   Estado: Activo   ·   Desde 01/01/2026', $label);
    }

    public function test_avisa_lo_que_vence_hasta_en_treinta_dias(): void
    {
        foreach (['2026-06-14' => 'Vencido', '2026-06-15' => 'Vence hoy', '2026-06-16' => 'Vence en 1 día', '2026-07-15' => 'Vence en 30 días', '2026-07-16' => ''] as $terminacion => $plazo) {
            $contrato = $this->contrato(terminacion: $terminacion);
            $this->assertSame($plazo, $contrato->plazo(), $terminacion);
            $this->assertSame($plazo !== '', $contrato->tieneAviso(AvisoContrato::PorVencer), $terminacion);
        }
        $this->assertFalse($this->contrato(terminacion: null)->tieneAviso(AvisoContrato::PorVencer));
    }

    public function test_a_un_terminado_solo_le_puede_faltar_la_fecha_de_retiro(): void
    {
        $sinFecha = $this->contrato(estado: 'TERMINADO', terminacion: '2026-01-01');
        $this->assertTrue($sinFecha->tieneAviso(AvisoContrato::SinRetiro));
        $this->assertFalse($sinFecha->tieneAviso(AvisoContrato::PorVencer));
        $this->assertFalse($sinFecha->tieneAviso(AvisoContrato::PorClasificar));
        $this->assertSame([null, 'Sin fecha de retiro'], [$sinFecha->termina(), $sinFecha->plazo()]);

        $retirado = $this->contrato(estado: 'TERMINADO', retiro: '2026-05-31');
        $this->assertFalse($retirado->tieneAviso(AvisoContrato::SinRetiro));
        $this->assertSame(['2026-05-31', 'Se retiró'], [$retirado->termina(), $retirado->plazo()]);
        $this->assertTrue($this->contrato()->tieneAviso(AvisoContrato::PorClasificar));
    }

    private function contrato(int $id = 7, ?string $ingreso = '2026-02-01', ?string $terminacion = null, ?string $retiro = null, string $estado = 'ACTIVO', TipoVinculacion $vinculacion = TipoVinculacion::PorDefinir): ContratoEncontrado
    {
        return new ContratoEncontrado($id, '1010', 'JOSÉ PEÑA', 4, 'Técnico', $vinculacion, TipoContrato::Fijo, $ingreso, $terminacion, $retiro, 100.0, 'Mensual', $estado, new DateTimeImmutable('2026-06-15 18:30'));
    }
}
