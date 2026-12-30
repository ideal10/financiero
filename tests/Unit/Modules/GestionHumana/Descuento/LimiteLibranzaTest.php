<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Descuento;

use Modules\GestionHumana\Descuento\CupoDescuento;
use Modules\GestionHumana\Descuento\CupoRepository;
use Modules\GestionHumana\Descuento\InvalidDescuento;
use Modules\GestionHumana\Descuento\LimiteLibranza;
use Modules\GestionHumana\VariableDescuento\ClaseDescuento;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\VariablesGenerales\VariablesGeneralesTables;

final class LimiteLibranzaTest extends TestCase
{
    use VariablesGeneralesTables;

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

    private function descuentosDatabase(): mysqli
    {
        $con = $this->variablesDatabase();
        foreach ([
            "UPDATE admfiscales SET uvt = 52374 WHERE vigencia = '2026'",
            'CREATE TABLE hum_contratos (id INT PRIMARY KEY, cargo_id INT, estado VARCHAR(20))',
            "INSERT INTO hum_contratos VALUES (1, 10, 'ACTIVO'), (2, 10, 'RENOVADO')",
            'CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT)',
            'INSERT INTO hum_contratos_novedades VALUES (7, 2)',
            'CREATE TABLE hum_contratos_renovacion (id INT PRIMARY KEY, novedad_id INT, cargo_id INT, fecha_inicial DATETIME)',
            "INSERT INTO hum_contratos_renovacion VALUES (1, 7, 10, '2025-01-01'), (2, 7, 20, '2026-01-01')",
            'CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, clasificacion INT)',
            'INSERT INTO planaccargos VALUES (10, 1), (20, 2)',
            'CREATE TABLE hum_nivel_salarial_valores (nivel_id MEDIUMINT, vigencia SMALLINT, valor DOUBLE, PRIMARY KEY (nivel_id, vigencia))',
            'INSERT INTO hum_nivel_salarial_valores VALUES (1, 2026, 3000000), (2, 2026, 8000000)',
            'CREATE TABLE humparametrosliquida (id INT PRIMARY KEY, '.implode(', ', array_map(static fn (string $columna): string => $columna.' VARCHAR(30)', [
                'aprueba', 'sueldo', 'prima_navidad', 'prima_vacaciones', 'indemni_vacaciones', 'bonifica_direccion', 'int_cesantias',
                'sub_alimentacion', 'aux_transporte', 'aux_cesantias', 'recar_nocturno', 'horaext_diurno', 'horaext_nocturno', 'horaord_dominical',
                'horaext_diurnadom', 'horaext_noctdom', 'cajacompensacion', 'icbf', 'sena', 'iti', 'esap',
                'arp', 'salud_empleador', 'salud_empleado', 'pension_empleador', 'pension_empleado', 'provi_cesantias', 'int_cesantiaspara',
                'incapacidades', 'horas_mensuales', 'aprendiz_sena', 'retencion', 'salario_retroactivo', 'sub_alimentacion_retroactivo', 'aux_transporte_retroactivo',
            ])).')',
            "INSERT INTO humparametrosliquida (id, salud_empleado, pension_empleado) VALUES (9, '34', '35')",
            'CREATE TABLE humparafiscalesccpet (id INT PRIMARY KEY, codigo VARCHAR(4), nombre VARCHAR(100), tipo VARCHAR(1), porcentaje DOUBLE, estado VARCHAR(1))',
            "INSERT INTO humparafiscalesccpet VALUES (9, '34', 'SALUD EMPLEADO', 'D', 4, 'S'), (10, '35', 'PENSION EMPLEADO', 'D', 4, 'S')",
            'CREATE TABLE humparafiscalesccpet_det (id_det INT PRIMARY KEY, codigo VARCHAR(4))',
            'CREATE TABLE humfondosoli (id INT PRIMARY KEY, rangoinicial VARCHAR(5), rangofinal VARCHAR(5), porcentaje DECIMAL(5,2), estado VARCHAR(1))',
            "INSERT INTO humfondosoli VALUES (1, '4', '16', 1, 'S')",
            "CREATE TABLE hum_novedadespagos (id INT PRIMARY KEY, idfun INT, tipo VARCHAR(2), pse ENUM('S','N'), ppe ENUM('S','N'))",
            "INSERT INTO hum_novedadespagos VALUES (1, 2, '01', 'S', 'S'), (2, 2, '01', 'S', 'N'), (3, 2, '07', 'S', 'S')",
            'CREATE TABLE humvariablesretenciones (codigo VARCHAR(4) PRIMARY KEY, clase VARCHAR(1))',
            "INSERT INTO humvariablesretenciones VALUES ('02', 'L'), ('03', ''), ('08', 'E')",
            'CREATE TABLE humretenempleados (id INT PRIMARY KEY, id_retencion VARCHAR(4), modo_pago VARCHAR(3), idfuncionario INT, estado VARCHAR(1))',
            "INSERT INTO humretenempleados VALUES (1, '08', 'CSF', 1, 'S'), (2, '02', 'CSF', 1, 'N'), (3, '02', 'CSF', 2, 'S'), (4, '02', 'CSF', 1, 'S')",
            'CREATE TABLE humretenempleados_det (id INT AUTO_INCREMENT PRIMARY KEY, cab_id INT, tipo_pago VARCHAR(4), cuota INT, valor DOUBLE, estado VARCHAR(1), mes VARCHAR(7))',
            "INSERT INTO humretenempleados_det (cab_id, tipo_pago, cuota, valor, estado, mes) VALUES (1, '01', 1, 500000, 'S', '2026-01'), (1, '43', 2, 900000, 'S', '2026-01'), (2, '01', 1, 700000, 'S', '2026-03'), (3, '01', 1, 700000, 'S', '2026-01'), (4, '01', 1, 1500000, 'S', '2026-05')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }
}
