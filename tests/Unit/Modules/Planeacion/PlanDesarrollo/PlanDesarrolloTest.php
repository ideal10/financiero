<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\PlanDesarrollo;

use Modules\Planeacion\PlanDesarrollo\InvalidPlanDesarrollo;
use Modules\Planeacion\PlanDesarrollo\PlanDesarrollo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PlanDesarrolloTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function envio(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Plan uno', 'periodo' => '1', 'mandatario' => 'Ana Ruiz', 'fecha_inicio' => '2024-01-01', 'fecha_final' => '2027-12-31',
            'vision' => 'Un municipio mejor', 'objetivos' => ['Salud', 'Vías'],
        ];
    }

    /** Quirk: nombre y visión en mayúsculas; mandatario y objetivos como se escriben. */
    public function test_nombre_y_vision_van_en_mayusculas_y_lo_demas_como_se_escribe(): void
    {
        $plan = PlanDesarrollo::fromInput(self::envio(['nombre' => '  Niñez   primero ', 'vision' => "Agua\npara todos", 'objetivos' => [' Vías #1 ', '', 'Salud, agua']]));

        $this->assertSame('NIÑEZ PRIMERO', $plan->nombre);
        $this->assertSame('AGUA PARA TODOS', $plan->vision);
        $this->assertSame('Ana Ruiz', $plan->mandatario);
        $this->assertSame(['Vías #1', 'Salud, agua'], $plan->objetivos);
        $this->assertSame('["Vías #1","Salud, agua"]', $plan->columnas()['objetivos']);
    }

    /** Un plan anterior guardó sus objetivos como un solo texto. */
    public function test_un_texto_con_comas_es_un_solo_objetivo(): void
    {
        $this->assertSame(['Garantizar salud, agua y vías, para todos.'], PlanDesarrollo::leerObjetivos('Garantizar salud, agua y vías, para todos.'));
        $this->assertSame(['Salud', 'Vías'], PlanDesarrollo::leerObjetivos('["Salud","Vías"]'));
        $this->assertSame([], PlanDesarrollo::leerObjetivos(''));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidos(): iterable
    {
        yield 'sin nombre' => [['nombre' => ' '], 'nombre'];
        yield 'nombre largo' => [['nombre' => str_repeat('ñ', 101)], 'nombre'];
        yield 'sin periodo' => [['periodo' => ''], 'periodo'];
        yield 'sin mandatario' => [['mandatario' => ''], 'mandatario'];
        yield 'fecha que no existe' => [['fecha_inicio' => '2024-02-31'], 'fecha_inicio'];
        yield 'sin fecha final' => [['fecha_final' => ''], 'fecha_final'];
        yield 'fechas al revés' => [['fecha_inicio' => '2025-01-01', 'fecha_final' => '2024-12-31'], 'fecha_final'];
        yield 'sin visión' => [['vision' => ''], 'vision'];
        yield 'visión que no cabe' => [['vision' => str_repeat('a', 65536)], 'vision'];
        yield 'sin objetivos' => [['objetivos' => [' ']], 'objetivos'];
        yield 'objetivos que no caben' => [['objetivos' => [str_repeat('a', 65535)]], 'objetivos'];
    }

    /**
     * @param  array<string, mixed>  $cambios
     */
    #[DataProvider('invalidos')]
    public function test_rechaza_lo_que_falta_o_no_cabe(array $cambios, string $campo): void
    {
        try {
            PlanDesarrollo::fromInput(self::envio($cambios));
            $this->fail('Se esperaba un error.');
        } catch (InvalidPlanDesarrollo $error) {
            $this->assertSame($campo, $error->campo);
        }
    }

    public function test_un_nombre_de_cien_caracteres_cabe(): void
    {
        $this->assertSame(100, mb_strlen(PlanDesarrollo::fromInput(self::envio(['nombre' => str_repeat('ñ', 100)]))->nombre));
    }
}
