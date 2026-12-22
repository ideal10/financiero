<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConstitucionCierre;

use Modules\Presupuesto\ConstitucionCierre\InvalidConstitucion;
use Modules\Presupuesto\ConstitucionCierre\NuevaConstitucion;
use Modules\Presupuesto\ConstitucionCierre\TipoConstitucion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Lo que exige el formulario: el corte, el plazo, el acto, las firmas y la
 * justificación de cada reserva.
 */
final class NuevaConstitucionTest extends TestCase
{
    /**
     * @param  array<string, string>  $cambios
     */
    private static function nueva(array $cambios = [], TipoConstitucion $tipo = TipoConstitucion::Reservas, string $hoy = '2026-12-22', string $justificacion = 'La vía estuvo cerrada'): NuevaConstitucion
    {
        return NuevaConstitucion::desde($tipo, $cambios + [
            'vigencia' => '2025', 'fecha' => '2026-01-20', 'tipo_acto' => '2', 'numero_acto' => '12', 'concepto' => 'Cierre de la vigencia', 'total' => '100.50',
            'ordenador' => 'LUIS', 'ordenador_cargo' => 'Alcalde', 'responsable' => 'EVA', 'responsable_cargo' => 'Jefe',
            'lineas' => (string) json_encode([['llave' => str_repeat('a', 40), 'justificacion' => $justificacion]]),
        ], $hoy);
    }

    public function test_un_formulario_completo(): void
    {
        $nueva = self::nueva(['motivo_extemporanea' => 'No aplica en este caso']);

        $this->assertSame([str_repeat('a', 40) => 'La vía estuvo cerrada'], $nueva->justificaciones);
        $this->assertSame([100.5, ''], [$nueva->total, $nueva->motivoExtemporanea], 'En plazo, el motivo no se guarda.');
        $this->assertSame(['2025-12-31', '2026-01-20', '2026-12-31'], [$nueva->plazo->corte, $nueva->plazo->limite, $nueva->plazo->fenece]);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function rechazos(): iterable
    {
        yield 'antes del corte' => [['fecha' => '2025-12-30'], 'fecha'];
        yield 'después de fenecer' => [['fecha' => '2027-01-02'], 'fecha'];
        yield 'futura' => [['fecha' => '2026-12-23'], 'fecha'];
        yield 'fecha inexistente' => [['fecha' => '2026-02-30'], 'fecha'];
        yield 'fuera de plazo sin motivo' => [['fecha' => '2026-01-21'], 'motivo_extemporanea'];
        yield 'sin tipo de acto' => [['tipo_acto' => '9'], 'tipo_acto'];
        yield 'sin número' => [['numero_acto' => ' '], 'numero_acto'];
        yield 'sin concepto' => [['concepto' => 'corto'], 'concepto'];
        yield 'sin ordenador' => [['ordenador' => ''], 'ordenador'];
        yield 'sin quien firma' => [['responsable' => ''], 'responsable'];
        yield 'sin líneas' => [['lineas' => '[]'], 'lineas'];
        yield 'líneas dañadas' => [['lineas' => '[{"llave":"x"}]'], 'lineas'];
    }

    /**
     * @param  array<string, string>  $cambios
     */
    #[DataProvider('rechazos')]
    public function test_lo_que_no_se_admite(array $cambios, string $campo): void
    {
        try {
            self::nueva($cambios);
            $this->fail('Admitió el formulario.');
        } catch (InvalidConstitucion $error) {
            $this->assertSame([$campo], array_keys($error->errors));
        }
    }

    public function test_la_vigencia_tiene_que_haber_llegado_al_31_de_diciembre(): void
    {
        $this->assertSame('2026', self::nueva(['vigencia' => '2026', 'fecha' => '2026-12-31'], hoy: '2026-12-31')->plazo->vigencia);

        $this->expectException(InvalidConstitucion::class);
        $this->expectExceptionMessage('La vigencia 2026 no ha terminado');
        self::nueva(['vigencia' => '2026', 'fecha' => '2026-12-22']);
    }

    public function test_cada_reserva_se_justifica_y_las_cuentas_por_pagar_no(): void
    {
        $this->assertCount(1, self::nueva(tipo: TipoConstitucion::CuentasPorPagar, justificacion: '')->justificaciones);

        $this->expectException(InvalidConstitucion::class);
        $this->expectExceptionMessage('no tiene justificación');
        self::nueva(justificacion: 'corta');
    }

    public function test_fuera_de_plazo_se_guarda_el_motivo(): void
    {
        $this->assertSame('Se expidió tarde el decreto', self::nueva(['fecha' => '2026-02-01', 'motivo_extemporanea' => 'Se expidió  tarde el decreto'])->motivoExtemporanea);
    }
}
