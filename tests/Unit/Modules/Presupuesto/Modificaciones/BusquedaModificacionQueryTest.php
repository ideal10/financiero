<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionFilters;
use Modules\Presupuesto\Modificaciones\BusquedaModificacionQuery;
use Modules\Presupuesto\Modificaciones\BusquedaRubroQuery;
use Modules\Presupuesto\Modificaciones\FilaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BusquedaModificacionQueryTest extends TestCase
{
    use ModificacionDatabase;

    /**
     * @param  array<string, string>  $input
     * @return array{filas: list<FilaModificacion>, total: int, paginas: int, sin_leer: list<string>}
     */
    private function buscar(array $input, ?array $secciones = null): array
    {
        return (new BusquedaModificacionQuery($this->db, $secciones ?? $this->secciones()))->buscar(BusquedaModificacionFilters::fromInput($input, '2026'));
    }

    public function test_una_fila_por_cada_modificacion_con_valor_y_sus_rubros_sumados_en_la_red(): void
    {
        $this->modificacionDatabase();
        $otra = $this->otraSeccion();
        $acto = $this->acto(1, ['valoradicion' => 300, 'valortraslado' => 50]);
        $this->acto(2, ['tipo' => 'I', 'valorinicial' => 1000, 'valoradicion' => 5]);
        $this->acto(3, ['valorreduccion' => 10, 'estado' => 'N']);
        $this->acto(4, ['valorreduccion' => 10, 'vigencia' => '2025']);
        $this->filaDetalle($this->db, 'ccpet_adiciones', $acto, ['tipo_cuenta' => 'I', 'valor' => 300]);
        $this->filaDetalle($this->db, 'ccpet_adiciones', $acto, ['valor' => 200]);
        $this->filaDetalle($otra, 'ccpet_adiciones', $acto, ['valor' => 100]);
        $this->filaDetalle($this->db, 'ccpet_traslados', $acto, ['tipo' => 'C', 'valor' => 50]);

        $resultado = $this->buscar([]);

        $this->assertSame(2, $resultado['total']);
        $this->assertSame([], $resultado['sin_leer']);
        $this->assertSame(
            [['Adición', 300.0, 300.0, 300.0], ['Traslado', 50.0, 50.0, 0.0]],
            array_map(fn (FilaModificacion $f): array => [$f->tipo->nombre(), $f->acto->valor($f->tipo), $f->credito, $f->contracredito], $resultado['filas']),
        );
    }

    public function test_filtra_por_tipo_estado_texto_y_pagina(): void
    {
        $this->modificacionDatabase();
        foreach (range(1, 30) as $n) {
            $this->acto($n, ['valoradicion' => $n, 'numero_acuerdo' => $n === 7 ? 'Acuerdo especial' : 'Acuerdo '.$n]);
        }
        $this->acto(31, ['valorreduccion' => 5, 'estado' => 'N']);

        $this->assertSame(1, $this->buscar(['tipo' => '2', 'estado' => 'N'])['total']);
        $this->assertSame(0, $this->buscar(['tipo' => '2'])['total'], 'Sin estado se ocultan los anulados.');
        $this->assertSame(['7'], array_map(fn (FilaModificacion $f): string => $f->acto->consecutivo, $this->buscar(['texto' => 'especial'])['filas']));
        $this->assertSame(['12'], array_map(fn (FilaModificacion $f): string => $f->acto->consecutivo, $this->buscar(['texto' => '12'])['filas']));
        $segunda = $this->buscar(['page' => '2', 'per_page' => '25']);
        $this->assertSame([30, 2, 5], [$segunda['total'], $segunda['paginas'], count($segunda['filas'])]);
        $this->assertCount(30, $this->buscar(['per_page' => ''])['filas']);
    }

    public function test_si_una_seccion_no_se_lee_los_totales_quedan_en_blanco(): void
    {
        $this->modificacionDatabase();
        $this->acto(1, ['valoradicion' => 10]);
        $caida = new SeccionRed('21', 'Concejo', function (): Connection {
            throw new RuntimeException('Unknown database');
        });

        $resultado = $this->buscar([], [...$this->secciones(), $caida]);

        $this->assertSame(['21 - Concejo'], $resultado['sin_leer']);
        $this->assertNull($resultado['filas'][0]->credito);
    }

    public function test_el_buscador_de_rubros_lista_los_de_gasto_con_su_saldo(): void
    {
        $this->modificacionDatabase();
        $this->db->table('ccpetinicialgastosfun')->insert([
            ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 700],
            ['cuenta' => '2.1.2.02', 'fuente' => '1.3.2', 'vigencia' => '2026', 'seccion_presupuestal' => '16', 'medio_pago' => 'SSF', 'vigencia_gasto' => '1', 'producto_servicio' => '', 'valor' => 50],
        ]);
        $busqueda = new BusquedaRubroQuery($this->secciones()[0], $this->catalogo(), '2026');

        $todos = $busqueda->buscar(BusquedaRubroQuery::GASTO, '', '1', '', 1, 25);
        $materiales = $busqueda->buscar(BusquedaRubroQuery::GASTO, 'Materiales', '1', '', 1, 25);

        $this->assertSame(2, $todos['total']);
        $this->assertSame(['2.1.2.02', 'SSF', 50.0], [$materiales['filas'][0]['cuenta'], $materiales['filas'][0]['medio_pago'], $materiales['filas'][0]['saldo']]);
        $this->assertSame(0, $busqueda->buscar(BusquedaRubroQuery::GASTO, '', '2', '', 1, 25)['total'], 'Servicio a la deuda empieza por 2.2.');
    }
}
