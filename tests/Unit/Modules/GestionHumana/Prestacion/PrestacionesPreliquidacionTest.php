<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Prestacion;

use Modules\GestionHumana\Prestacion\InvalidPrestacion;
use Modules\GestionHumana\Prestacion\PrestacionesPreliquidacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\VariablesGenerales\VariablesGeneralesTables;
use Tests\Unit\RunsMigration;

final class PrestacionesPreliquidacionTest extends TestCase
{
    use RunsMigration;
    use VariablesGeneralesTables;

    public function test_calcula_con_el_salario_del_anio_y_los_pagos_de_las_otras_preliquidaciones_activas(): void
    {
        $this->preliquidacionesDatabase();
        $prestaciones = $this->prestaciones();
        $valores = static fn (array $resultados): array => array_map(static fn (array $contratos): array => array_map(static fn ($resultado): ?float => $resultado->valor, $contratos), $resultados);

        $this->assertTrue($prestaciones->actualizada());
        // El 1 la tiene en la 5; el 2 tiene el cargo 20; el 3 está por definir y el 4, terminado.
        // Las vacaciones del 1 empiezan en junio; las del 2 están anuladas, y las otras son de quien tuvo antes ese número.
        $this->assertSame([
            '07' => [1 => 0.0, 2 => 1520000.0, 3 => null], '06' => [1 => 0.0, 2 => 0.0, 3 => null], '15' => [1 => 0.0, 2 => 0.0, 3 => null],
            '27' => [1 => 0.0, 2 => 0.0, 3 => null], '52' => [1 => 0.0, 2 => 0.0, 3 => null],
            '16' => [1 => 1177514.0, 2 => 0.0, 3 => null], '40' => [1 => 1805521.0, 2 => 0.0, 3 => null], '41' => [1 => 0.0, 2 => 0.0, 3 => null], '42' => [1 => 200000.0, 2 => 0.0, 3 => null],
        ], $valores($prestaciones->calcular(2026, 5)));
        // Sin contar la suya. La 6, anulada, no cuenta.
        $this->assertSame(1060000.0, $prestaciones->calcular(2026, 5, 5)['07'][1]->valor);
    }

    /** El 2 ascendió después de cumplir el año: la bonificación es con el salario de ese día. */
    public function test_usa_el_salario_del_dia_en_que_se_causa(): void
    {
        $con = $this->preliquidacionesDatabase();
        $con->query("INSERT INTO hum_contratos_cargos VALUES (1, 2, 10, 'ingreso', '2024-03-01', '2026-03-31', NULL), (2, 2, 20, 'ascenso', '2026-04-01', NULL, NULL)");

        $this->assertStringStartsWith('53 % de $2.000.000.', $this->prestaciones()->calcular(2026, 5)['07'][2]->cuenta);
    }

    /** El 4 está terminado: sale desde que tiene fecha de retiro, y se liquida cuando llega ese mes. */
    public function test_liquida_a_quien_se_retiro_con_fecha(): void
    {
        $con = $this->preliquidacionesDatabase();
        $con->query("INSERT INTO hum_contratos_novedades VALUES (3, 4, 2, '2026-05-20')");
        $con->query('INSERT INTO hum_novedadextras VALUES (5, 4, 400000), (6, 4, 999999)');

        $antes = $this->prestaciones()->calcular(2026, 4);
        $this->assertSame([1060000.0, 0.0], [$antes['07'][4]->valor, $antes['27'][4]->valor]);

        $mayo = $this->prestaciones()->calcular(2026, 5);
        // Del 1 de enero al 20 de mayo; las horas de la 5 se reparten en doce meses y la 6 está anulada.
        $this->assertSame(140, $mayo['27'][4]->dias);
        $this->assertStringContainsString('+ $33.333 de promedio de horas extras y recargos', $mayo['27'][4]->cuenta);
        $this->assertSame(41, $mayo['07'][4]->dias);
    }

    public function test_otro_valor_necesita_motivo(): void
    {
        $this->preliquidacionesDatabase();

        [$variable] = $this->prestaciones()->revisar($this->pago('07', 2, 1520000), 2026, 5);
        $this->assertSame([1520000.0, '38 % de $4.000.000. Cumplió otro año el 01/03/2026.', ''], $this->guardado($variable));

        [$variable] = $this->prestaciones()->revisar($this->pago('07', 2, 1500000, 'Lo dice una sentencia'), 2026, 5);
        $this->assertSame([1520000.0, '38 % de $4.000.000. Cumplió otro año el 01/03/2026.', 'Lo dice una sentencia'], $this->guardado($variable));

        $this->expectException(InvalidPrestacion::class);
        $this->expectExceptionMessage('ANA: el valor calculado es $1.520.000. Escriba por qué se paga otro, en 250 letras como máximo.');
        $this->prestaciones()->revisar($this->pago('07', 2, 1500000), 2026, 5);
    }

