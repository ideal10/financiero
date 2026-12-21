<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\PresupuestoInicial\AtributosIngreso;
use Modules\Presupuesto\PresupuestoInicial\FiltroCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\ValorInicial;
use PHPUnit\Framework\TestCase;

/**
 * Lo que envían las pantallas de Inicial de ingresos y de gastos.
 */
final class ValorInicialTest extends TestCase
{
    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function entrada(array $cambios = []): array
    {
        return [
            'dependencia' => '16', 'vigencia' => '2026', 'vigencia_gasto' => '1', 'medio_pago' => 'SSF',
            'cuenta' => ' 1.1.01.01 ', 'fuente' => '1.2.1', 'valor' => '1,234,567.891', 'destinacion_especifica' => 'N',
            'tipo_norma' => '2', 'numero_norma' => '015', 'fecha_norma' => '2025-11-30',
            'detalle_sectorial' => '10', 'politica_publica' => '2', 'id_entidad' => '7', ...$cambios,
        ];
    }

    /**
     * @param  array<string, string>  $entrada
     * @return array<string, list<string>>
     */
    private static function errores(array $entrada): array
    {
        try {
            ValorInicial::fromInput($entrada, true);
        } catch (InvalidCapturaInicial $error) {
            return $error->errors;
        }

        return [];
    }

    public function test_lee_el_filtro_el_valor_sin_separadores_y_los_atributos(): void
    {
        $valor = ValorInicial::fromInput(self::entrada(), true);

        $this->assertEquals(new FiltroCapturaInicial('16', '2026', '1', 'SSF'), $valor->filtro);
        $this->assertSame(['1.1.01.01', '1.2.1', 1234567.89], [$valor->cuenta, $valor->fuente, $valor->valor]);
        $this->assertEquals(new AtributosIngreso(false, '', '', '', '10', '2', 7), $valor->atributos, 'Sin destinación específica la norma queda vacía.');
    }

    public function test_con_destinacion_especifica_guarda_la_norma(): void
    {
        $valor = ValorInicial::fromInput(self::entrada(['destinacion_especifica' => 'S']), true);

        $this->assertEquals(new AtributosIngreso(true, '2', '015', '2025-11-30', '10', '2', 7), $valor->atributos);
        $this->assertSame(['destinacion_especifica' => 'S', 'tiponorma' => '2', 'numeronorma' => '015', 'fechanorma' => '2025-11-30', 'detalle_sectorial' => '10', 'politica_publica' => '2', 'id_entidad' => 7], $valor->atributos->toRow());
    }

    public function test_con_destinacion_especifica_la_norma_es_obligatoria(): void
    {
        $this->assertSame(
            ['tipo_norma', 'numero_norma', 'fecha_norma'],
            array_keys(self::errores(self::entrada(['destinacion_especifica' => 'S', 'tipo_norma' => '0', 'numero_norma' => '', 'fecha_norma' => '2025-02-30']))),
            'El tipo 0 es «No aplica» y la fecha debe existir.',
        );
    }

    public function test_rechaza_lo_que_falta_o_no_es_valido(): void
    {
        $this->assertSame(['cuenta', 'fuente', 'valor', 'detalle_sectorial', 'politica_publica', 'id_entidad'], array_keys(self::errores(self::entrada([
            'cuenta' => '', 'fuente' => '', 'valor' => '-5', 'detalle_sectorial' => '', 'politica_publica' => '', 'id_entidad' => 'x',
        ]))));
        $this->assertArrayHasKey('valor', self::errores(self::entrada(['valor' => 'abc'])));
        $this->assertSame([], self::errores(self::entrada(['valor' => '0', 'id_entidad' => ''])), 'Cero y sin tercero valen.');
    }

    public function test_sin_atributos_no_los_lee_ni_los_revisa(): void
    {
        $valor = ValorInicial::fromInput(self::entrada(['destinacion_especifica' => 'S', 'tipo_norma' => '', 'detalle_sectorial' => '']), false);

        $this->assertNull($valor->atributos);
    }

    public function test_el_filtro_exige_sus_cuatro_partes(): void
    {
        $this->assertSame(
            ['dependencia', 'vigencia', 'vigencia_gasto', 'medio_pago'],
            array_keys(self::errores(['dependencia' => '', 'vigencia' => '26', 'vigencia_gasto' => '', 'medio_pago' => 'XXX'])),
        );
    }
}
