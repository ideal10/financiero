<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Paying employees as the screen does: it asks for what the payroll owes and
 * sends it back to be saved.
 */
final class EgresoNominaEmpleadosTest extends TestCase
{
    use ServesApiScripts;
    use ThrowawayDatabase;

    private const string BANK = '111005001';

    private string $sessionFile = '';

    #[After]
    protected function removeSession(): void
    {
        if (is_file($this->sessionFile)) {
            unlink($this->sessionFile);
        }
    }

    public function test_an_employee_without_negative_values_is_paid_each_variable(): void
    {
        $this->seedPayroll([['01', 1_000_000], ['05', 300_000]]);

        $this->assertSame(['status' => true, 'msg' => 'Datos guardados correctamente.', 'id' => '1'], $this->pay());

        $this->assertSame(['1300000|1300000|TR-1'], $this->column('SELECT CONCAT_WS("|", valortotal, valorpago, cheque) FROM tesoegresosnomina'));
        $this->assertSame(['01|2.1|1000000', '05|2.2|300000'], $this->details());
        $this->assertSame(['251101|1000000|0', self::BANK.'|0|1000000', '251102|300000|0', self::BANK.'|0|300000'], $this->voucherLines());
    }

    public function test_a_negative_value_of_a_variable_is_subtracted_from_it(): void
    {
        $this->seedPayroll([['01', 1_000_000], ['01', -200_000]]);

        $this->assertTrue($this->pay()['status']);

        $this->assertSame(['800000|800000|TR-1'], $this->column('SELECT CONCAT_WS("|", valortotal, valorpago, cheque) FROM tesoegresosnomina'));
        $this->assertSame(['01|2.1|800000'], $this->details());
        $this->assertSame(['251101|800000|0', self::BANK.'|0|800000'], $this->voucherLines());
    }

    public function test_a_negative_value_of_another_rubro_keeps_its_line_and_the_bank_pays_the_difference(): void
    {
        $this->seedPayroll([['01', 1_000_000], ['05', -200_000]]);

        $this->assertTrue($this->pay()['status']);

        $this->assertSame(['800000'], $this->column('SELECT valorpago FROM tesoegresosnomina'));
        $this->assertSame(['01|2.1|1000000', '05|2.2|-200000'], $this->details());
        $this->assertSame(['800000|800000'], $this->column("SELECT CONCAT_WS('|', total_debito, total_credito) FROM comprobante_cab WHERE tipo_comp = 17"));
        $this->assertSame(['800000'], $this->column("SELECT SUM(valcredito) - SUM(valdebito) FROM comprobante_det WHERE tipo_comp = 17 AND cuenta = '".self::BANK."'"));
    }

