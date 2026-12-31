<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Descuento;

use Modules\GestionHumana\Descuento\CupoDescuento;
use Modules\GestionHumana\Descuento\CupoRepository;
use Modules\GestionHumana\Descuento\InvalidDescuento;
use Modules\GestionHumana\Descuento\LimiteLibranza;
use Modules\GestionHumana\VariableDescuento\ClaseDescuento;
use PHPUnit\Framework\TestCase;

final class LimiteLibranzaTest extends TestCase
{
    use TablasDescuento;

    public function test_el_cupo_es_la_mitad_del_neto_menos_lo_demas(): void
    {
        $cupo = new CupoDescuento(3_000_000, 240_000, 500_000, 1_750_905);

        $this->assertSame([2_760_000.0, 880_000.0], [$cupo->neto(), $cupo->disponible()]);
        $this->assertSame(['alimentos' => 1_500_000.0, 'demas' => 249_819.0], $cupo->embargo());
        $this->assertSame(0.0, (new CupoDescuento(3_000_000, 240_000, 2_000_000, 0))->disponible());
        $this->assertSame(0.0, (new CupoDescuento(1_000_000, 0, 0, 1_750_905))->embargo()['demas']);
    }

    /** Contrato 1: 3.000.000, con un embargo de 500.000 en enero y una prima que no cuenta. */
    public function test_lee_el_salario_y_lo_que_ya_se_descuenta_en_el_mes(): void
    {
        $this->descuentosDatabase();
        $cupos = new CupoRepository($this->throwawayConnection());

        $enero = $cupos->de(1, '2026-01');
        $this->assertSame([3_000_000.0, 240_000.0, 500_000.0, 880_000.0], [$enero->salario, $enero->deLey, $enero->otros, $enero->disponible()]);
        $this->assertSame(1_380_000.0, $cupos->de(1, '2026-01', 1)->disponible(), 'sin contar el que se edita');
        $this->assertSame(1_380_000.0, $cupos->de(1, '2026-03')->disponible(), 'el descuento de marzo está inactivo');
        $this->assertNull($cupos->de(99, '2026-01'));
    }

    /** Una libranza a varios años no se detiene porque falten los parámetros de 2029. */
    public function test_un_anio_sin_parametros_usa_los_del_ultimo(): void
    {
        $this->descuentosDatabase();

        $this->assertSame(1_380_000.0, (new CupoRepository($this->throwawayConnection()))->de(1, '2029-01')->disponible());
    }

    /** Contrato 2: 8.000.000, renovado en otro cargo y pensionado. */
    public function test_el_pensionado_no_aporta_a_pension_y_el_renovado_usa_su_cargo_nuevo(): void
    {
        $this->descuentosDatabase();
        $cupo = (new CupoRepository($this->throwawayConnection()))->de(2, '2026-01');

        // Salud, 320.000. Retención: 7.680.000 menos el 25 % son 109,98 UVT; (109,98 - 95) x 19 %.
        $this->assertSame(8_000_000.0, $cupo->salario);
        $this->assertEqualsWithDelta(320_000 + (5_760_000 / 52374 - 95) * 0.19 * 52374, $cupo->deLey, 0.5);
    }

    public function test_solo_la_libranza_que_no_cabe_se_detiene(): void
    {
        $this->descuentosDatabase();
        $limite = new LimiteLibranza($this->throwawayConnection());

        $this->assertSame([ClaseDescuento::Libranza, ClaseDescuento::Embargo, ClaseDescuento::SinDefinir, ClaseDescuento::SinDefinir], [$limite->clase('CSF', '02'), $limite->clase('CSF', '08'), $limite->clase('SSF', '02'), $limite->clase('CSF', '03')]);
        $limite->exigir(1, ClaseDescuento::Libranza, [$this->cuota('2026-01', 880_000)]);
        $limite->exigir(1, ClaseDescuento::Embargo, [$this->cuota('2026-01', 2_000_000)]);
        $limite->exigir(1, ClaseDescuento::Libranza, [$this->cuota('2026-01', 2_000_000, '43')]);

        $this->expectExceptionObject(new InvalidDescuento('La cuota de 01/2026 es de $880,001.00 y en ese mes solo hay cupo para $880,000.00: el empleado debe recibir al menos la mitad de su neto.'));
        $limite->exigir(1, ClaseDescuento::Libranza, [$this->cuota('2026-02', 100), $this->cuota('2026-01', 500_000), $this->cuota('2026-01', 380_001)]);
    }

    /** La 4 es una libranza de 1.500.000 que ya pasaba el límite. */
    public function test_la_que_ya_lo_pasaba_se_puede_bajar_pero_no_subir(): void
    {
        $this->descuentosDatabase();
        $limite = new LimiteLibranza($this->throwawayConnection());
        $limite->exigir(1, ClaseDescuento::Libranza, [$this->cuota('2026-05', 1_500_000)], 4);
        $limite->exigir(1, ClaseDescuento::Libranza, [$this->cuota('2026-05', 1_400_000)], 4);

        $this->expectException(InvalidDescuento::class);
        $limite->exigir(1, ClaseDescuento::Libranza, [$this->cuota('2026-05', 1_500_001)], 4);
    }

    public function test_reactivar_una_libranza_inactiva_tambien_se_revisa(): void
    {
        $con = $this->descuentosDatabase();
        $limite = new LimiteLibranza($this->throwawayConnection());
        $limite->exigirReactivacion(4);
        $con->query("UPDATE humretenempleados SET estado = 'N' WHERE id = 4");

        $this->expectException(InvalidDescuento::class);
        $limite->exigirReactivacion(4);
    }

    /** @return array<string, mixed> */
    private function cuota(string $mes, float $valor, string $pago = '01'): array
    {
        return ['mes' => $mes, 'valor' => $valor, 'tipo_pago' => $pago, 'estado' => 'S'];
    }
}
