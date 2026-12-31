<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\Seguimiento;

use Modules\Contratacion\RegistroContrato\TipoContrato;
use Modules\Contratacion\Seguimiento\InvalidNovedad;
use Modules\Contratacion\Seguimiento\Novedad;
use Modules\Contratacion\Seguimiento\PlazoLiquidacion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NovedadTest extends TestCase
{
    public function test_lee_solo_los_datos_de_su_tipo(): void
    {
        $novedad = Novedad::desde(['tipo' => 'poliza', 'fecha' => '2026-03-01', 'numero' => ' P-1 ', 'parte' => 'Seguros', 'hasta' => '2026-12-31', 'valor' => '1,500,000.50', 'avance' => '40']);

        $this->assertSame([1500000.5, null, 'P-1'], [$novedad->valor, $novedad->avance, $novedad->numero]);
        $this->assertSame('Número de la póliza: P-1 · Aseguradora: Seguros · Vigente hasta: 31/12/2026 · Valor asegurado: $ 1,500,000.50', $novedad->resumen());
    }

    /**
     * @param  array<string, mixed>  $entrada
     */
    #[DataProvider('invalidas')]
    public function test_dice_en_que_campo_esta_el_error(array $entrada, string $campo): void
    {
        try {
            Novedad::desde($entrada + ['fecha' => '2026-03-01']);
            $this->fail('Debía rechazarla.');
        } catch (InvalidNovedad $error) {
            $this->assertSame($campo, $error->campo);
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidas(): iterable
    {
        yield 'sin tipo' => [['tipo' => 'adicion'], 'tipo'];
        yield 'fecha que no existe' => [['tipo' => 'inicio', 'fecha' => '2026-02-30'], 'fecha'];
        yield 'prórroga sin fecha nueva' => [['tipo' => 'prorroga'], 'hasta'];
        yield 'avance de más de 100' => [['tipo' => 'informe', 'avance' => '101'], 'avance'];
        yield 'avance que no es número' => [['tipo' => 'informe', 'avance' => 'casi'], 'avance'];
        yield 'observación vacía' => [['tipo' => 'observacion'], 'descripcion'];
        yield 'texto muy largo' => [['tipo' => 'cesion', 'parte' => str_repeat('x', 201)], 'parte'];
        yield 'una lista en vez de un texto' => [['tipo' => 'cesion', 'parte' => ['x']], 'parte'];
    }

    #[DataProvider('plazos')]
    public function test_plazo_para_liquidar(string $corte, int $tipo, PlazoLiquidacion $plazo): void
    {
        $this->assertSame($plazo, PlazoLiquidacion::en($corte, '2025-10-31', $tipo));
    }

    /**
     * @return iterable<string, array{string, int, PlazoLiquidacion}>
     */
    public static function plazos(): iterable
    {
        yield 'cuatro meses, hasta el último de febrero' => ['2026-02-28', TipoContrato::Obra->value, PlazoLiquidacion::ComunAcuerdo];
        yield 'el día siguiente' => ['2026-03-01', TipoContrato::Obra->value, PlazoLiquidacion::Unilateral];
        yield 'pasados los seis meses' => ['2026-05-01', TipoContrato::Obra->value, PlazoLiquidacion::UltimosDosAnios];
        yield 'el último día' => ['2028-04-30', TipoContrato::Obra->value, PlazoLiquidacion::UltimosDosAnios];
        yield 'vencido' => ['2028-05-01', TipoContrato::Obra->value, PlazoLiquidacion::Vencido];
        yield 'servicios profesionales' => ['2028-05-01', TipoContrato::ServiciosProfesionales->value, PlazoLiquidacion::NoObligatoria];
    }
}
