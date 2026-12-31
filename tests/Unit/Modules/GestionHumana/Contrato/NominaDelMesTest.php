<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\MesContrato;
use Modules\GestionHumana\Contrato\NominaDelMes;
use Modules\GestionHumana\Contrato\TramoNomina;
use Modules\GestionHumana\Prestacion\Mes;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Preliquidacion\TablasPreliquidacion;

final class NominaDelMesTest extends TestCase
{
    use TablasPreliquidacion;

    public function test_un_ascenso_parte_el_mes(): void
    {
        $contratos = $this->mes($this->preliquidacionDatabase(), 2026, 6);

        $this->assertSame([3, 2, 1], array_keys($contratos));
        $this->assertSame([[10, 'AUXILIAR', 3000000.0, 15, 0, 0], [20, 'JEFE', 6000000.0, 15, 0, 0]], self::tramos($contratos[1]));
        $this->assertSame(['ANA RUÍZ', '10', 20, 6000000.0, 30], [$contratos[1]->nombre, $contratos[1]->documento, $contratos[1]->cargo, $contratos[1]->salario, $contratos[1]->dias()]);
        $this->assertSame([[10, 'AUXILIAR', 3000000.0, 30, 0, 0]], self::tramos($contratos[2]));
        // Se retira después: ese mes trabaja completo.
        $this->assertSame([30, []], [$contratos[3]->dias(), $contratos[3]->avisos]);
    }

    public function test_paga_hasta_el_retiro_y_desde_el_ingreso(): void
    {
        $db = $this->preliquidacionDatabase();
        $db->statement("UPDATE hum_contratos SET fecha_inicial = '2026-02-09' WHERE id = 2");
        $db->statement("UPDATE hum_contratos_cargos SET desde = '2026-02-09' WHERE contrato_id = 2");

        $this->assertSame(15, $this->mes($db, 2026, 11)[3]->dias());
        $this->assertSame([], $this->mes($db, 2026, 12)[3]->tramos);
        // Del 9 al 28 de febrero: el 28 vale por tres.
        $this->assertSame(22, $this->mes($db, 2026, 2)[2]->dias());
        $this->assertSame([], $this->mes($db, 2026, 1)[2]->tramos);
    }

    public function test_un_terminado_sin_fecha_solo_sale_si_se_pide_y_avisa(): void
    {
        $db = $this->preliquidacionDatabase();

        $contrato = (new NominaDelMes($db))->contratos(new Mes(2026, 6), [4])[4];
        $this->assertSame([30, ['el contrato está terminado y no tiene fecha de retiro: escríbala en su Historial']], [$contrato->dias(), $contrato->avisos]);

        $db->statement("UPDATE hum_contratos SET fecha_final = '2026-06-27' WHERE id = 4");
        $contrato = (new NominaDelMes($db))->contratos(new Mes(2026, 6), [4])[4];
        $this->assertSame([27, 2], [$contrato->dias(), count($contrato->avisos)]);
    }

    public function test_una_renovacion_rige_desde_su_fecha(): void
    {
        $db = $this->preliquidacionDatabase();
        $db->statement("UPDATE hum_contratos SET estado = 'RENOVADO', fecha_final = '2026-06-20' WHERE id = 2");

        $this->assertSame([20, ['el contrato termina el 20/06/2026: se proponen los días hasta esa fecha']], [$this->mes($db, 2026, 6)[2]->dias(), $this->mes($db, 2026, 6)[2]->avisos]);
        $this->assertSame([30, ['el contrato terminaba el 20/06/2026: renuévelo o registre el retiro']], [$this->mes($db, 2026, 7)[2]->dias(), $this->mes($db, 2026, 7)[2]->avisos]);

        $db->statement("INSERT INTO hum_contratos_novedades VALUES (20, 2, 1, NULL)");
        $db->statement("INSERT INTO hum_contratos_renovacion (novedad_id, periodo, fecha_inicial, fecha_final) VALUES (20, 1, '2026-06-21', '2026-12-31')");
        $this->assertSame([30, []], [$this->mes($db, 2026, 6)[2]->dias(), $this->mes($db, 2026, 6)[2]->avisos]);
        // En mayo todavía rige el contrato inicial.
        $this->assertSame([], $this->mes($db, 2026, 5)[2]->avisos);
    }

