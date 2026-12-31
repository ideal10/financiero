<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\Seguimiento;

use Modules\Contratacion\Seguimiento\HistorialNovedades;
use Modules\Contratacion\Seguimiento\InvalidNovedad;
use Modules\Contratacion\Seguimiento\Novedad;
use Modules\Contratacion\Seguimiento\TipoNovedad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Lo que dicen las novedades de un contrato del 01/02/2026 al 30/06/2026, y cuáles se pueden registrar. */
final class HistorialNovedadesTest extends TestCase
{
    private const string INICIO = '2026-02-01';

    private const string TERMINACION = '2026-06-30';

    /**
     * @param  list<array{string, string, 2?: array<string, mixed>}>  $novedades  tipo, fecha y lo demás
     */
    private static function historial(array $novedades): HistorialNovedades
    {
        return new HistorialNovedades(array_map(static fn (array $novedad, int $posicion): Novedad => self::novedad($novedad[0], $novedad[1], ($novedad[2] ?? []) + ['id' => $posicion + 1]), $novedades, array_keys($novedades)));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private static function novedad(string $tipo, string $fecha, array $datos = []): Novedad
    {
        return new Novedad(TipoNovedad::from($tipo), $fecha, ...$datos);
    }

    public function test_la_prorroga_y_el_reinicio_corren_la_terminacion_y_la_adicion_posterior_la_vuelve_a_correr(): void
    {
        $historial = self::historial([['suspension', '2026-03-01', ['hasta' => '2026-03-31']], ['reinicio', '2026-04-01', ['hasta' => '2026-07-31']], ['prorroga', '2026-07-01', ['hasta' => '2026-09-30']]]);

        $this->assertSame('2026-09-30', $historial->terminacion(self::TERMINACION));
        $this->assertSame('2026-12-31', $historial->terminacion('2026-12-31'), 'Una adición la llevó más lejos.');
        $this->assertSame('2026-07-31', $historial->hasta('2026-06-30')->terminacion(self::TERMINACION));
        $this->assertTrue($historial->hasta('2026-03-15')->estaSuspendido());
        $this->assertFalse($historial->estaSuspendido());
    }

    public function test_el_acta_de_inicio_y_la_terminacion_mandan_sobre_el_registro_y_la_anulada_no_cuenta(): void
    {
        $historial = self::historial([['inicio', '2026-02-10'], ['informe', '2026-03-01', ['avance' => 30.0]], ['informe', '2026-04-01', ['avance' => 80.0, 'vigente' => false]], ['terminacion', '2026-05-15']]);

        $this->assertSame(['2026-02-10', '2026-05-15', 30.0], [$historial->inicio(self::INICIO), $historial->terminacion(self::TERMINACION), $historial->avance()]);
        $this->assertCount(4, $historial->todas);
    }

    /**
     * @param  list<array{string, string, 2?: array<string, mixed>}>  $previas
     * @param  array{string, string, 2?: array<string, mixed>}  $nueva
     */
    #[DataProvider('rechazos')]
    public function test_rechaza_lo_que_no_tiene_sentido(array $previas, array $nueva, string $campo, string $mensaje): void
    {
        try {
            self::historial($previas)->revisar(self::novedad($nueva[0], $nueva[1], $nueva[2] ?? []), self::INICIO, self::TERMINACION, '2026-08-01');
            $this->fail('Debía rechazarla.');
        } catch (InvalidNovedad $error) {
            $this->assertSame($campo, $error->campo);
            $this->assertStringContainsString($mensaje, $error->getMessage());
        }
    }

    /**
     * @return iterable<string, array{list<array<mixed>>, array<mixed>, string, string}>
     */
    public static function rechazos(): iterable
    {
        yield 'del futuro' => [[], ['observacion', '2026-08-02'], 'fecha', 'posterior a hoy'];
        yield 'dos actas de inicio' => [[['inicio', '2026-02-01']], ['inicio', '2026-02-02'], 'tipo', 'ya tiene acta de inicio'];
        yield 'suspender lo suspendido' => [[['suspension', '2026-03-01', ['hasta' => '2026-04-01']]], ['suspension', '2026-03-05', ['hasta' => '2026-04-05']], 'tipo', 'ya está suspendido'];
        yield 'reiniciar sin suspensión' => [[], ['reinicio', '2026-03-05'], 'tipo', 'no está suspendido'];
        yield 'antes del inicio' => [[], ['cesion', '2026-01-15', ['parte' => 'X']], 'fecha', 'anterior al inicio del contrato, el 01/02/2026'];
        yield 'antes de la anterior' => [[['suspension', '2026-03-10', ['hasta' => '2026-04-01']]], ['reinicio', '2026-03-05'], 'fecha', 'anterior a la última novedad'];
        yield 'hasta antes de la fecha' => [[], ['suspension', '2026-03-10', ['hasta' => '2026-03-01']], 'hasta', 'anterior a la fecha'];
        yield 'prórroga que no prorroga' => [[], ['prorroga', '2026-06-01', ['hasta' => '2026-06-30']], 'hasta', 'posterior a la terminación actual, el 30/06/2026'];
        yield 'avance que baja' => [[['informe', '2026-03-01', ['avance' => 45.5]]], ['informe', '2026-04-01', ['avance' => 40.0]], 'avance', '45,5 %'];
        yield 'después de terminado' => [[['terminacion', '2026-06-30']], ['prorroga', '2026-07-01', ['hasta' => '2026-12-31']], 'tipo', 'ya tiene la terminación'];
        yield 'después de liquidado' => [[['terminacion', '2026-06-30'], ['liquidacion', '2026-07-15']], ['informe', '2026-07-20', ['avance' => 100.0]], 'tipo', 'ya está liquidado'];
    }

    public function test_un_informe_viejo_se_compara_con_los_de_antes_y_no_con_los_de_despues(): void
    {
        $this->expectNotToPerformAssertions();

        self::historial([['informe', '2026-05-01', ['avance' => 80.0]]])->revisar(self::novedad('informe', '2026-03-01', ['avance' => 20.0]), self::INICIO, self::TERMINACION, '2026-08-01');
    }

    public function test_no_se_anula_una_suspension_que_ya_tiene_reinicio(): void
    {
        $historial = self::historial([['suspension', '2026-03-01', ['hasta' => '2026-03-31']], ['reinicio', '2026-04-01']]);
        $historial->revisarAnulacion($historial->vigentes[1]);

        $this->expectException(InvalidNovedad::class);
        $this->expectExceptionMessage('Anule primero el reinicio.');
        $historial->revisarAnulacion($historial->vigentes[0]);
    }
}
