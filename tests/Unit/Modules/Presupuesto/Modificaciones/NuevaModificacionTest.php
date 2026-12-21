<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Modificaciones;

use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\NuevaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;
use PHPUnit\Framework\TestCase;

final class NuevaModificacionTest extends TestCase
{
    /**
     * @param  array<string, string>  $cambios
     * @return array<string, string>
     */
    private static function linea(string $tipo, string $valor, array $cambios = []): array
    {
        return [
            'seccion' => '16', 'tipo' => $tipo, 'tipo_gasto' => $tipo === 'I' ? '' : '1', 'dependencia' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'cuenta' => $tipo === 'I' ? '1.1.01' : '2.1.1.01', 'fuente' => '1.2.1', 'bpin' => '', 'indicador' => '',
            'meta' => '', 'valor' => $valor, ...$cambios,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, list<string>>
     */
    private static function errores(array $input): array
    {
        try {
            NuevaModificacion::fromInput($input);
        } catch (InvalidModificacion $e) {
            self::assertSame('Por favor, revise los campos.', $e->getMessage());

            return $e->errors;
        }
        self::fail('Se esperaba InvalidModificacion.');
    }

    public function test_lee_una_adicion_cuadrada_con_comas_de_miles(): void
    {
        $modificacion = NuevaModificacion::fromInput([
            'modificacion' => '1', 'acto_id' => '7', 'acto_planeacion_id' => '3', 'finalizar' => '1',
            'detalle' => [self::linea('I', '1,500.50'), self::linea('G', '1500.5')],
        ]);

        $this->assertSame(TipoModificacion::Adicion, $modificacion->tipo);
        $this->assertSame(7, $modificacion->actoId);
        $this->assertSame(3, $modificacion->actoPlaneacion);
        $this->assertTrue($modificacion->finalizar);
        $this->assertSame(1500.5, $modificacion->totalCredito());
        $this->assertSame(1500.5, $modificacion->totalContracredito());
    }

    public function test_un_traslado_cuadra_creditos_con_contracreditos(): void
    {
        $modificacion = NuevaModificacion::fromInput([
            'modificacion' => '3', 'acto_id' => '7', 'finalizar' => '0',
            'detalle' => [self::linea('C', '100'), self::linea('R', '60', ['cuenta' => '2.1.2.02']), self::linea('R', '40', ['cuenta' => '2.1.2.03'])],
        ]);

        $this->assertFalse($modificacion->finalizar);
        $this->assertSame(100.0, $modificacion->totalCredito());
        $this->assertSame(100.0, $modificacion->totalContracredito());
    }

    public function test_rechaza_sin_tipo_y_sin_acto(): void
    {
        $errores = self::errores(['modificacion' => '9', 'acto_id' => '0']);

        $this->assertSame(['Seleccione el tipo de modificación.'], $errores['modificacion']);
        $this->assertSame(['Seleccione el acto administrativo.'], $errores['acto_id']);
        $this->assertArrayNotHasKey('detalle', $errores, 'Sin rubros se valida al guardar: se puede si el acto ya tenía.');
    }

    public function test_sin_rubros_es_valida_para_quitar_los_guardados(): void
    {
        $modificacion = NuevaModificacion::fromInput(['modificacion' => '1', 'acto_id' => '4']);

        $this->assertSame([], $modificacion->lineas);
        $this->assertSame('', $modificacion->justificacionFuentes);
    }

    public function test_rechaza_las_diferencias_entre_ingresos_y_gastos(): void
    {
        $errores = self::errores(['modificacion' => '2', 'acto_id' => '1', 'detalle' => [self::linea('I', '100'), self::linea('G', '99.99')]]);

        $this->assertSame(['No puede haber diferencias: el total de ingresos debe ser igual al de gastos.'], $errores['diferencia']);
    }

    public function test_rechaza_las_diferencias_de_un_traslado_con_su_mensaje(): void
    {
        $errores = self::errores(['modificacion' => '3', 'acto_id' => '1', 'detalle' => [self::linea('C', '100'), self::linea('R', '50')]]);

        $this->assertSame(['No puede haber diferencias: el total de créditos debe ser igual al de contracréditos.'], $errores['diferencia']);
    }

    public function test_las_fuentes_descuadradas_piden_justificacion(): void
    {
        $detalle = [self::linea('C', '100'), self::linea('R', '60', ['cuenta' => '2.1.2.02']), self::linea('R', '40', ['fuente' => '1.3.2'])];

        $errores = self::errores(['modificacion' => '3', 'acto_id' => '1', 'detalle' => $detalle]);
        $this->assertSame(['Las fuentes 1.2.1, 1.3.2 no cuadran: para guardar así, escriba por qué (mínimo 10 caracteres).'], $errores['fuentes']);
        $this->assertSame(['fuentes'], array_keys(self::errores(['modificacion' => '3', 'acto_id' => '1', 'justificacion_fuentes' => ' corto ', 'detalle' => $detalle])));
        $this->assertArrayHasKey('fuentes', self::errores(['modificacion' => '3', 'acto_id' => '1', 'justificacion_fuentes' => str_repeat('x', 301), 'detalle' => $detalle]));

        $modificacion = NuevaModificacion::fromInput(['modificacion' => '3', 'acto_id' => '1', 'justificacion_fuentes' => "  Lo ordena\n el  acuerdo 12  ", 'detalle' => $detalle]);
        $this->assertSame('Lo ordena el acuerdo 12', $modificacion->justificacionFuentes);
        $this->assertSame(['1.2.1', '1.3.2'], $modificacion->fuentesDescuadradas());
    }

    public function test_si_las_fuentes_cuadran_la_justificacion_se_descarta(): void
    {
        $modificacion = NuevaModificacion::fromInput(['modificacion' => '1', 'acto_id' => '1', 'justificacion_fuentes' => 'Texto que sobra aquí', 'detalle' => [self::linea('I', '10'), self::linea('G', '10')]]);

        $this->assertSame('', $modificacion->justificacionFuentes);
        $this->assertSame([], $modificacion->fuentesDescuadradas());
    }

    public function test_un_total_descuadrado_no_se_puede_justificar(): void
    {
        $errores = self::errores(['modificacion' => '1', 'acto_id' => '1', 'justificacion_fuentes' => 'Una justificación larga', 'detalle' => [self::linea('I', '10'), self::linea('G', '9', ['fuente' => '1.3.2'])]]);

        $this->assertSame(['diferencia'], array_keys($errores));
    }

    public function test_marca_cada_linea_invalida_con_su_indice(): void
    {
        $errores = self::errores(['modificacion' => '3', 'acto_id' => '1', 'detalle' => [
            self::linea('I', '100'),
            self::linea('C', 'abc', ['medio_pago' => 'XXX']),
            self::linea('R', '100', ['fuente' => '']),
            self::linea('R', '0', ['fuente' => '']),
        ]]);

        $this->assertSame(['El tipo de la línea no corresponde a la modificación.'], $errores['detalle.0']);
        $this->assertSame(['El medio de pago debe ser CSF o SSF.', 'El valor debe ser mayor a cero.'], $errores['detalle.1']);
        $this->assertSame(['Falta el rubro o su fuente.'], $errores['detalle.2']);
        $this->assertSame(['Falta el rubro o su fuente.', 'El valor debe ser mayor a cero.', 'El rubro está repetido.'], $errores['detalle.3']);
    }

    public function test_un_rubro_de_inversion_no_lleva_cuenta(): void
    {
        $modificacion = NuevaModificacion::fromInput(['modificacion' => '1', 'acto_id' => '1', 'detalle' => [
            self::linea('I', '10'),
            self::linea('G', '10', ['tipo_gasto' => '3', 'cuenta' => '', 'bpin' => '2026000001', 'indicador' => '4003017000']),
        ]]);

        $this->assertTrue($modificacion->lineas[1]->esInversion());
    }
}