    public function test_las_novedades_quitan_dias_al_cargo_de_sus_fechas(): void
    {
        $db = $this->preliquidacionDatabase();
        $this->assertSame([[10, 'AUXILIAR', 3000000.0, 30, 3, 0]], self::tramos($this->mes($db, 2026, 5)[2]));

        $columnas = '(num_inca, doc_funcionario, salario, fecha_ini, fecha_fin, estado, cod_fun, tipo_inca)';
        $db->statement("INSERT INTO hum_incapacidades $columnas VALUES (1, '10', 0, '2026-06-14', '2026-06-18', 'S', 1, 'EG'), (2, '99', 0, '2026-06-01', '2026-06-05', 'S', 2, 'EG'), (3, '20', 0, '2026-06-01', '2026-06-05', 'N', 2, 'EG')");
        $db->statement("INSERT INTO hum_incapacidades_det (num_inca, doc_funcionario, vigencia, mes, dias_inca, cod_fun) VALUES (1, '10', '2026', '6', 5, 1), (2, '99', '2026', '6', 5, 2), (3, '20', '2026', '6', 5, 2)");

        $contratos = $this->mes($db, 2026, 6);
        $this->assertSame([2, 3], array_column($contratos[1]->tramos, 'incapacidad'));
        // La 2 es de quien tuvo antes ese número de contrato y la 3 está inactiva.
        $this->assertSame([0], array_column($contratos[2]->tramos, 'incapacidad'));

        // Los días escritos a mano que no caben en las fechas quedan en el último cargo.
        $db->statement('UPDATE hum_incapacidades_det SET dias_inca = 9 WHERE num_inca = 1');
        $this->assertSame([2, 7], array_column($this->mes($db, 2026, 6)[1]->tramos, 'incapacidad'));
    }

    public function test_un_periodo_mas_corto_no_se_reparte(): void
    {
        $db = $this->preliquidacionDatabase();
        $db->statement('UPDATE hum_contratos SET periodo = 2 WHERE id = 1');

        $this->assertSame([[20, 'JEFE', 6000000.0, 15, 0, 0]], self::tramos($this->mes($db, 2026, 6)[1]));
    }

    public function test_un_encargo_sin_respuesta_avisa(): void
    {
        $db = $this->preliquidacionDatabase();
        $db->statement("UPDATE hum_contratos_cargos SET motivo = 'encargo' WHERE id = 2");
        $this->assertSame(['está en un encargo y no se dijo si se paga la diferencia: se propone el salario del encargo'], $this->mes($db, 2026, 6)[1]->avisos);

        $db->statement("UPDATE hum_contratos_cargos SET paga_diferencia = 'N' WHERE id = 2");
        $contrato = $this->mes($db, 2026, 6)[1];
        $this->assertSame([[[10, 'AUXILIAR', 3000000.0, 30, 0, 0]], [], 10], [self::tramos($contrato), $contrato->avisos, $contrato->cargo]);
    }

    /** @return array<int, MesContrato> */
    private function mes(Connection $db, int $anio, int $mes): array
    {
        return (new NominaDelMes($db))->contratos(new Mes($anio, $mes));
    }

    /** @return list<array{int, string, float, int, int, int}> */
    private static function tramos(MesContrato $contrato): array
    {
        return array_map(static fn (TramoNomina $tramo): array => [$tramo->cargo, $tramo->nombreCargo, $tramo->salario, $tramo->dias, $tramo->vacaciones, $tramo->incapacidad], $contrato->tramos);
    }
}
