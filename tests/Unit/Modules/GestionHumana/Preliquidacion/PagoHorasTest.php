<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Preliquidacion;

use Modules\GestionHumana\Preliquidacion\InvalidHoras;
use Modules\GestionHumana\Preliquidacion\PagoHoras;
use Modules\GestionHumana\Preliquidacion\TipoHora;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PagoHorasTest extends TestCase
{
    /** 1.900.000 entre 190 horas: la hora vale 10.000. */
    #[DataProvider('unaHora')]
    public function test_una_hora_de_cada_clase(TipoHora $tipo, float $valor, bool $esRecargo): void
    {
        $pago = PagoHoras::calcular(1_900_000, 190, [$tipo->value => 1]);

        $this->assertSame([10_000.0, $valor, $valor], [$pago->valorHora, $pago->valores[$tipo->value], $pago->total()]);
        $this->assertSame($esRecargo ? [0.0, $valor] : [$valor, 0.0], [$pago->extras, $pago->recargos]);
    }

    /** @return iterable<string, array{TipoHora, float, bool}> */
    public static function unaHora(): iterable
    {
        yield 'extra diurna' => [TipoHora::ExtraDiurna, 12_500.0, false];
        yield 'extra nocturna' => [TipoHora::ExtraNocturna, 17_500.0, false];
        yield 'extra dominical diurna' => [TipoHora::ExtraDominicalDiurna, 20_000.0, false];
        yield 'extra dominical nocturna' => [TipoHora::ExtraDominicalNocturna, 25_000.0, false];
        yield 'nocturno: solo el recargo, la hora ya está en el sueldo' => [TipoHora::RecargoNocturno, 3_500.0, true];
        yield 'dominical diurno: el doble, además del sueldo' => [TipoHora::RecargoDominicalDiurno, 20_000.0, true];
        yield 'dominical nocturno: el doble y el 35 %' => [TipoHora::RecargoDominicalNocturno, 23_500.0, true];
    }

    /** Antes el valor del dominical diurno salía en la columna del nocturno, y al revés. */
    public function test_desde_la_tabla_cada_valor_queda_en_su_clase(): void
    {
        $pago = PagoHoras::fromRow(['salario' => '1900000', 'ord_diurna' => '2', 'ord_nocturna' => '0', 'dom_diurna' => '0', 'dom_nocturna' => '0', 'rec_nocturna' => '0', 'rec_dom_diurna' => '1', 'rec_dom_nocturna' => '3'], 190);

        $this->assertSame([25_000.0, 20_000.0, 70_500.0], [$pago->valores['ordinaria_diurna'], $pago->valores['recargo_dominical_diurno'], $pago->valores['recargo_dominical_nocturno']]);
        $this->assertSame([25_000.0, 90_500.0, 115_500.0], [$pago->extras, $pago->recargos, $pago->total()]);
    }

    public function test_sin_horas_mensuales_o_sin_escribir_queda_en_cero(): void
    {
        $this->assertSame(0.0, PagoHoras::calcular(1_900_000, 0, ['ordinaria_diurna' => 5])->total());
        $this->assertSame(0.0, PagoHoras::calcular(1_900_000, 190, ['ordinaria_diurna' => ''])->total());
    }

    /** La tabla guarda enteros: 1,5 horas se pagaban como 1 sin decirlo. */
    #[DataProvider('invalidas')]
    public function test_no_acepta_horas_que_no_se_pueden_guardar(mixed $horas): void
    {
        $this->expectException(InvalidHoras::class);
        PagoHoras::calcular(1_900_000, 190, ['ordinaria_diurna' => $horas]);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidas(): array
    {
        return ['negativas' => ['-1'], 'con decimales' => ['1.5'], 'texto' => ['dos']];
    }

    public function test_la_pantalla_recibe_un_factor_por_clase(): void
    {
        $this->assertSame(['ordinaria_diurna' => 1.25, 'ordinaria_nocturna' => 1.75, 'dominical_diurna' => 2.0, 'dominical_nocturna' => 2.5, 'recargo_nocturno' => 0.35, 'recargo_dominical_diurno' => 2.0, 'recargo_dominical_nocturno' => 2.35], array_combine(array_column(TipoHora::cases(), 'value'), array_map(static fn (TipoHora $tipo): float => $tipo->factor(), TipoHora::cases())));
    }
}
