<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Vacacion;

use Modules\GestionHumana\Vacacion\InvalidVacacion;
use Modules\GestionHumana\Vacacion\Modalidad;
use Modules\GestionHumana\Vacacion\Vacacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VacacionTest extends TestCase
{
    private const array ENTRADA = ['fecha_inicial' => '2026-12-21', 'fecha_final' => '2027-01-12', 'modalidad' => 'disfrutadas', 'periodos' => '1'];

    public function test_los_dias_son_los_del_calendario_con_el_primero_y_el_ultimo(): void
    {
        $vacacion = Vacacion::fromInput(self::ENTRADA);

        $this->assertSame([23, Modalidad::Disfrutadas, 1], [$vacacion->diasCalendario(), $vacacion->modalidad, $vacacion->periodos]);
        $this->assertSame(1, Vacacion::fromInput(['fecha_final' => '2026-12-21'] + self::ENTRADA)->diasCalendario());
        $this->assertEquals($vacacion, Vacacion::fromRow((object) ['fecha_ini' => '2026-12-21', 'fecha_fin' => '2027-01-12', 'modalidad' => 'disfrutadas', 'periodos' => '1']));
    }

    /** @param  array<string, mixed>  $cambios */
    #[DataProvider('invalidas')]
    public function test_lo_que_no_se_puede_guardar(array $cambios, string $mensaje): void
    {
        $this->expectExceptionObject(new InvalidVacacion($mensaje));

        Vacacion::fromInput($cambios + self::ENTRADA);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalidas(): iterable
    {
        yield 'sin fecha final' => [['fecha_final' => ''], 'Escriba la fecha inicial y la final.'];
        yield 'una fecha que no existe' => [['fecha_inicial' => '2026-02-30'], 'Escriba la fecha inicial y la final.'];
        yield 'al revés' => [['fecha_final' => '2026-12-20'], 'La fecha final no puede ser anterior a la inicial.'];
        yield 'otra modalidad' => [['modalidad' => 'x'], 'Escoja si las vacaciones son disfrutadas o compensadas en dinero.'];
        yield 'tres periodos' => [['periodos' => '3'], 'Escoja cuántos periodos se pagan.'];
        yield 'compensadas sin periodo' => [['modalidad' => 'compensadas', 'periodos' => '0'], 'Las compensadas en dinero son de un periodo completo. Los días que faltaban son solo de unas disfrutadas.'];
    }
}