    public function test_lo_que_no_se_calcula_se_escribe_a_mano_sin_motivo(): void
    {
        $this->preliquidacionesDatabase();

        foreach ([$this->pago('07', 3, 5, 'x'), $this->pago('03', 2, 5, 'x')] as $variables) {
            $this->assertSame([null, '', ''], $this->guardado($this->prestaciones()->revisar($variables, 2026, 5)[0]));
        }
    }

    /** Las de antes de esta versión no tienen cálculo: cambiarles la descripción no obliga a explicarlas. */
    public function test_un_pago_guardado_que_no_cambio_conserva_su_cuenta(): void
    {
        $con = $this->preliquidacionesDatabase();

        $this->assertSame([null, '', ''], $this->guardado($this->prestaciones()->revisar($this->pago('07', 1, 900), 2026, 4, 5)[0]));

        $con->query("UPDATE hum_novedadespagos SET valor_calculado = 800, calculo = 'la de ese día', motivo = 'Acuerdo' WHERE codigo = 5");
        [$variable] = $this->prestaciones()->revisar($this->pago('07', 1, 900, 'Acuerdo'), 2026, 4, 5);
        $this->assertSame(['800', 'la de ese día', 'Acuerdo'], array_map(strval(...), $this->guardado($variable)));

        $this->expectException(InvalidPrestacion::class);
        $this->prestaciones()->revisar($this->pago('07', 1, 901), 2026, 4, 5);
    }

    public function test_sin_variables_generales_del_anio_no_calcula(): void
    {
        $this->preliquidacionesDatabase();

        $this->expectException(SinVariablesGenerales::class);
        $this->prestaciones()->calcular(2030, 5);
    }

    /** Un año que ya estaba corregido no se vuelve a llenar. */
    public function test_la_migracion_llena_2026_una_sola_vez(): void
    {
        $con = $this->variablesDatabase();
        $con->query('ALTER TABLE admfiscales DROP tope_bonificacion, DROP bonificacion_menor, DROP bonificacion_mayor');
        $con->query('CREATE TABLE hum_novedadespagos (id INT, cargo_id INT)');
        $con->query('CREATE TABLE hum_contratos_cargos (paga_diferencia CHAR(1))');
        $con->query('CREATE TABLE hum_contratos (id INT, tipo_vinculacion VARCHAR(20))');
        $con->query('CREATE TABLE hum_contratos_novedades (fecha_retiro DATE)');
        $con->query("CREATE TABLE hum_vacaciones (num_vaca DOUBLE PRIMARY KEY, modalidad VARCHAR(12) NOT NULL DEFAULT 'disfrutadas')");
        $this->assertFalse($this->prestaciones()->actualizada());

        $this->migrate($con, '2026_12_30_000162_add_calculo_prestaciones');
        $this->assertSame([['2025', '0', '0', '0'], ['2026', '2968262', '53', '38']], $con->query('SELECT vigencia, tope_bonificacion, bonificacion_menor, bonificacion_mayor FROM admfiscales ORDER BY vigencia')->fetch_all());
        $con->query('UPDATE admfiscales SET bonificacion_menor = 50');
        $this->migrate($con, '2026_12_30_000162_add_calculo_prestaciones');

        $this->assertSame([['50'], ['50']], $con->query('SELECT bonificacion_menor FROM admfiscales')->fetch_all());
        $this->assertTrue($this->prestaciones()->actualizada());
    }

    public function test_la_migracion_de_vacaciones_deja_las_guardadas_como_disfrutadas(): void
    {
        $con = $this->variablesDatabase();
        $con->query('ALTER TABLE admfiscales DROP dias_recreacion');
        $con->query("CREATE TABLE hum_novedadespagos (id INT, motivo VARCHAR(250), cargo_id INT)");
        $con->query('CREATE TABLE hum_contratos_cargos (paga_diferencia CHAR(1))');
        $con->query('CREATE TABLE hum_contratos (id INT, tipo_vinculacion VARCHAR(20))');
        $con->query('CREATE TABLE hum_contratos_novedades (fecha_retiro DATE)');
        $con->query('CREATE TABLE hum_vacaciones (num_vaca INT)');
        $con->query('INSERT INTO hum_vacaciones VALUES (1)');
        $this->assertFalse($this->prestaciones()->actualizada());

        $this->migrate($con, '2026_12_30_000164_add_modalidad_vacaciones');
        $this->assertSame([['1', 'disfrutadas']], $con->query('SELECT * FROM hum_vacaciones')->fetch_all());
        $this->assertSame([['2025', '0'], ['2026', '3']], $con->query('SELECT vigencia, dias_recreacion FROM admfiscales ORDER BY vigencia')->fetch_all());
        $con->query('UPDATE admfiscales SET dias_recreacion = 2');
        $this->migrate($con, '2026_12_30_000164_add_modalidad_vacaciones');

        $this->assertSame([['2'], ['2']], $con->query('SELECT dias_recreacion FROM admfiscales')->fetch_all());
        $this->assertTrue($this->prestaciones()->actualizada());

        $con->query('ALTER TABLE hum_vacaciones ADD periodos TINYINT NOT NULL DEFAULT 1');
        $this->migrate($con, '2026_12_30_000166_drop_periodos_vacaciones');
        $this->migrate($con, '2026_12_30_000166_drop_periodos_vacaciones');
        $this->assertSame([['1', 'disfrutadas']], $con->query('SELECT * FROM hum_vacaciones')->fetch_all());
    }

