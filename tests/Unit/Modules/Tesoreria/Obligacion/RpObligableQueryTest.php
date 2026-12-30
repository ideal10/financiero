<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Obligacion;

use Modules\Tesoreria\Obligacion\RpObligableQuery;
use PHPUnit\Framework\TestCase;

final class RpObligableQueryTest extends TestCase
{
    use ObligationTables;

    public function test_lee_el_rp_con_sus_saldos_cuentas_y_retenciones(): void
    {
        $con = $this->obligationDatabase();

        $rp = (new RpObligableQuery($con))->find(70, '2026');

        $this->assertNotNull($rp);
        $data = $rp->toArray();
        $this->assertSame([70, '2026-02-15', '40', 'C-1', '900', 'ANA PEREZ', 1700.0, ''], [$data['number'], $data['date'], $data['cdp'], $data['contract'], $data['third_party'], $data['third_party_name'], $data['balance'], $rp->refusal()]);
        $this->assertSame([900.0, 500.0, 300.0], array_column($data['lines'], 'balance'));
        $this->assertSame(['02', '03', '02'], array_column($data['lines'], 'cost_center'));
        // El destino no tiene el detalle sectorial del RP; la pareja anulada no sale.
        $this->assertSame([['debit' => '5101', 'credit' => '2401'], ['debit' => '5102', 'credit' => '2402']], $data['lines'][0]['accounts']);
        $this->assertSame(['5'], array_map('strval', $data['withholdings']), 'la 6 está anulada en el destino');
    }

    public function test_las_cuentas_no_toman_los_renglones_anulados_del_destino(): void
    {
        $con = $this->obligationDatabase();
        $con->query("INSERT INTO ccpetdc_detalle (id, consvigencia, cuenta, medio_pago, cuenta_debito, cuenta_credito, fuente, productoservicio, bpim, seccion_presupuestal, estado) VALUES (4, 9, '2.3.01', 'CSF', '5188', '2488', '1.2.1', '83112', '2024001', '16', 'N')");
        $con->query("UPDATE ccpetdc_detalle SET estado = 'S' WHERE id = 1");

        $this->assertSame([['debit' => '5101', 'credit' => '2401'], ['debit' => '5102', 'credit' => '2402']], (new RpObligableQuery($con))->find(70, '2026')->toArray()['lines'][0]['accounts']);
    }

    public function test_el_saldo_no_cuenta_la_obligacion_que_se_edita_ni_las_anuladas(): void
    {
        $con = $this->obligationDatabase();
        $first = $this->create($con);
        $second = $this->create($con, ['iva' => '0', 'rubros' => '[{"linea":2,"valor":50}]']);
        $this->recorder($con)->annul($second, $this->guard($con), $this->audit());
        $query = new RpObligableQuery($con);

        $this->assertSame([500.0, 300.0, 300.0], array_column(array_values($query->balances(70, '2026')), 'balance'));
        $this->assertSame([900.0, 500.0, 300.0], array_column(array_values($query->balances(70, '2026', $first)), 'balance'));
        $this->assertSame([$first], array_column($query->find(70, '2026')->previous, 'order'));
        $this->assertSame([], $query->find(70, '2026', $first)->previous);
    }

    public function test_dos_lineas_con_el_mismo_rubro_se_gastan_en_orden(): void
    {
        $con = $this->obligationDatabase();
        $con->query("INSERT INTO ccpetrp_detalle (vigencia, consvigencia, cuenta, valor, tipo_mov, medio_pago, fuente, seccion_presupuestal, tipo_gasto) VALUES ('2026', 70, '2.1.01', 80, '201', 'CSF', '1.2.1', '17', '1')");
        $con->query("INSERT INTO tesoordenpago (id_orden, fecha, vigencia, id_rp, tercero, conceptorden, valorpagar, valorretenciones, estado, tipo_mov) VALUES (1, '2026-03-01', '2026', 70, '900', 'X', 530, 0, 'S', '201')");
        $con->query("INSERT INTO tesoordenpago_det (id_orden, cuentap, valor, estado, tipo_mov, vigencia, fuente, seccion_presupuestal) VALUES (1, '2.1.01', 530, 'S', '201', '2026', '1.2.1', '17')");

        $this->assertSame([900.0, 0.0, 300.0, 50.0], array_column(array_values((new RpObligableQuery($con))->balances(70, '2026')), 'balance'));
    }

    public function test_el_tercero_es_el_cesionario_del_contrato_de_su_cdp(): void
    {
        $con = $this->obligationDatabase();
        $query = new RpObligableQuery($con);
        $con->query("INSERT INTO ccp_registro_contrato (contrato, vigencia, cdp, cesion_contrato) VALUES ('C-1', '2025', 40, '902'), ('C-1', '2026', 41, '902')");
        $this->assertSame('900', $query->find(70, '2026')->thirdParty, 'mismo número de contrato, otro CDP o vigencia');

        $con->query("INSERT INTO ccp_registro_contrato (contrato, vigencia, cdp, cesion_contrato) VALUES ('C-1', '2026', 40, '901')");
        $this->assertSame(['901', 'CESIONARIO SAS'], [$query->find(70, '2026')->thirdParty, $query->find(70, '2026')->thirdPartyName]);
    }

    public function test_no_encuentra_un_rp_anulado_o_de_otra_vigencia(): void
    {
        $con = $this->obligationDatabase();
        $query = new RpObligableQuery($con);

        $this->assertNull($query->find(70, '2024'));
        $con->query("UPDATE ccpetrp SET estado = 'N'");
        $this->assertNull($query->find(70, '2026'));
    }
}
