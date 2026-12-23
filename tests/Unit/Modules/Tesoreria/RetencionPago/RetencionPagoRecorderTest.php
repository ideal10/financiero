<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\RetencionPago\InvalidRetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPago;
use Modules\Tesoreria\RetencionPago\RetencionPagoLinea;
use Modules\Tesoreria\RetencionPago\RetencionPagoRecorder;
use PHPUnit\Framework\TestCase;

final class RetencionPagoRecorderTest extends TestCase
{
    use WithholdingTables;

    public function test_a_new_withholding_takes_the_next_numeric_code_type_c_and_participation_n(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '09');

        $code = (new RetencionPagoRecorder($con))->create($this->withholding(), $this->audit());

        $this->assertSame('10', $code);
        $this->assertSame(
            [['10', 'RETEFUENTE NUEVA', 'C', 'S', '4', '0', '1', '', '0', 'N']],
            $this->rows($con, "SELECT codigo, nombre, tipo, estado, retencion, terceros, iva, destino, nomina, participacion FROM tesoretenciones WHERE codigo = '10'"),
        );
    }

    public function test_the_lines_of_a_new_withholding_are_stored_under_its_code_not_its_id(): void
    {
        $con = $this->withholdingDatabase();
        $con->query('ALTER TABLE tesoretenciones AUTO_INCREMENT = 61');

        $code = (new RetencionPagoRecorder($con))->create($this->withholding(), $this->audit());

        $this->assertSame('1', $code);
        $this->assertSame(
            [['1', '1', '10', '20', '4', 'RE-RI', '60', 'S', '-1', 'M'], ['1', '2', '-1', '20', '4', 'RE-RI', '40', 'S', '30', '']],
            $this->rows($con, 'SELECT codigo, cod_presu, conceptocausa, conceptoingreso, modulo, tipoconce, porcentaje, estado, conceptosgr, destino FROM tesoretenciones_det ORDER BY id'),
        );
        $this->assertSame(
            [['1', '1', '1', '1.1.01', 'C-1', '1.2.1', '16'], ['2', '1', '2', '1.1.02-001', '', '1.2.1', '']],
            $this->rows($con, 'SELECT id_retencion, codigo, cod_presu, cuentapres, cuenta_clasificadora, fuente, seccion FROM tesoretenciones_det_presu ORDER BY id'),
        );
        $this->assertCount(2, $this->repository()->find('1')->lines);
    }

    public function test_the_name_of_another_withholding_is_refused_when_creating_and_editing(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '1', 'RETEFUENTE NUEVA');
        $this->storedWithholding($con, '2', 'OTRA');
        $recorder = new RetencionPagoRecorder($con);

        try {
            $recorder->create($this->withholding(), $this->audit());
            $this->fail('A taken name was accepted.');
        } catch (InvalidRetencionPago $e) {
            $this->assertSame(RetencionPagoRecorder::NAME_TAKEN, $e->getMessage());
        }
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM teso_auditoria'));

        try {
            $recorder->update('2', $this->withholding(), $this->audit());
            $this->fail('It took the name of another withholding.');
        } catch (InvalidRetencionPago $e) {
            $this->assertSame(RetencionPagoRecorder::NAME_TAKEN, $e->getMessage());
        }

        // Una que ya comparte el nombre se puede seguir editando.
        $con->query("UPDATE tesoretenciones SET nombre = 'RETEFUENTE NUEVA'");
        $recorder->update('2', $this->withholding(), $this->audit());
        $this->assertSame([['2']], $this->rows($con, "SELECT COUNT(*) FROM tesoretenciones_det WHERE codigo = '2'"));
    }

    public function test_editing_rewrites_the_lines_and_keeps_state_type_participation_and_destination(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5', status: 'N', lines: [['10', '20', '-1', 100, '1.1.01', '', '1.2.1']]);
        $con->query("UPDATE tesoretenciones SET participacion = '', tipo = 'S'");
        $con->query("INSERT INTO tesoretenciones_det_fuentes (retencion_id, fuente) VALUES (5, '1.2.1'), (6, '1.2.1')");

        (new RetencionPagoRecorder($con))->update('5', $this->withholding(), $this->audit());

        $this->assertSame([['RETEFUENTE NUEVA', 'S', 'N', 'M', '']], $this->rows($con, 'SELECT nombre, tipo, estado, destino, participacion FROM tesoretenciones'));
        $this->assertSame([['5', '60'], ['5', '40']], $this->rows($con, 'SELECT codigo, porcentaje FROM tesoretenciones_det ORDER BY id'));
        $this->assertSame([['6']], $this->rows($con, 'SELECT retencion_id FROM tesoretenciones_det_fuentes'));
        $this->assertCount(2, $this->repository()->find('5')->lines);
    }

    public function test_cod_presu_is_the_numeric_maximum_plus_one(): void
    {
        $con = $this->withholdingDatabase();
        $con->query("INSERT INTO tesoretenciones_det (codigo, cod_presu) VALUES ('X', '99'), ('Y', '100')");
        $this->storedWithholding($con, '5');

        (new RetencionPagoRecorder($con))->update('5', $this->withholding(), $this->audit());

        $this->assertSame([['101'], ['102']], $this->rows($con, "SELECT cod_presu FROM tesoretenciones_det WHERE codigo = '5'"));
    }

    public function test_it_logs_both_audit_entries(): void
    {
        $con = $this->withholdingDatabase();
        $recorder = new RetencionPagoRecorder($con);

        $recorder->create($this->withholding(), $this->audit());
        $recorder->update('1', $this->withholding(), $this->audit(moduleId: 0));

        $this->assertSame(
            [['2', 'Crear', '1010', 'jdoe', '10.0.0.1', '1'], ['2', 'Editar', '1010', 'jdoe', '10.0.0.1', '1']],
            $this->rows($con, 'SELECT teso_funciones_id, accion, cedula, usuario, ip, consecutivo FROM teso_auditoria ORDER BY id'),
        );
        $this->assertSame(
            [['4', '77', '3', 'crear', 'Retenciones pagos', '2026-03-10 08:00:00', '1']],
            $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, fecha, consecutivo FROM auditoria'),
        );
    }

    public function test_the_audit_says_what_was_created_and_what_changed(): void
    {
        $con = $this->withholdingDatabase();
        $recorder = new RetencionPagoRecorder($con);
        $detail = fn (): array => json_decode($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0], true);

        $recorder->create($this->withholding(), $this->audit());
        $this->assertSame(['Retención|1', 'Nombre|RETEFUENTE NUEVA', 'Valor de la retención|4.00', 'De terceros|No', 'IVA|Sí', 'Nómina|No', 'Estado|Activo'], $detail()['cabecera']);
        $this->assertSame(['10|20||1.1.01|C-1|1.2.1|16|Municipal|60.00', '|20|30|1.1.02-001||1.2.1||Otros|40.00'], $detail()['detalle']['contenido']);

        $recorder->update('1', new RetencionPago('RETEFUENTE NUEVA', 5.0, false, true, false, [
            $this->withholding()->lines[0],
            new RetencionPagoLinea('10', '20', '', 40.0, 'M', '1.1.01', 'C-1', '1.2.1', '16'),
        ]), $this->audit());
        $this->assertSame(['Retención|1 - RETEFUENTE NUEVA', 'Valor de la retención|4.00 → 5.00'], $detail()['cabecera']);
        $this->assertSame(['Eliminada||20|30|1.1.02-001||1.2.1||Otros|40.00', 'Agregada|10|20||1.1.01|C-1|1.2.1|16|Municipal|40.00'], $detail()['detalle']['contenido']);

        $recorder->setStatus('1', 'N', $this->audit());
        $this->assertSame(['Retención|1 - RETEFUENTE NUEVA', 'Estado|Activo → Inactivo'], $detail()['cabecera']);
    }

    public function test_a_badly_parametrized_withholding_is_not_activated_but_can_be_deactivated(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '7', status: 'N', lines: [['10', '20', '-1', 90, '1.1.01', 'C-1', '1.2.1']]);
        $recorder = new RetencionPagoRecorder($con);

        try {
            $recorder->setStatus('7', 'S', $this->audit());
            $this->fail('It was activated.');
        } catch (InvalidRetencionPago $e) {
            $this->assertStringContainsString('Los porcentajes suman 90 y deben sumar 100.', $e->getMessage());
        }
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoretenciones'));

        $con->query('UPDATE tesoretenciones_det SET porcentaje = 100');
        $recorder->setStatus('7', 'S', $this->audit());
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoretenciones'));
    }

    public function test_switching_the_state_compares_the_code_as_a_number(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '01');
        $recorder = new RetencionPagoRecorder($con);

        $recorder->setStatus('01', 'N', $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoretenciones'));
        $this->assertSame([['Editar', '1']], $this->rows($con, 'SELECT accion, consecutivo FROM teso_auditoria'));
        $this->expectException(InvalidRetencionPago::class);
        $recorder->setStatus('7', 'S', $this->audit());
    }

    public function test_editing_a_missing_withholding_is_refused(): void
    {
        $con = $this->withholdingDatabase();

        $this->expectExceptionMessage(RetencionPagoRecorder::NOT_FOUND);
        (new RetencionPagoRecorder($con))->update('3', $this->withholding(), $this->audit());
    }

    private function withholding(): RetencionPago
    {
        return new RetencionPago('RETEFUENTE NUEVA', 4.0, false, true, false, [
            new RetencionPagoLinea('10', '20', '', 60.0, 'M', '1.1.01', 'C-1', '1.2.1', '16'),
            new RetencionPagoLinea('', '20', '30', 40.0, '', '1.1.02-001', '', '1.2.1', ''),
        ]);
    }
}