    private function preliquidacionesDatabase(): mysqli
    {
        $con = $this->variablesDatabase();
        foreach ([
            "CREATE TABLE hum_contratos (id INT PRIMARY KEY, tercero VARCHAR(20), fecha_inicial DATETIME, cargo_id INT, estado VARCHAR(20), tipo_vinculacion VARCHAR(20) NOT NULL DEFAULT '')",
            "INSERT INTO hum_contratos VALUES (1, '10', '2020-04-10', 10, 'ACTIVO', 'empleado_publico'), (2, '20', '2024-03-01', 20, 'RENOVADO', 'empleado_publico'), (3, '30', '2020-04-10', 10, 'ACTIVO', ''), (4, '40', '2020-04-10', 10, 'TERMINADO', 'empleado_publico')",
            "CREATE TABLE hum_vacaciones (num_vaca DOUBLE PRIMARY KEY, cod_fun DOUBLE, doc_funcionario VARCHAR(20), fecha_ini DATE, fecha_fin DATE, estado VARCHAR(2), modalidad VARCHAR(12) NOT NULL DEFAULT 'disfrutadas')",
            "INSERT INTO hum_vacaciones (num_vaca, cod_fun, doc_funcionario, fecha_ini, fecha_fin, estado) VALUES (3, 2, '99', '2026-06-09', '2026-07-01', 'S'), (1, 1, '10', '2026-06-09', '2026-07-01', 'S'), (2, 2, '20', '2026-06-09', '2026-07-01', 'N')",
            'CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT, tipo INT NOT NULL DEFAULT 1, fecha_retiro DATE NULL)',
            'INSERT INTO hum_contratos_novedades (id, contrato_id) VALUES (1, 2), (2, 2)',
            'CREATE TABLE hum_contratos_seguridad (id INT PRIMARY KEY, contrato_id INT, cesantias VARCHAR(1))',
            "INSERT INTO hum_contratos_seguridad VALUES (1, 1, 'M'), (2, 1, 'A')",
            'CREATE TABLE hum_novedadextras (cab_id INT, contrato_id INT, total DOUBLE)',
            'CREATE TABLE hum_contratos_cargos (id INT PRIMARY KEY, contrato_id INT, cargo_id INT, motivo VARCHAR(20), desde DATE, hasta DATE, paga_diferencia CHAR(1))',
            'CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, clasificacion INT)',
            'INSERT INTO planaccargos VALUES (10, 1), (20, 2)',
            'CREATE TABLE humnivelsalarial (id_nivel INT PRIMARY KEY)',
            'INSERT INTO humnivelsalarial VALUES (1), (2)',
            'CREATE TABLE hum_nivel_salarial_valores (nivel_id INT, vigencia INT, valor DOUBLE)',
            'INSERT INTO hum_nivel_salarial_valores VALUES (1, 2025, 1900000), (1, 2026, 2000000), (2, 2026, 4000000)',
            "CREATE TABLE hum_novedadespagos_cab (id DOUBLE PRIMARY KEY, mes VARCHAR(2), vigencia VARCHAR(4), estado ENUM('S','N','P'))",
            "INSERT INTO hum_novedadespagos_cab VALUES (5, '4', '2026', 'S'), (6, '4', '2026', 'N')",
            "CREATE TABLE hum_novedadespagos (codigo DOUBLE, tipo VARCHAR(2), idfun DOUBLE, valord DOUBLE, cargo_id INT NULL, valor_calculado DOUBLE NULL, calculo VARCHAR(400) NOT NULL DEFAULT '', motivo VARCHAR(250) NOT NULL DEFAULT '')",
            "INSERT INTO hum_novedadespagos (codigo, tipo, idfun, valord) VALUES (5, '07', 1, 900), (6, '07', 1, 900), (6, '07', 2, 900)",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    /** @return list<array{variable: string, contrato: int, nombre: string, valor: float, motivo: string}> */
    private function pago(string $variable, int $contrato, float $valor, string $motivo = ''): array
    {
        return [['variable' => $variable, 'contrato' => $contrato, 'nombre' => 'ANA', 'valor' => $valor, 'motivo' => $motivo]];
    }

    /**
     * @param  array<string, mixed>  $variable
     * @return list<mixed>
     */
    private function guardado(array $variable): array
    {
        return [$variable['calculado'], $variable['cuenta'], $variable['motivo']];
    }

    private function prestaciones(): PrestacionesPreliquidacion
    {
        return new PrestacionesPreliquidacion($this->throwawayConnection());
    }
}
