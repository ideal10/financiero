<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use Modules\Presupuesto\PresupuestoInicial\FiltroInversionInicial;
use Modules\Presupuesto\PresupuestoInicial\InvalidCapturaInicial;
use Modules\Presupuesto\PresupuestoInicial\InversionInicialQuery;
use Modules\Presupuesto\PresupuestoInicial\ValorInversion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lo que envía la pantalla de Inicial de inversión: el filtro y el valor.
 */
final class ValorInversionTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private static function entrada(array $cambios = []): array
    {
        return [
            'pdt' => '1', 'vigencia' => '2026', 'bpin' => 'B2', 'indicador' => '459903100', 'meta' => '', 'fuente' => '1.2.1', 'medio_pago' => 'SSF',
            'valor' => '1,234,567.891', 'vigencia_gasto' => '1', 'politica_publica' => '', 'detalle_sectorial' => '', 'sectorial_gasto' => '', ...$cambios,
        ];
    }

    public function test_lee_el_valor_con_miles_y_redondea_a_dos_decimales(): void
    {
        $valor = ValorInversion::fromInput(self::entrada());

        $this->assertSame(1234567.89, $valor->valor);
        $this->assertSame(['1', '0', '0'], [$valor->politicaPublica, $valor->detalleSectorial, $valor->sectorialGasto], 'Vacíos toman los valores por defecto de la legacy.');
        $this->assertSame('valorssf', $valor->columnaValor());
        $this->assertSame('valorcsf', ValorInversion::fromInput(self::entrada(['medio_pago' => 'CSF']))->columnaValor());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidos(): array
    {
        return [
            'valor negativo' => [['valor' => '-1'], 'valor'],
            'valor que no es número' => [['valor' => 'abc'], 'valor'],
            'situación de fondos' => [['medio_pago' => 'XXX'], 'medio_pago'],
            'sin proyecto' => [['bpin' => ' '], 'bpin'],
            'sin indicador' => [['indicador' => ''], 'indicador'],
            'sin fuente' => [['fuente' => ''], 'fuente'],
            'sin vigencia del gasto' => [['vigencia_gasto' => ''], 'vigencia_gasto'],
            'vigencia' => [['vigencia' => '26'], 'vigencia'],
            'plan' => [['pdt' => 'x'], 'vigencia'],
        ];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('invalidos')]
    public function test_rechaza_lo_incompleto(array $cambios, string $campo): void
    {
        try {
            ValorInversion::fromInput(self::entrada($cambios));
            $this->fail('Debía rechazarse.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertArrayHasKey($campo, $error->errors);
        }
    }

    public function test_el_filtro_exige_plan_y_vigencia(): void
    {
        $filtro = FiltroInversionInicial::fromInput(['pdt' => '3', 'vigencia' => '2026', 'seccion' => ' 16 ', 'dependencia' => '']);
        $this->assertSame([3, '2026', '16', ''], [$filtro->pdt, $filtro->vigencia, $filtro->seccion, $filtro->dependencia]);

        try {
            FiltroInversionInicial::fromInput(['pdt' => '', 'vigencia' => 'abcd']);
            $this->fail('Debía rechazarse.');
        } catch (InvalidCapturaInicial $error) {
            $this->assertSame(['pdt', 'vigencia'], array_keys($error->errors));
        }
    }

    public function test_el_codigo_del_rubro_es_el_de_la_pantalla_legacy(): void
    {
        $this->assertSame('12.06.0800.005.00-B-1.2.4', InversionInicialQuery::codigoPantalla('12', '1206', '0800', '120600500', 'B', '', '1.2.4'));
        $this->assertSame('12.06.0800.005-B-M-1.2.4', InversionInicialQuery::codigoPantalla('12', '1206', '0800', '1206005', 'B', 'M', '1.2.4'), 'Sin la parte del indicador, no se pone el punto.');
    }
}