    public function test_nothing_is_offered_nor_saved_when_the_employee_is_owed_nothing(): void
    {
        $this->seedPayroll([['01', 200_000], ['01', -200_000]]);
        $this->assertSame([], $this->owed()['liquidacion']);

        // A screen that was open before: it has both rows and its own total.
        $row = ['documento' => '200', 'id' => '7', 'tipo_pago' => '01', 'type' => 'det', 'total' => '200000', 'centro_costo' => '01', 'presupuesto' => []];
        foreach (['-200000', '-500000'] as $negative) {
            $this->assertSame(
                ['status' => false, 'msg' => 'No se guardó el egreso: El valor neto a pagar para el tercero 200 debe ser mayor a cero.'],
                $this->save([['valor_neto' => '200000'] + $row, ['valor_neto' => $negative] + $row, ['type' => 'total', 'tercero' => '200', 'total_neto' => 200_000, 'total_valor' => 200_000]]),
            );
        }

        $this->assertSame(['0|0|0'], $this->column('SELECT CONCAT_WS("|", (SELECT COUNT(*) FROM tesoegresosnomina), (SELECT COUNT(*) FROM tesoegresosnomina_det), (SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp = 17))'));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function pay(): ?array
    {
        return $this->save($this->owed()['liquidacion']);
    }

    /**
     * @return array<string, mixed>
     */
    private function owed(): array
    {
        return $this->post('getLiquidacion', ['Content-Type: application/x-www-form-urlencoded'], http_build_query(['tipo' => 1, 'data' => json_encode($this->payroll())])) ?? [];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>|null
     */
    private function save(array $rows): ?array
    {
        return $this->post('setEgreso', ['Content-Type: text/plain'], (string) json_encode([
            'banco' => ['cuenta' => self::BANK, 'cuenta_banco' => '900-1'],
            'nomina' => ['detalle' => ['liquidacion' => $rows]] + $this->payroll(),
            'tercero' => '',
            'fecha' => '2026-12-30',
            'forma_pago' => 'transferencia',
            'medio_pago' => 'CSF',
            'numero_transfrencia' => 'tr-1',
            'total' => 0,
            'tipo_egreso' => 1,
        ]));
    }

    /**
     * @return array<string, string>
     */
    private function payroll(): array
    {
        return ['id' => '4', 'nomina' => '9', 'cdp' => '3', 'tipo' => '1', 'vigencia' => '2026', 'codigo' => '200', 'descripcion' => 'Nómina de diciembre', 'fecha_n' => '2026-12-29'];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, mixed>|null
     */
    private function post(string $action, array $headers, string $body): ?array
    {
        $answer = (string) file_get_contents("http://{$this->address}/index.php?url=Tesoreria/Pagos/EgresoNomina/EgresoNomina/{$action}", false, stream_context_create(['http' => [
            'method' => 'POST',
            'header' => implode("\r\n", ['Cookie: PHPSESSID='.substr(basename($this->sessionFile), 5), ...$headers]),
            'content' => $body,
            'ignore_errors' => true,
        ]]));

        return json_decode($answer, true) ?? $this->fail("{$action} answered: {$answer}");
    }

    /** @return list<string> */
    private function details(): array
    {
        return $this->column('SELECT CONCAT_WS("|", tipo, cuentap, valor) FROM tesoegresosnomina_det ORDER BY id_det');
    }

    /** @return list<string> */
    private function voucherLines(): array
    {
        return $this->column('SELECT CONCAT_WS("|", cuenta, valdebito, valcredito) FROM comprobante_det WHERE tipo_comp = 17 ORDER BY id_det');
    }

    /** @return list<string> */
    private function column(string $sql): array
    {
        return array_map(strval(...), array_column($this->con?->query($sql)->fetch_all() ?? [], 0));
    }

    /**
     * Payroll 9 of employee 200, who has contract 7: variable 01 comes from
     * rubro 2.1 and 05 from 2.2.
     *
     * @param  list<array{string, int}>  $rows  variable and net value
     */
    private function seedPayroll(array $rows): void
    {
        $con = $this->throwawayDatabase();
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);
        $this->seedBankFunds($con, [self::BANK]);
        foreach ([
            'CREATE TABLE humnomina (id_nom INT, fecha DATE, mes INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            "INSERT INTO humnomina VALUES (9, '2026-12-28', 12, '2026', 'S')",
            'CREATE TABLE meses (id INT, nombre VARCHAR(20))',
            "INSERT INTO meses VALUES (12, 'Diciembre')",
            "CREATE TABLE humnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_nom INT, cedulanit VARCHAR(20), tipopago VARCHAR(4), devendias DOUBLE, netopagar DOUBLE, idfuncionario INT, detalle VARCHAR(100), ptto_salario VARCHAR(2), ptto_pago VARCHAR(2), cc VARCHAR(2)"
                .implode('', array_map(static fn (string $column): string => ", {$column} VARCHAR(20) NOT NULL DEFAULT ''", ['salbas', 'diaslab', 'ibc', 'valor_salud_empleado', 'saludemp', 'valor_pension_empleado', 'pensionemp', 'valor_fondo', 'retefte', 'otrasdeduc', 'totaldeduc', 'cajacf', 'sena', 'icbf', 'instecnicos', 'esap', 'basepara', 'basearp', 'arp', 'totalsalud', 'totalpension', 'vinculacion', 'ptto_para', 'indicador_producto', 'tercero_eps', 'tercero_arl', 'tercero_afp', 'tercero_fondo', 'meta'])).')',
            'CREATE TABLE ccpethumvariables (codigo VARCHAR(4), nombre VARCHAR(50), funcionamiento VARCHAR(4), inversion VARCHAR(4), gastoscomerc VARCHAR(4))',
            "INSERT INTO ccpethumvariables VALUES ('01', 'Sueldo', '', '', ''), ('05', 'Bonificación', '', '', '')",
            'CREATE TABLE humnomina_planilla_det (id_nom INT, id_planilla INT)',
            'CREATE TABLE ccpetcdp_proyecto_aux (consvigencia INT, vigencia VARCHAR(4), codFuncionario INT, documento VARCHAR(20), tipoPago VARCHAR(4), tipoGasto VARCHAR(2), cuentaPresu VARCHAR(20), centroCosto VARCHAR(2), fuente VARCHAR(20), programatico VARCHAR(20), proyecto VARCHAR(20), seccionPresu VARCHAR(4), meta VARCHAR(20), valor DOUBLE)',
            "INSERT INTO ccpetcdp_proyecto_aux VALUES (3, '2026', 7, '200', '01', 'F', '2.1', '01', '1', '', '', '16', '', 1), (3, '2026', 7, '200', '05', 'F', '2.2', '01', '1', '', '', '16', '', 1)",
            'CREATE TABLE hum_contratos_ptto_pagos (contrato_id INT, seccion VARCHAR(4), centro VARCHAR(2), porcentaje DOUBLE, estado VARCHAR(1))',
            'CREATE TABLE humnomina_det_desc (id_nom INT, tipo_pago VARCHAR(4), contrato_id INT, tipo_descuento VARCHAR(2), estado VARCHAR(1), id_descuento INT)',
            'CREATE TABLE humretenempleados (id INT, modo_pago VARCHAR(5))',
            'CREATE TABLE humparametrosliquida (salario_retroactivo VARCHAR(4))',
            "INSERT INTO humparametrosliquida VALUES ('02')",
            'CREATE TABLE configbasica (estado VARCHAR(1), nit VARCHAR(20))',
            "INSERT INTO configbasica VALUES ('S', '800')",
            'CREATE TABLE danemnpio (nom_mnpio VARCHAR(50), danemnpio VARCHAR(5), danedpto VARCHAR(5))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(100), nombre1 VARCHAR(20), nombre2 VARCHAR(20), apellido1 VARCHAR(20), apellido2 VARCHAR(20))',
            "INSERT INTO terceros VALUES ('200', '', 'Ana', '', 'Ruiz', '')",
            'CREATE TABLE tesoparametros (cuentacaja VARCHAR(10))',
            "INSERT INTO tesoparametros VALUES ('110501')",
            'CREATE TABLE cuentasnicsp (cuenta VARCHAR(10), nombre VARCHAR(50), estado VARCHAR(1))',
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(10), ncuentaban VARCHAR(20), estado VARCHAR(1))',
            "INSERT INTO tesobancosctas VALUES ('".self::BANK."', '900-1', 'S')",
            'CREATE TABLE ccpetcuentas_concepto_contable (cuenta_p VARCHAR(20), concepto_cont VARCHAR(5), tipo VARCHAR(2), estado VARCHAR(1))',
            "INSERT INTO ccpetcuentas_concepto_contable VALUES ('2.1', '01', 'F', 'S'), ('2.2', '05', 'F', 'S')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a) VALUES ('01', 'F', '510101', '01', 'S', 'N', 'S', '2', '2022-01-01', '251101'), ('05', 'F', '510102', '01', 'S', 'N', 'S', '2', '2022-01-01', '251102')",
            'CREATE TABLE tesoegresosnomina (id_egreso INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, fecha DATE, vigencia VARCHAR(4), valortotal DOUBLE, valorpago DOUBLE, concepto VARCHAR(200), banco VARCHAR(20), cheque VARCHAR(20), tercero VARCHAR(20), cuentabanco VARCHAR(20), pago VARCHAR(20), medio_pago VARCHAR(5), estado VARCHAR(1), version INT)',
            'CREATE TABLE tesoegresosnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, id_orden INT, tipo VARCHAR(4), tercero VARCHAR(20), ntercero_det VARCHAR(70), cuentap VARCHAR(20), cc VARCHAR(2), valor DOUBLE, estado VARCHAR(1), ndes INT, valordevengado DOUBLE, fuente VARCHAR(20), indicador_producto VARCHAR(20), bpin VARCHAR(20), medio_pago VARCHAR(5), codigo_politicap VARCHAR(5), tipo_mov VARCHAR(5), cod_fun INT, seccion_presupuestal VARCHAR(5), vigencia_gasto INT, mes VARCHAR(10), meta VARCHAR(20))',
            'CREATE TABLE teso_funciones (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50))',
            'CREATE TABLE teso_auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, teso_funciones_id INT, accion VARCHAR(50), cedula VARCHAR(20), usuario VARCHAR(50), ip VARCHAR(50), consecutivo VARCHAR(20))',
            'CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50))',
            "INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '300', '2026-01-01')",
        ] as $sql) {
            $con->query($sql);
        }
        foreach ($rows as [$variable, $net]) {
            $con->query("INSERT INTO humnomina_det (id_nom, cedulanit, tipopago, devendias, netopagar, idfuncionario, detalle, ptto_salario, ptto_pago, cc) VALUES (9, '200', '{$variable}', {$net}, {$net}, 7, 'Pago', 'F', 'F', '01')");
        }

        $this->serveScripts();
        $this->sessionFile = sys_get_temp_dir().'/sess_egresonomina'.bin2hex(random_bytes(8));
        file_put_contents($this->sessionFile, 'login|b:1;id|i:3;usuario|s:4:"beto";cedulausu|s:3:"300";opciones_permisos|'.serialize(['tesoreria/pagos/nomina/menu' => ['r' => 1, 'w' => 1, 'u' => 1, 'd' => 1]]));
    }
}
